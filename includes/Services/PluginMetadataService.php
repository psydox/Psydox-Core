<?php
/**
 * Plugin metadata service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Services;

use Psydox\WPHub\Cache\CacheManager;
use Psydox\WPHub\Helpers\Logger;

class PluginMetadataService
{
    private CacheManager $cache_manager;

    private Logger $logger;

    public function __construct(CacheManager $cache_manager, Logger $logger)
    {
        $this->cache_manager = $cache_manager;
        $this->logger = $logger;
    }

    public function get_metadata(string $slug, string $metadata_url, int $ttl): array
    {
        $cache_key = 'meta_' . $slug;

        $cached = $this->cache_manager->get($cache_key);
        if (is_array($cached)) {
            return $cached;
        }

        $response = wp_remote_get(
            esc_url_raw($metadata_url),
            [
                'timeout' => 20,
                'user-agent' => 'Psydox-WP-Hub/' . PSYDOX_WP_HUB_VERSION,
            ]
        );

        if (is_wp_error($response)) {
            $this->logger->debug('Metadata fetch failed', ['slug' => $slug, 'error' => $response->get_error_message()]);
            return [];
        }

        if (200 !== (int) wp_remote_retrieve_response_code($response)) {
            $this->logger->debug('Metadata status code failure', ['slug' => $slug]);
            return [];
        }

        $data = json_decode((string) wp_remote_retrieve_body($response), true);

        if (! is_array($data) || ! $this->validate_metadata($data, $slug)) {
            $this->logger->debug('Metadata validation failed', ['slug' => $slug]);
            return [];
        }

        $this->cache_manager->set($cache_key, $data, $ttl);

        return $data;
    }

    private function validate_metadata(array $data, string $slug): bool
    {
        $required = ['name', 'slug', 'version', 'author', 'description', 'requires_wp', 'requires_php', 'repository', 'download_url', 'changelog_url'];

        foreach ($required as $key) {
            if (! isset($data[$key]) || '' === trim((string) $data[$key])) {
                return false;
            }
        }

        if ($slug !== (string) $data['slug']) {
            return false;
        }

        return true;
    }
}
