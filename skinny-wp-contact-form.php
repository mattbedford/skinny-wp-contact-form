<?php
/**
 * Plugin Name: Skinny WP Contact Form
 * Plugin URI: https://github.com/mattbedford/skinny-wp-contact-form
 * Description: Lean contact form that sends through Brevo, with its own spam protection
 * Version: 1.1.1
 * Requires PHP: 7.4
 * Author: Matt Bedford
 * Author Uri: https://mattbedford.com
 * License: GPL-2.0+
 * Text Domain: skinny-contact-form
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'SKINNY_CF_VERSION', '1.1.1' );
define( 'SKINNY_CF_PATH', plugin_dir_path( __FILE__ ) );
define( 'SKINNY_CF_URL', plugin_dir_url( __FILE__ ) );

require_once SKINNY_CF_PATH . 'vendor/autoload.php';

use SkinnyContactForm\Admin\SettingsPage;
use SkinnyContactForm\Form\ContactForm;

// Initialize admin settings
if ( is_admin() ) {
    new SettingsPage();
}

// Initialize contact form shortcode
new ContactForm();
