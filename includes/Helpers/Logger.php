<?php
/**
 * Debug logger wrapper.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Helpers;

use Psydox\WPHub\Settings\SettingsManager;

class Logger
{
    private SettingsManager $settings_manager;

    public function __construct(SettingsManager $settings_manager)
    {
        $this->settings_manager = $settings_manager;
    }

    public function debug(string $message, array $context = []): void
    {
        if (! $this->settings_manager->is_debug_logging_enabled()) {
            return;
        }

        $payload = [
            'message' => $message,
            'context' => $context,
        ];

        error_log('[Psydox WP Hub] ' . wp_json_encode($payload));
    }
}
