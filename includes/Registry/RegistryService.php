<?php
/**
 * Registry service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Registry;

use Psydox\WPHub\Cache\CacheManager;
use Psydox\WPHub\Helpers\Logger;
use Psydox\WPHub\Settings\SettingsManager;

class RegistryService
{
    private SettingsManager $settings_manager;

    private CacheManager $cache_manager;

    private Logger $logger;

    public function __construct(SettingsManager $settings_manager, CacheManager $cache_manager, Logger $logger)
    {
        $this->settings_manager = $settings_manager;
        $this->cache_manager = $cache_manager;
        $this->logger = $logger;
    }

    public function get_registry(bool $force_refresh = false): array
    {
        $cache_key = 'registry';

        if (! $force_refresh) {
            $cached = $this->cache_manager->get($cache_key);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $url = (string) $this->settings_manager->get('registry_url');

        $response = wp_remote_get(
            esc_url_raw($url),
            [
                'timeout' => 20,
                'user-agent' => 'Psydox-WP-Hub/' . PSYDOX_WP_HUB_VERSION,
            ]
        );

        if (is_wp_error($response)) {
            $this->logger->debug('Registry fetch failed', ['error' => $response->get_error_message()]);
            return [];
        }

        $status = (int) wp_remote_retrieve_response_code($response);
        if (200 !== $status) {
            $this->logger->debug('Registry response code error', ['status' => $status]);
            return [];
        }

        $body = (string) wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (! is_array($data) || ! $this->is_valid_registry($data)) {
            $this->logger->debug('Invalid registry payload', ['body' => $body]);
            return [];
        }

        $plugins = array_values($data['plugins']);

        $this->cache_manager->set($cache_key, $plugins, $this->settings_manager->get_cache_duration_seconds());
        $this->settings_manager->set('last_registry_sync', gmdate('c'));

        return $plugins;
    }

    public function clear_cache(): void
    {
        $this->cache_manager->delete('registry');
    }

    private function is_valid_registry(array $registry): bool
    {
        if (empty($registry['plugins']) || ! is_array($registry['plugins'])) {
            return false;
        }

        foreach ($registry['plugins'] as $entry) {
            if (! is_array($entry)) {
                return false;
            }

            if (empty($entry['slug']) || empty($entry['metadata_url'])) {
                return false;
            }

            if (! preg_match('/^[a-z0-9\-]+$/', (string) $entry['slug'])) {
                return false;
            }
        }

        return true;
    }
}
