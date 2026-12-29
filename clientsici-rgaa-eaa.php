<?php
/**
 * Plugin Name: Clients Ici — EAA & RGAA Accessibility Toolkit
 * Plugin URI:  https://clientsici.fr/plugin-rgaa-ecommerce/
 * Description: Code-level EAA, WCAG 2.1 AA & RGAA accessibility fixes (skip link, keyboard focus, new-tab notices, reduced motion), 100% local DOM & Media Library audit, and bilingual legal Accessibility Statement shortcode — zero third-party overlays.
 * Version:     2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author:      Clients Ici (Guillaume Samama)
 * Author URI:  https://clientsici.fr/
 * License:     GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clients-ici-eaa-rgaa-accessibility-toolkit
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CI_EAA_VERSION', '2.0.0' );
define( 'CI_EAA_PLUGIN_FILE', __FILE__ );
define( 'CI_EAA_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'CI_EAA_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

function ci_eaa_default_settings(): array {
	return [
		'enable_skip_link'       => 1,
		'skip_target'            => '#main',
		'enable_focus_visible'   => 1,
		'enable_blank_warning'   => 1,
		'enable_reduced_motion'  => 1,
		'enable_wc_aria_fix'     => 1,
		'statement_org'          => get_bloginfo( 'name' ),
		'statement_email'        => get_option( 'admin_email' ),
		'statement_level'        => 'partial',
	];
}

function ci_eaa_get_settings(): array {
	$saved = get_option( 'ci_eaa_settings', [] );
	if ( ! is_array( $saved ) ) {
		$saved = [];
	}
	return array_merge( ci_eaa_default_settings(), $saved );
}

function ci_eaa_sanitize_settings( $input ): array {
	$defaults = ci_eaa_default_settings();
	$in       = is_array( $input ) ? $input : [];
	$target   = isset( $in['skip_target'] ) ? sanitize_text_field( (string) $in['skip_target'] ) : $defaults['skip_target'];
	if ( '' === $target || '#' !== substr( $target, 0, 1 ) ) {
		$target = '#main';
	}
	$allowed_levels = [ 'full', 'partial', 'non' ];
	$level          = isset( $in['statement_level'] ) && in_array( $in['statement_level'], $allowed_levels, true )
		? $in['statement_level']
		: 'partial';

	return [
		'enable_skip_link'      => empty( $in['enable_skip_link'] ) ? 0 : 1,
		'skip_target'           => $target,
		'enable_focus_visible'  => empty( $in['enable_focus_visible'] ) ? 0 : 1,
		'enable_blank_warning'  => empty( $in['enable_blank_warning'] ) ? 0 : 1,
		'enable_reduced_motion' => empty( $in['enable_reduced_motion'] ) ? 0 : 1,
		'enable_wc_aria_fix'    => empty( $in['enable_wc_aria_fix'] ) ? 0 : 1,
		'statement_org'         => sanitize_text_field( (string) ( $in['statement_org'] ?? $defaults['statement_org'] ) ),
		'statement_email'       => sanitize_email( (string) ( $in['statement_email'] ?? $defaults['statement_email'] ) ),
		'statement_level'       => $level,
	];
}

require_once CI_EAA_PLUGIN_DIR . 'includes/class-ci-eaa-frontend.php';
require_once CI_EAA_PLUGIN_DIR . 'includes/class-ci-eaa-shortcode.php';
require_once CI_EAA_PLUGIN_DIR . 'includes/class-ci-eaa-scanner.php';
require_once CI_EAA_PLUGIN_DIR . 'includes/class-ci-eaa-admin.php';

add_action(
	'plugins_loaded',
	static function () {
		CI_EAA_Frontend::init();
		CI_EAA_Shortcode::init();
		if ( is_admin() ) {
			CI_EAA_Admin::init();
		}
	}
);
