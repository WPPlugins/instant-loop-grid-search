<?php
/**
 * Cleanup performed when the plugin is deleted from WordPress.
 *
 * @package LoopGridFilterSuite
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_transient( 'ilgs_parent_term_options' );
delete_transient( 'ilgs_activation_redirect' );
delete_option( 'ilgs_onboarding_complete' );
