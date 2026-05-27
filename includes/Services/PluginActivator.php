<?php
/**
 * Plugin activator service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Services;

use Psydox\WPHub\Helpers\Logger;

class PluginActivator
{
    private Logger $logger;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    public function activate(string $plugin_file): array
    {
        if (! current_user_can('activate_plugins')) {
            return ['success' => false, 'message' => __('Insufficient permissions to activate plugins.', 'psydox-wp-hub')];
        }

        $result = activate_plugin($plugin_file);

        if (is_wp_error($result)) {
            $this->logger->debug('Plugin activation failed', ['plugin_file' => $plugin_file, 'error' => $result->get_error_message()]);
            return ['success' => false, 'message' => $result->get_error_message()];
        }

        return ['success' => true, 'message' => __('Plugin activated.', 'psydox-wp-hub')];
    }
}
