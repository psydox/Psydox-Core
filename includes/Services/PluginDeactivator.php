<?php
/**
 * Plugin deactivator service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Services;

use Psydox\WPHub\Helpers\Logger;

class PluginDeactivator
{
    private Logger $logger;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    public function deactivate(string $plugin_file): array
    {
        if (! current_user_can('activate_plugins')) {
            return ['success' => false, 'message' => __('Insufficient permissions to deactivate plugins.', 'psydox-wp-hub')];
        }

        deactivate_plugins($plugin_file, false, false);

        $this->logger->debug('Plugin deactivated', ['plugin_file' => $plugin_file]);

        return ['success' => true, 'message' => __('Plugin deactivated.', 'psydox-wp-hub')];
    }
}
