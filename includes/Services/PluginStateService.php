<?php
/**
 * Plugin state resolver.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Services;

class PluginStateService
{
    public function get_plugin_file_by_slug(string $slug): string
    {
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();

        foreach ($plugins as $plugin_file => $plugin_data) {
            if (str_starts_with($plugin_file, $slug . '/')) {
                return $plugin_file;
            }

            $text_domain = (string) ($plugin_data['TextDomain'] ?? '');
            if ($text_domain && $text_domain === $slug) {
                return $plugin_file;
            }
        }

        return '';
    }

    public function is_installed(string $slug): bool
    {
        return '' !== $this->get_plugin_file_by_slug($slug);
    }

    public function is_active(string $slug): bool
    {
        $plugin_file = $this->get_plugin_file_by_slug($slug);

        if ('' === $plugin_file) {
            return false;
        }

        return is_plugin_active($plugin_file);
    }

    public function get_installed_version(string $slug): string
    {
        $plugin_file = $this->get_plugin_file_by_slug($slug);

        if ('' === $plugin_file) {
            return '';
        }

        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $plugins = get_plugins();

        return (string) ($plugins[$plugin_file]['Version'] ?? '');
    }
}
