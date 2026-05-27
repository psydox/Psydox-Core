<?php
/**
 * Psydox WP Hub self-update service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Services;

class HubUpdateService
{
    private const RELEASE_API_URL = 'https://api.github.com/repos/Psydox/psydox-wp-hub/releases/latest';

    /**
     * Get update details for Psydox WP Hub.
     *
     * @param string $installed_version Installed plugin version.
     *
     * @return array<string,mixed>
     */
    public function get_update_data(string $installed_version): array
    {
        $response = wp_remote_get(
            self::RELEASE_API_URL,
            [
                'timeout' => 20,
                'headers' => [
                    'Accept' => 'application/vnd.github+json',
                    'User-Agent' => 'Psydox-WP-Hub/' . PSYDOX_WP_HUB_VERSION,
                ],
            ]
        );

        if (is_wp_error($response)) {
            return [
                'installed_version' => $installed_version,
                'latest_version' => '',
                'download_url' => '',
                'changelog_url' => 'https://github.com/Psydox/psydox-wp-hub/releases',
                'update_available' => false,
                'error' => $response->get_error_message(),
            ];
        }

        if (200 !== (int) wp_remote_retrieve_response_code($response)) {
            return [
                'installed_version' => $installed_version,
                'latest_version' => '',
                'download_url' => '',
                'changelog_url' => 'https://github.com/Psydox/psydox-wp-hub/releases',
                'update_available' => false,
                'error' => __('Unable to fetch the latest Hub release information.', 'psydox-wp-hub'),
            ];
        }

        $payload = json_decode((string) wp_remote_retrieve_body($response), true);

        if (! is_array($payload)) {
            return [
                'installed_version' => $installed_version,
                'latest_version' => '',
                'download_url' => '',
                'changelog_url' => 'https://github.com/Psydox/psydox-wp-hub/releases',
                'update_available' => false,
                'error' => __('Invalid Hub release payload received.', 'psydox-wp-hub'),
            ];
        }

        $tag_name = sanitize_text_field((string) ($payload['tag_name'] ?? ''));
        $latest_version = $this->normalize_version($tag_name);
        $download_url = $this->resolve_download_url($payload);
        $changelog_url = esc_url_raw((string) ($payload['html_url'] ?? 'https://github.com/Psydox/psydox-wp-hub/releases'));

        $update_available = false;
        if ('' !== $latest_version) {
            $update_available = version_compare($installed_version, $latest_version, '<');
        }

        return [
            'installed_version' => $installed_version,
            'latest_version' => $latest_version,
            'download_url' => $download_url,
            'changelog_url' => $changelog_url,
            'update_available' => $update_available,
            'error' => '',
        ];
    }

    /**
     * Normalize a Git tag to a WP-compatible version string.
     *
     * @param string $version Raw version/tag.
     *
     * @return string
     */
    private function normalize_version(string $version): string
    {
        $version = trim($version);
        $version = ltrim($version, 'vV');

        return sanitize_text_field($version);
    }

    /**
     * Find a usable zip package URL from release payload.
     *
     * @param array<string,mixed> $payload GitHub release payload.
     *
     * @return string
     */
    private function resolve_download_url(array $payload): string
    {
        $assets = $payload['assets'] ?? [];

        if (is_array($assets)) {
            foreach ($assets as $asset) {
                if (! is_array($asset)) {
                    continue;
                }

                $name = strtolower((string) ($asset['name'] ?? ''));
                if ('' === $name || ! str_ends_with($name, '.zip')) {
                    continue;
                }

                $url = esc_url_raw((string) ($asset['browser_download_url'] ?? ''));
                if ('' !== $url) {
                    return $url;
                }
            }
        }

        $tag_name = sanitize_text_field((string) ($payload['tag_name'] ?? ''));
        if ('' !== $tag_name) {
            return esc_url_raw('https://github.com/Psydox/psydox-wp-hub/releases/download/' . rawurlencode($tag_name) . '/psydox-wp-hub.zip');
        }

        return '';
    }
}
