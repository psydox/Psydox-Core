<?php
/**
 * Plugin uninstaller service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Services;

use Psydox\WPHub\Helpers\Logger;

class PluginUninstaller
{
    private PluginDeactivator $deactivator;

    private Logger $logger;

    public function __construct(PluginDeactivator $deactivator, Logger $logger)
    {
        $this->deactivator = $deactivator;
        $this->logger = $logger;
    }

    public function uninstall(string $plugin_file): array
    {
        if (! current_user_can('delete_plugins')) {
            return ['success' => false, 'message' => __('Insufficient permissions to uninstall plugins.', 'psydox-wp-hub')];
        }

        if (is_plugin_active($plugin_file)) {
            $this->deactivator->deactivate($plugin_file);
        }

        require_once ABSPATH . 'wp-admin/includes/plugin.php';

        $deleted = delete_plugins([$plugin_file]);

        if (is_wp_error($deleted)) {
            $this->logger->debug('Plugin uninstall failed', ['plugin_file' => $plugin_file, 'error' => $deleted->get_error_message()]);
            return ['success' => false, 'message' => $deleted->get_error_message()];
        }

        if (! $deleted) {
            return ['success' => false, 'message' => __('Plugin uninstall failed.', 'psydox-wp-hub')];
        }

        wp_clean_plugins_cache(true);

        return ['success' => true, 'message' => __('Plugin uninstalled.', 'psydox-wp-hub')];
    }
}
