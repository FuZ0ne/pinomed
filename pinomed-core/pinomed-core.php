<?php
/**
 * Plugin Name: PinoMed Core
 * Description: PinoMed: trolleys (with item photos), checklists, exams (question bank), approval-based accounts and the AI assistant. Loads the shared PinoMed header, bottom bar and styles itself.
 * Version: 1.9.6
 * Requires PHP: 7.4
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Text Domain: pinomed-core
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }
define( 'PINOMED_VERSION', '1.9.6' );
define( 'PINOMED_URL', plugin_dir_url( __FILE__ ) );
define( 'PINOMED_DIR', plugin_dir_path( __FILE__ ) );

foreach ( array( 'database', 'permissions', 'post-types', 'trolleys', 'checklists', 'exams', 'settings', 'auth', 'ai', 'urls', 'registrations', 'n8n', 'pages', 'frontend', 'pwa', 'chats', 'aiadmin', 'trolleysync', 'activity', 'texts', 'pagetexts' ) as $pm_file ) {
	require_once __DIR__ . '/includes/class-' . $pm_file . '.php';
}

register_activation_hook( __FILE__, function () {
	PinoMed_Database::install();
	PinoMed_Permissions::install_roles();
} );

add_action( 'plugins_loaded', function () {
	PinoMed_Database::maybe_upgrade();
	PinoMed_Post_Types::init();
	PinoMed_Trolleys::init();
	PinoMed_Checklists::init();
	PinoMed_Exams::init();
	PinoMed_Settings::init();
	PinoMed_Auth::init();
	PinoMed_AI::init();
	PinoMed_URLs::init();
	PinoMed_Registrations::init();
	PinoMed_N8N::init();
	PinoMed_Pages::init();
	PinoMed_Frontend::init();
	PinoMed_PWA::init();
	PinoMed_Chats::init();
	PinoMed_AIAdmin::init();
	PinoMed_TrolleySync::init();
	PinoMed_Activity::init();
	PinoMed_Texts::init();
	PinoMed_PageTexts::init();
} );
