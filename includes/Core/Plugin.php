<?php
/**
 * Main plugin container.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Core;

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

class Plugin
{
    private SettingsManager $settings_manager;

    private CacheManager $cache_manager;

    private Logger $logger;

    private RegistryService $registry_service;

    private PluginMetadataService $metadata_service;

    private PluginInstaller $installer;

    private PluginUpdater $updater;

    private PluginActivator $activator;

    private PluginDeactivator $deactivator;

    private PluginUninstaller $uninstaller;

    public function __construct(
        SettingsManager $settings_manager,
        CacheManager $cache_manager,
        Logger $logger,
        RegistryService $registry_service,
        PluginMetadataService $metadata_service,
        PluginInstaller $installer,
        PluginUpdater $updater,
        PluginActivator $activator,
        PluginDeactivator $deactivator,
        PluginUninstaller $uninstaller
    ) {
        $this->settings_manager = $settings_manager;
        $this->cache_manager    = $cache_manager;
        $this->logger           = $logger;
        $this->registry_service = $registry_service;
        $this->metadata_service = $metadata_service;
        $this->installer        = $installer;
        $this->updater          = $updater;
        $this->activator        = $activator;
        $this->deactivator      = $deactivator;
        $this->uninstaller      = $uninstaller;
    }

    public function get_settings_manager(): SettingsManager
    {
        return $this->settings_manager;
    }

    public function get_cache_manager(): CacheManager
    {
        return $this->cache_manager;
    }

    public function get_logger(): Logger
    {
        return $this->logger;
    }

    public function get_registry_service(): RegistryService
    {
        return $this->registry_service;
    }

    public function get_metadata_service(): PluginMetadataService
    {
        return $this->metadata_service;
    }

    public function get_installer(): PluginInstaller
    {
        return $this->installer;
    }

    public function get_updater(): PluginUpdater
    {
        return $this->updater;
    }

    public function get_activator(): PluginActivator
    {
        return $this->activator;
    }

    public function get_deactivator(): PluginDeactivator
    {
        return $this->deactivator;
    }

    public function get_uninstaller(): PluginUninstaller
    {
        return $this->uninstaller;
    }
}
