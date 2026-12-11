<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
class PinoMed_Post_Types {
	public static function init() { add_action( 'init', array( __CLASS__, 'register' ) ); }
	public static function register() {
		register_post_type( 'pm_trolley', array(
			'labels' => array( 'name' => 'Trolleys', 'singular_name' => 'Trolley', 'add_new_item' => 'Add Trolley', 'edit_item' => 'Edit Trolley' ),
			'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-heart',
			'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail' ),
			'capability_type' => array( 'pm_trolley', 'pm_trolleys' ), 'map_meta_cap' => true,
		) );
		register_post_type( 'pm_exam', array(
			'labels' => array( 'name' => 'Exams', 'singular_name' => 'Exam', 'add_new_item' => 'Add Exam', 'edit_item' => 'Edit Exam' ),
			'public' => false, 'show_ui' => true, 'show_in_menu' => true, 'menu_icon' => 'dashicons-welcome-learn-more',
			'supports' => array( 'title', 'editor', 'excerpt' ),
			'capability_type' => array( 'pm_exam', 'pm_exams' ), 'map_meta_cap' => true,
		) );
	}
}
