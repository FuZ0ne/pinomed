<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Lets an administrator replace any interface text (buttons, headings, messages) in Persian and/or English.
 * The default wording stays in the JavaScript files; this class stores only the changes (option pm_text_overrides)
 * and prints them to the page, where tr() in pinomed.js prefers them. Empty = default, so updates never overwrite edits.
 * The list of editable texts is assets/texts-catalog.json (regenerate it when you add new strings).
 */
class PinoMed_Texts {
	const OPT = 'pm_text_overrides';

	public static function init() {
		add_action( 'admin_menu', function () {
			add_options_page( 'PinoMed texts', 'PinoMed texts', 'manage_options', 'pinomed-texts', array( __CLASS__, 'render' ) );
		} );
		add_action( 'admin_init', function () {
			register_setting( 'pinomed_texts', self::OPT, array( 'type' => 'array', 'default' => array(), 'sanitize_callback' => array( __CLASS__, 'sanitize' ) ) );
		} );
	}

	/** @return array list of groups: array( 'id', 'label', 'keys' => array( array( 'k', 'fa', 'en' ) ) ) */
	public static function catalog() {
		static $c = null;
		if ( null !== $c ) { return $c; }
		$c = array();
		$file = PINOMED_DIR . 'assets/texts-catalog.json';
		if ( file_exists( $file ) ) {
			$j = json_decode( (string) file_get_contents( $file ), true );
			if ( is_array( $j ) && ! empty( $j['groups'] ) ) { $c = $j['groups']; }
		}
		return $c;
	}

	/** key => array( fa, en ) default wording */
	private static function defaults() {
		$m = array();
		foreach ( self::catalog() as $g ) {
			foreach ( $g['keys'] as $row ) {
				if ( ! isset( $m[ $row['k'] ] ) ) { $m[ $row['k'] ] = array( 'fa' => (string) $row['fa'], 'en' => (string) $row['en'] ); }
			}
		}
		return $m;
	}

	/** Saved changes: array( 'fa' => array( key => text ), 'en' => array( key => text ) ) */
	public static function overrides() {
		$o = get_option( self::OPT, array() );
		$out = array( 'fa' => array(), 'en' => array() );
		foreach ( array( 'fa', 'en' ) as $l ) {
			if ( is_array( $o ) && isset( $o[ $l ] ) && is_array( $o[ $l ] ) ) {
				foreach ( $o[ $l ] as $k => $v ) {
					if ( is_string( $v ) && '' !== $v ) { $out[ $l ][ (string) $k ] = $v; }
				}
			}
		}
		return $out;
	}

	/** Keeps only known keys, drops empty values and values identical to the default. */
	public static function sanitize( $in ) {
		$def = self::defaults();
		$out = array( 'fa' => array(), 'en' => array() );
		if ( ! is_array( $in ) ) { return $out; }
		foreach ( array( 'fa', 'en' ) as $l ) {
			if ( empty( $in[ $l ] ) || ! is_array( $in[ $l ] ) ) { continue; }
			foreach ( $in[ $l ] as $k => $v ) {
				$k = (string) $k;
				if ( ! isset( $def[ $k ] ) || ! is_string( $v ) ) { continue; }
				$v = trim( sanitize_textarea_field( $v ) );
				if ( '' === $v || $v === $def[ $k ][ $l ] ) { continue; }
				$out[ $l ][ $k ] = mb_substr( $v, 0, 1000 );
			}
		}
		return $out;
	}

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$ov = self::overrides();
		$groups = self::catalog();
		echo '<div class="wrap"><h1>PinoMed texts</h1>';
		echo '<p>Change any button, heading or message of the PinoMed pages. Type your wording in the Persian and/or English box; <strong>leave a box empty to keep the default</strong> (shown under it). For the long pages (About, Contact, How to Use, Privacy) use <a href="' . esc_url( admin_url( 'options-general.php?page=pinomed-pages' ) ) . '">PinoMed page texts</a>.</p>';
		echo '<p><input type="search" id="pmt-q" class="regular-text" placeholder="Search texts (Persian, English or key)…" aria-label="Search texts"></p>';
		echo '<form method="post" action="options.php" id="pmt-form">';
		settings_fields( 'pinomed_texts' );
		$seen = array();
		foreach ( $groups as $g ) {
			$rows = '';
			foreach ( $g['keys'] as $row ) {
				$k = $row['k'];
				if ( isset( $seen[ $k ] ) ) { continue; }
				$seen[ $k ] = 1;
				$cells = '';
				foreach ( array( 'fa' => 'rtl', 'en' => 'ltr' ) as $l => $dir ) {
					$cells .= sprintf(
						'<td><textarea rows="2" class="large-text" dir="%1$s" name="%2$s[%3$s][%4$s]" aria-label="%4$s (%3$s)">%5$s</textarea><p class="description" dir="%1$s">%6$s</p></td>',
						esc_attr( $dir ), esc_attr( self::OPT ), esc_attr( $l ), esc_attr( $k ),
						esc_textarea( isset( $ov[ $l ][ $k ] ) ? $ov[ $l ][ $k ] : '' ),
						esc_html( (string) $row[ $l ] )
					);
				}
				$also = array_merge( isset( $row['same'] ) ? $row['same'] : array(), array_column( isset( $row['also'] ) ? $row['also'] : array(), 'g' ) );
				$note = $also ? '<p class="description">Also used on: ' . esc_html( implode( ', ', $also ) ) . ( empty( $row['also'] ) ? '' : ' (their default wording differs a little; your text replaces all of them)' ) . '</p>' : '';
				$rows .= '<tr class="pmt-row"><th scope="row"><code>' . esc_html( $k ) . '</code>' . $note . '</th>' . $cells . '</tr>';
			}
			if ( '' === $rows ) { continue; }
			echo '<h2>' . esc_html( $g['label'] ) . '</h2><table class="widefat striped" style="table-layout:fixed"><thead><tr><th style="width:130px">Key</th><th>Persian</th><th>English</th></tr></thead><tbody>' . $rows . '</tbody></table>';
		}
		submit_button( 'Save texts' );
		echo '</form><p class="description">If a caching plugin is active, clear its cache after saving so visitors see the new wording.</p>';
		echo '<script>(function(){var f=document.getElementById("pmt-form"),q=document.getElementById("pmt-q");'
			. 'f.addEventListener("submit",function(){[].forEach.call(f.querySelectorAll("textarea"),function(t){if(!t.value.trim())t.disabled=true})});' // empty = default; also keeps the form under PHP max_input_vars
			. 'q.addEventListener("input",function(){var s=q.value.trim().toLowerCase();[].forEach.call(f.querySelectorAll(".pmt-row"),function(r){r.style.display=!s||r.textContent.toLowerCase().indexOf(s)>-1||[].some.call(r.querySelectorAll("textarea"),function(t){return t.value.toLowerCase().indexOf(s)>-1})?"":"none"})})})();</script>';
		echo '</div>';
	}
}
