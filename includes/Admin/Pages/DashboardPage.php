<?php
/**
 * Dashboard admin page.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Admin\Pages;

use Psydox\WPHub\Core\Plugin;

class DashboardPage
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

        $registry = $this->plugin->get_registry_service()->get_registry();
        $updates = $this->plugin->get_updater()->get_cached_updates();
        $settings = $this->plugin->get_settings_manager()->get_all();

        echo '<div class="wrap psydox-hub-wrap">';
        echo '<h1>' . esc_html__('Psydox WP Hub Dashboard', 'psydox-wp-hub') . '</h1>';

        echo '<div class="psydox-hub-grid">';
        $this->render_card(__('Installed Psydox Plugins', 'psydox-wp-hub'), (string) $this->count_installed_plugins($registry));
        $this->render_card(__('Available Updates', 'psydox-wp-hub'), (string) count($updates));
        $this->render_card(__('WordPress Version', 'psydox-wp-hub'), (string) get_bloginfo('version'));
        $this->render_card(__('PHP Version', 'psydox-wp-hub'), PHP_VERSION);
        $this->render_card(__('Hub Version', 'psydox-wp-hub'), PSYDOX_WP_HUB_VERSION);
        $this->render_card(__('Registry Status', 'psydox-wp-hub'), empty($registry) ? __('Unavailable', 'psydox-wp-hub') : __('Healthy', 'psydox-wp-hub'));
        $this->render_card(__('Last Registry Synchronization', 'psydox-wp-hub'), (string) ($settings['last_registry_sync'] ?? __('Never', 'psydox-wp-hub')));
        $this->render_card(__('Last Update Check', 'psydox-wp-hub'), (string) get_option('psydox_wp_hub_last_update_check', __('Never', 'psydox-wp-hub')));
        echo '</div>';

        $sync_url = wp_nonce_url(
            add_query_arg(['action' => 'psydox_hub_sync_registry'], admin_url('admin-post.php')),
            'psydox_hub_sync_registry'
        );

        $clear_cache_url = wp_nonce_url(
            add_query_arg(
                [
                    'action' => 'psydox_hub_clear_cache',
                    'redirect_page' => 'psydox-wp-hub-dashboard',
                ],
                admin_url('admin-post.php')
            ),
            'psydox_hub_clear_cache'
        );

        echo '<p style="margin-top:16px;">';
        echo '<a class="button button-secondary" href="' . esc_url($sync_url) . '">' . esc_html__('Sync Registry Now', 'psydox-wp-hub') . '</a>';
        echo ' <a class="button button-secondary" data-psydox-confirm="' . esc_attr__('Clear all cached registry and metadata data?', 'psydox-wp-hub') . '" href="' . esc_url($clear_cache_url) . '">' . esc_html__('Clear Cache', 'psydox-wp-hub') . '</a>';
        echo '</p>';

        echo '</div>';
    }

    private function render_card(string $label, string $value): void
    {
        echo '<div class="psydox-hub-card">';
        echo '<h2 style="margin-top:0;">' . esc_html($label) . '</h2>';
        echo '<p>' . esc_html($value) . '</p>';
        echo '</div>';
    }

    private function count_installed_plugins(array $registry): int
    {
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();
        $count = 0;

        foreach ($registry as $entry) {
            $slug = sanitize_key((string) ($entry['slug'] ?? ''));
            if ('' === $slug) {
                continue;
            }

            $normalized_slug = $this->normalize_slug($slug);

            foreach ($plugins as $plugin_file => $plugin_data) {
                $plugin_folder = dirname((string) $plugin_file);
                $normalized_folder = $this->normalize_slug($plugin_folder);
                $text_domain = $this->normalize_slug((string) ($plugin_data['TextDomain'] ?? ''));

                if ($normalized_folder === $normalized_slug || ($text_domain && $text_domain === $normalized_slug)) {
                    $count++;
                    break;
                }
            }
        }

        return $count;
    }

    private function normalize_slug(string $value): string
    {
        return sanitize_key(strtolower($value));
    }
}
