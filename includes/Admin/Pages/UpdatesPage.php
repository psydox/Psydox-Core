<?php
/**
 * Updates admin page.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Admin\Pages;

use Psydox\WPHub\Core\Plugin;
use Psydox\WPHub\Services\HubUpdateService;

class UpdatesPage
{
    private Plugin $plugin;

    public function __construct(Plugin $plugin)
    {
        $this->plugin = $plugin;
    }

    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'psydox-wp-hub'));
        }

        $this->plugin->get_updater()->refresh_updates_cache();
        $updates = $this->plugin->get_updater()->get_cached_updates();
        $hub_update_service = new HubUpdateService();
        $hub_update = $hub_update_service->get_update_data(PSYDOX_WP_HUB_VERSION);

        echo '<div class="wrap psydox-hub-wrap">';
        echo '<h1>' . esc_html__('Psydox Plugin Updates', 'psydox-wp-hub') . '</h1>';

        echo '<h2>' . esc_html__('Psydox WP Hub Self-Update', 'psydox-wp-hub') . '</h2>';

        if (! empty($hub_update['error'])) {
            echo '<div class="notice notice-warning inline"><p>' . esc_html((string) $hub_update['error']) . '</p></div>';
        }

        echo '<table class="widefat striped" style="max-width:920px; margin-bottom:20px;">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__('Component', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Installed Version', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Latest Version', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Status', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Actions', 'psydox-wp-hub') . '</th>';
        echo '</tr></thead><tbody><tr>';

        $latest_hub_version = (string) ($hub_update['latest_version'] ?? '');
        if ('' === $latest_hub_version) {
            $latest_hub_version = __('Unknown', 'psydox-wp-hub');
        }

        $hub_status = ! empty($hub_update['update_available']) ? __('Update Available', 'psydox-wp-hub') : __('Up to date', 'psydox-wp-hub');

        echo '<td>' . esc_html__('Psydox WP Hub', 'psydox-wp-hub') . '</td>';
        echo '<td>' . esc_html(PSYDOX_WP_HUB_VERSION) . '</td>';
        echo '<td>' . esc_html($latest_hub_version) . '</td>';
        echo '<td>' . esc_html($hub_status) . '</td>';
        echo '<td><div class="psydox-hub-actions">';

        if (! empty($hub_update['update_available']) && empty($hub_update['error']) && ! empty($hub_update['download_url'])) {
            $update_self_url = wp_nonce_url(
                add_query_arg(['action' => 'psydox_hub_update_self'], admin_url('admin-post.php')),
                'psydox_hub_update_self'
            );

            echo '<a class="button button-small psydox-hub-action-button" href="' . esc_url($update_self_url) . '">' . esc_html__('Update Hub', 'psydox-wp-hub') . '</a>';
        } else {
            echo '<span class="button button-small psydox-hub-action-button" aria-disabled="true">' . esc_html__('No Action Needed', 'psydox-wp-hub') . '</span>';
        }

        if (! empty($hub_update['changelog_url'])) {
            echo '<a class="button button-small psydox-hub-action-button" target="_blank" rel="noopener noreferrer" href="' . esc_url((string) $hub_update['changelog_url']) . '">' . esc_html__('Hub Changelog', 'psydox-wp-hub') . '</a>';
        }

        echo '</div></td>';
        echo '</tr></tbody></table>';

        echo '<h2>' . esc_html__('Managed Plugin Updates', 'psydox-wp-hub') . '</h2>';

        if (empty($updates)) {
            echo '<p>' . esc_html__('All Psydox plugins are up to date.', 'psydox-wp-hub') . '</p></div>';
            return;
        }

        $update_all_url = wp_nonce_url(
            add_query_arg(['action' => 'psydox_hub_update_all'], admin_url('admin-post.php')),
            'psydox_hub_update_all'
        );

        echo '<p><a class="button button-primary" href="' . esc_url($update_all_url) . '">' . esc_html__('Update All', 'psydox-wp-hub') . '</a></p>';

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__('Plugin Name', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Installed Version', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Latest Version', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Update Available', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Actions', 'psydox-wp-hub') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($updates as $slug => $data) {
            $update_url = wp_nonce_url(
                add_query_arg(
                    [
                        'action' => 'psydox_hub_update',
                        'slug' => (string) $slug,
                    ],
                    admin_url('admin-post.php')
                ),
                'psydox_hub_update'
            );

            echo '<tr>';
            echo '<td>' . esc_html((string) $slug) . '</td>';
            echo '<td>' . esc_html((string) ($data['installed_version'] ?? '')) . '</td>';
            echo '<td>' . esc_html((string) ($data['latest_version'] ?? '')) . '</td>';
            echo '<td>' . esc_html__('Yes', 'psydox-wp-hub') . '</td>';
            echo '<td><div class="psydox-hub-actions"><a class="button button-small psydox-hub-action-button" href="' . esc_url($update_url) . '">' . esc_html__('Update', 'psydox-wp-hub') . '</a></div></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
    }
}
