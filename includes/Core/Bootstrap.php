<?php
/**
 * Bootstraps the plugin.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Core;

use Psydox\WPHub\Admin\AdminMenu;
use Psydox\WPHub\Cache\CacheManager;
use Psydox\WPHub\Helpers\Logger;
use Psydox\WPHub\Installer\PluginInstaller;
use Psydox\WPHub\Registry\RegistryService;
use Psydox\WPHub\Services\PluginActivator;
use Psydox\WPHub\Services\PluginDeactivator;
use Psydox\WPHub\Services\PluginMetadataService;
use Psydox\WPHub\Services\PluginUninstaller;
use Psydox\WPHub\Settings\SettingsManager;
use Psydox\WPHub\Updater\PluginUpdater;

class Bootstrap
{
    public const CRON_HOOK = 'psydox_wp_hub_update_check';

    /**
     * Run plugin runtime hooks.
     *
     * @return void
     */
    public function run(): void
    {
        $plugin = $this->build_plugin();

        add_action(
            'init',
            static function (): void {
                load_plugin_textdomain('psydox-wp-hub', false, dirname(PSYDOX_WP_HUB_BASENAME) . '/languages');
            }
        );

        if (is_admin()) {
            $admin = new AdminMenu($plugin);
            $admin->register();
        }

        add_action(
            self::CRON_HOOK,
            static function () use ($plugin): void {
                $plugin->get_updater()->refresh_updates_cache();
            }
        );
    }

    /**
     * Setup default options and scheduled events.
     *
     * @return void
     */
    public static function activate(): void
    {
        $defaults = SettingsManager::defaults();
        $settings = get_option(SettingsManager::OPTION_KEY, []);

        if (! is_array($settings)) {
            $settings = [];
        }

        update_option(SettingsManager::OPTION_KEY, wp_parse_args($settings, $defaults));

        if (! wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'hourly', self::CRON_HOOK);
        }
    }

    /**
     * Clear scheduled events.
     *
     * @return void
     */
    public static function deactivate(): void
    {
        $timestamp = wp_next_scheduled(self::CRON_HOOK);

        if ($timestamp) {
            wp_unschedule_event($timestamp, self::CRON_HOOK);
        }
    }

    /**
     * Build dependency container.
     *
     * @return Plugin
     */
    private function build_plugin(): Plugin
    {
        $settings_manager = new SettingsManager();
        $cache_manager    = new CacheManager('psydox_wp_hub_');
        $logger           = new Logger($settings_manager);

        $registry_service = new RegistryService($settings_manager, $cache_manager, $logger);
        $metadata_service = new PluginMetadataService($cache_manager, $logger);

        $installer   = new PluginInstaller($logger);
        $activator   = new PluginActivator($logger);
        $deactivator = new PluginDeactivator($logger);
        $uninstaller = new PluginUninstaller($deactivator, $logger);
        $updater     = new PluginUpdater($registry_service, $metadata_service, $cache_manager, $logger);

        return new Plugin(
            $settings_manager,
            $cache_manager,
            $logger,
            $registry_service,
            $metadata_service,
            $installer,
            $updater,
            $activator,
            $deactivator,
            $uninstaller
        );
    }
}
