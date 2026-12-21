<?php
/**
 * PHPUnit bootstrap file.
 *
 * @package wordpress/secure-custom-fields
 */

// Load Composer dependencies.
require_once dirname( dirname( __DIR__ ) ) . '/vendor/autoload.php';

// Initialize WordBless.
\WorDBless\Load::load();

// WordPress 7.2 runs cron on shutdown, where it reads $_SERVER['REQUEST_URI'], which isn't set here.
remove_action( 'init', 'wp_cron' );
remove_action( 'shutdown', '_wp_cron' );

// Load our plugin.
require dirname( dirname( __DIR__ ) ) . '/secure-custom-fields.php';

// Load abstract test base classes.
require_once __DIR__ . '/includes/fields/abstract-class-acf-field-test.php';
