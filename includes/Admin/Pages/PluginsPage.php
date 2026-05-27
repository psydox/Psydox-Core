<?php
/**
 * Plugins admin page.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Admin\Pages;

use Psydox\WPHub\Core\Plugin;

class PluginsPage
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
        $ttl = $this->plugin->get_settings_manager()->get_cache_duration_seconds();

        echo '<div class="wrap psydox-hub-wrap">';
        echo '<h1>' . esc_html__('Psydox Plugins', 'psydox-wp-hub') . '</h1>';

        if (empty($registry)) {
            echo '<p>' . esc_html__('No plugins were loaded from the registry.', 'psydox-wp-hub') . '</p></div>';
            return;
        }

        echo '<table class="widefat striped">';
        echo '<thead><tr>';
        echo '<th>' . esc_html__('Plugin Name', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Description', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Installed Version', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Latest Version', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Status', 'psydox-wp-hub') . '</th>';
        echo '<th>' . esc_html__('Actions', 'psydox-wp-hub') . '</th>';
        echo '</tr></thead><tbody>';

        foreach ($registry as $entry) {
            $slug = sanitize_key((string) ($entry['slug'] ?? ''));
            $metadata_url = esc_url_raw((string) ($entry['metadata_url'] ?? ''));

            if ('' === $slug || '' === $metadata_url) {
                continue;
            }

            $meta = $this->plugin->get_metadata_service()->get_metadata($slug, $metadata_url, $ttl);
            $plugin_file = $this->resolve_plugin_file($slug);
            $installed = '' !== $plugin_file;
            $active = $installed ? is_plugin_active($plugin_file) : false;
            $installed_version = $installed ? $this->get_plugin_version($plugin_file) : '-';
            $latest = (string) ($meta['version'] ?? '-');
            $status = $active ? __('Active', 'psydox-wp-hub') : ($installed ? __('Installed', 'psydox-wp-hub') : __('Not Installed', 'psydox-wp-hub'));

            echo '<tr>';
            echo '<td><strong>' . esc_html((string) ($meta['name'] ?? $slug)) . '</strong></td>';
            echo '<td>' . esc_html((string) ($meta['description'] ?? '')) . '</td>';
            echo '<td>' . esc_html((string) $installed_version) . '</td>';
            echo '<td>' . esc_html($latest) . '</td>';
            echo '<td>' . esc_html($status) . '</td>';
            echo '<td><div class="psydox-hub-actions">' . wp_kses_post($this->render_actions($slug, $meta, $installed, $active, $installed_version, $latest)) . '</div></td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
    }

    private function render_actions(string $slug, array $meta, bool $installed, bool $active, string $installed_version, string $latest): string
    {
        $actions = [];

        if (! $installed && ! empty($meta['download_url'])) {
            $actions[] = $this->build_action_link('psydox_hub_install', 'psydox_hub_install', $slug, __('Install', 'psydox-wp-hub'));
        }

        if ($installed && ! $active) {
            $actions[] = $this->build_action_link('psydox_hub_activate', 'psydox_hub_activate', $slug, __('Activate', 'psydox-wp-hub'));
        }

        if ($installed && $active) {
            $actions[] = $this->build_action_link('psydox_hub_deactivate', 'psydox_hub_deactivate', $slug, __('Deactivate', 'psydox-wp-hub'));
        }

        if ($installed && '' !== $installed_version && '' !== $latest && version_compare($installed_version, $latest, '<')) {
            $actions[] = $this->build_action_link('psydox_hub_update', 'psydox_hub_update', $slug, __('Update', 'psydox-wp-hub'));
        }

        if ($installed) {
            $actions[] = $this->build_action_link(
                'psydox_hub_uninstall',
                'psydox_hub_uninstall',
                $slug,
                __('Uninstall', 'psydox-wp-hub'),
                [
                    'data-psydox-confirm' => __('This will uninstall the plugin. Continue?', 'psydox-wp-hub'),
                ]
            );
        }

        if (! empty($meta['repository'])) {
            $actions[] = '<a class="button button-small psydox-hub-action-button" target="_blank" rel="noopener noreferrer" href="' . esc_url((string) $meta['repository']) . '">' . esc_html__('View Details', 'psydox-wp-hub') . '</a>';
        }

        if (! empty($meta['changelog_url'])) {
            $actions[] = '<a class="button button-small psydox-hub-action-button" target="_blank" rel="noopener noreferrer" href="' . esc_url((string) $meta['changelog_url']) . '">' . esc_html__('Changelog', 'psydox-wp-hub') . '</a>';
        }

        return implode(' ', $actions);
    }

    private function build_action_link(string $action, string $nonce_action, string $slug, string $label, array $attrs = []): string
    {
        $url = wp_nonce_url(
            add_query_arg(
                [
                    'action' => $action,
                    'slug' => $slug,
                ],
                admin_url('admin-post.php')
            ),
            $nonce_action
        );

        $attributes = '';
        foreach ($attrs as $key => $value) {
            $attributes .= ' ' . esc_attr((string) $key) . '="' . esc_attr((string) $value) . '"';
        }

        return '<a class="button button-small psydox-hub-action-button" href="' . esc_url($url) . '"' . $attributes . '>' . esc_html($label) . '</a>';
    }

    private function resolve_plugin_file(string $slug): string
    {
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $normalized_slug = $this->normalize_slug($slug);

        foreach (get_plugins() as $plugin_file => $plugin_data) {
            $plugin_folder = dirname((string) $plugin_file);
            $normalized_folder = $this->normalize_slug($plugin_folder);

            if ($normalized_folder === $normalized_slug) {
                return (string) $plugin_file;
            }

            $text_domain = $this->normalize_slug((string) ($plugin_data['TextDomain'] ?? ''));
            if ($text_domain && $text_domain === $normalized_slug) {
                return (string) $plugin_file;
            }
        }

        return '';
    }

    private function normalize_slug(string $value): string
    {
        return sanitize_key(strtolower($value));
    }

    private function get_plugin_version(string $plugin_file): string
    {
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();

        return (string) ($plugins[$plugin_file]['Version'] ?? '');
    }
}
