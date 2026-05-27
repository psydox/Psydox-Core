<?php
/**
 * Plugin update service.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Updater;

use Psydox\WPHub\Cache\CacheManager;
use Psydox\WPHub\Helpers\Logger;
use Psydox\WPHub\Registry\RegistryService;
use Psydox\WPHub\Services\PluginMetadataService;

class PluginUpdater
{
    private RegistryService $registry_service;

    private PluginMetadataService $metadata_service;

    private CacheManager $cache_manager;

    private Logger $logger;

    public function __construct(RegistryService $registry_service, PluginMetadataService $metadata_service, CacheManager $cache_manager, Logger $logger)
    {
        $this->registry_service = $registry_service;
        $this->metadata_service = $metadata_service;
        $this->cache_manager = $cache_manager;
        $this->logger = $logger;
    }

    public function refresh_updates_cache(): void
    {
        $registry = $this->registry_service->get_registry(true);

        $updates = [];

        foreach ($registry as $item) {
            $slug = sanitize_key((string) ($item['slug'] ?? ''));
            $metadata_url = esc_url_raw((string) ($item['metadata_url'] ?? ''));

            if ('' === $slug || '' === $metadata_url) {
                continue;
            }

            $metadata = $this->metadata_service->get_metadata($slug, $metadata_url, HOUR_IN_SECONDS);
            if (empty($metadata)) {
                continue;
            }

            $installed_version = $this->get_installed_version($slug);

            if ($installed_version && version_compare($installed_version, (string) $metadata['version'], '<')) {
                $updates[$slug] = [
                    'installed_version' => $installed_version,
                    'latest_version' => (string) $metadata['version'],
                    'download_url' => (string) $metadata['download_url'],
                ];
            }
        }

        $this->cache_manager->set('updates', $updates, HOUR_IN_SECONDS);
        update_option('psydox_wp_hub_last_update_check', gmdate('c'), false);
    }

    public function get_cached_updates(): array
    {
        $updates = $this->cache_manager->get('updates');

        return is_array($updates) ? $updates : [];
    }

    public function update_plugin(string $plugin_file, string $download_url): array
    {
        if (! current_user_can('update_plugins')) {
            return ['success' => false, 'message' => __('Insufficient permissions to update plugins.', 'psydox-wp-hub')];
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        $skin = new \Automatic_Upgrader_Skin();
        $upgrader = new \Plugin_Upgrader($skin);

        $result = $upgrader->run(
            [
                'package' => esc_url_raw($download_url),
                'destination' => WP_PLUGIN_DIR,
                'clear_destination' => true,
                'clear_working' => true,
                'is_multi' => false,
                'hook_extra' => [
                    'plugin' => $plugin_file,
                    'type' => 'plugin',
                    'action' => 'update',
                ],
            ]
        );

        if (is_wp_error($result)) {
            return ['success' => false, 'message' => $result->get_error_message()];
        }

        if (! $result) {
            $message = $this->get_skin_error_message($skin, __('Update failed.', 'psydox-wp-hub'));
            $this->logger->debug('Plugin update failed', ['plugin' => $plugin_file, 'message' => $message]);
            return ['success' => false, 'message' => $message];
        }

        wp_clean_plugins_cache(true);

        return ['success' => true, 'message' => __('Plugin updated successfully.', 'psydox-wp-hub')];
    }

    public function check_for_updates(): void
    {
        $this->refresh_updates_cache();
    }

    private function get_installed_version(string $slug): string
    {
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $normalized_slug = $this->normalize_slug($slug);

        $plugins = get_plugins();

        foreach ($plugins as $plugin_file => $plugin_data) {
            $plugin_folder = dirname((string) $plugin_file);
            $normalized_folder = $this->normalize_slug($plugin_folder);
            $text_domain = $this->normalize_slug((string) ($plugin_data['TextDomain'] ?? ''));

            if ($normalized_folder === $normalized_slug || ($text_domain && $text_domain === $normalized_slug)) {
                return (string) ($plugin_data['Version'] ?? '');
            }
        }

        return '';
    }

    private function normalize_slug(string $value): string
    {
        return sanitize_key(strtolower($value));
    }

    /**
     * Extract a readable error message from upgrader skin output.
     *
     * @param \Automatic_Upgrader_Skin $skin Upgrader skin instance.
     * @param string                    $fallback Fallback message.
     *
     * @return string
     */
    private function get_skin_error_message(\Automatic_Upgrader_Skin $skin, string $fallback): string
    {
        if (isset($skin->result) && is_wp_error($skin->result)) {
            return $skin->result->get_error_message();
        }

        if (method_exists($skin, 'get_upgrade_messages')) {
            $messages = $skin->get_upgrade_messages();

            if (is_array($messages)) {
                $messages = array_filter(array_map('trim', $messages));

                if (! empty($messages)) {
                    return (string) reset($messages);
                }
            }
        }

        return $fallback;
    }
}
