<?php
/**
 * Uninstall handler for Psydox WP Hub.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

delete_option('psydox_wp_hub_settings');
delete_option('psydox_wp_hub_registry_snapshot');

global $wpdb;

$transient_like = '_transient_psydox_wp_hub_%';
$timeout_like   = '_transient_timeout_psydox_wp_hub_%';

$wpdb->query(
    $wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
        $transient_like,
        $timeout_like
    )
);
