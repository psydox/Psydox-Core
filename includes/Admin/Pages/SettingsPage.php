<?php
/**
 * Settings admin page.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Admin\Pages;

use Psydox\WPHub\Core\Plugin;
use Psydox\WPHub\Settings\SettingsManager;

class SettingsPage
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

        echo '<div class="wrap psydox-hub-wrap">';
        echo '<h1>' . esc_html__('Psydox WP Hub Settings', 'psydox-wp-hub') . '</h1>';

        echo '<form action="options.php" method="post">';
        settings_fields(SettingsManager::SETTINGS_GROUP);
        do_settings_sections('psydox-wp-hub-settings');
        submit_button(__('Save Settings', 'psydox-wp-hub'));
        echo '</form>';

        $clear_cache_url = wp_nonce_url(
            add_query_arg(
                [
                    'action' => 'psydox_hub_clear_cache',
                    'redirect_page' => 'psydox-wp-hub-settings',
                ],
                admin_url('admin-post.php')
            ),
            'psydox_hub_clear_cache'
        );

        echo '<p>';
        echo '<a class="button button-secondary" data-psydox-confirm="' . esc_attr__('Clear all cached registry and metadata data?', 'psydox-wp-hub') . '" href="' . esc_url($clear_cache_url) . '">' . esc_html__('Clear Cache Now', 'psydox-wp-hub') . '</a>';
        echo '</p>';

        echo '</div>';
    }
}
