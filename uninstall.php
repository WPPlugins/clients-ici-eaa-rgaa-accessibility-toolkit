<?php
/**
 * Uninstall cleanup for Clients Ici EAA & RGAA Accessibility Toolkit.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'ci_eaa_settings' );
delete_transient( 'ci_eaa_last_audit' );
