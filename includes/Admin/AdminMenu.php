<?php
/**
 * Admin menu and action controller.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Admin;

use Psydox\WPHub\Admin\Pages\AboutPage;
use Psydox\WPHub\Admin\Pages\DashboardPage;
use Psydox\WPHub\Admin\Pages\PluginsPage;
use Psydox\WPHub\Admin\Pages\SettingsPage;
use Psydox\WPHub\Admin\Pages\UpdatesPage;
use Psydox\WPHub\Core\Plugin;
use Psydox\WPHub\Services\HubUpdateService;

class AdminMenu
{
    private Plugin $plugin;

    public function __construct(Plugin $plugin)
    {
        $this->plugin = $plugin;
    }

    public function register(): void
    {
        add_action('admin_menu', [$this, 'register_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
        add_action('admin_notices', [$this, 'render_notices']);
        add_action('admin_init', [$this->plugin->get_settings_manager(), 'register']);

        add_action('admin_post_psydox_hub_sync_registry', [$this, 'handle_sync_registry']);
        add_action('admin_post_psydox_hub_install', [$this, 'handle_install']);
        add_action('admin_post_psydox_hub_activate', [$this, 'handle_activate']);
        add_action('admin_post_psydox_hub_deactivate', [$this, 'handle_deactivate']);
        add_action('admin_post_psydox_hub_update', [$this, 'handle_update']);
        add_action('admin_post_psydox_hub_update_all', [$this, 'handle_update_all']);
        add_action('admin_post_psydox_hub_uninstall', [$this, 'handle_uninstall']);
        add_action('admin_post_psydox_hub_clear_cache', [$this, 'handle_clear_cache']);
        add_action('admin_post_psydox_hub_update_self', [$this, 'handle_update_self']);
    }

    public function register_menu(): void
    {
        $capability = 'manage_options';

        add_menu_page(
            __('Psydox WP Hub', 'psydox-wp-hub'),
            __('Psydox WP Hub', 'psydox-wp-hub'),
            $capability,
            'psydox-wp-hub-dashboard',
            [$this, 'render_dashboard_page'],
            'dashicons-admin-plugins',
            58
        );

        add_submenu_page(
            'psydox-wp-hub-dashboard',
            __('Dashboard', 'psydox-wp-hub'),
            __('Dashboard', 'psydox-wp-hub'),
            $capability,
            'psydox-wp-hub-dashboard',
            [$this, 'render_dashboard_page']
        );

        add_submenu_page(
            'psydox-wp-hub-dashboard',
            __('Plugins', 'psydox-wp-hub'),
            __('Plugins', 'psydox-wp-hub'),
            $capability,
            'psydox-wp-hub-plugins',
            [$this, 'render_plugins_page']
        );

        add_submenu_page(
            'psydox-wp-hub-dashboard',
            __('Updates', 'psydox-wp-hub'),
            __('Updates', 'psydox-wp-hub'),
            $capability,
            'psydox-wp-hub-updates',
            [$this, 'render_updates_page']
        );

        add_submenu_page(
            'psydox-wp-hub-dashboard',
            __('Settings', 'psydox-wp-hub'),
            __('Settings', 'psydox-wp-hub'),
            $capability,
            'psydox-wp-hub-settings',
            [$this, 'render_settings_page']
        );

        add_submenu_page(
            'psydox-wp-hub-dashboard',
            __('About', 'psydox-wp-hub'),
            __('About', 'psydox-wp-hub'),
            $capability,
            'psydox-wp-hub-about',
            [$this, 'render_about_page']
        );
    }

    public function enqueue_assets(string $hook_suffix): void
    {
        if (false === strpos($hook_suffix, 'psydox-wp-hub')) {
            return;
        }

        wp_enqueue_style(
            'psydox-wp-hub-admin',
            PSYDOX_WP_HUB_URL . 'assets/css/admin.css',
            [],
            PSYDOX_WP_HUB_VERSION
        );

        wp_enqueue_script(
            'psydox-wp-hub-admin',
            PSYDOX_WP_HUB_URL . 'assets/js/admin.js',
            [],
            PSYDOX_WP_HUB_VERSION,
            true
        );
    }

    public function render_notices(): void
    {
        if (! isset($_GET['psydox_notice'])) {
            return;
        }

        $message = sanitize_text_field(wp_unslash((string) $_GET['psydox_notice']));
        $type = isset($_GET['psydox_notice_type']) ? sanitize_key((string) $_GET['psydox_notice_type']) : 'success';

        $class = ('error' === $type) ? 'notice notice-error' : 'notice notice-success';

        printf('<div class="%1$s is-dismissible"><p>%2$s</p></div>', esc_attr($class), esc_html($message));
    }

    public function render_dashboard_page(): void
    {
        (new DashboardPage($this->plugin))->render();
    }

    public function render_plugins_page(): void
    {
        (new PluginsPage($this->plugin))->render();
    }

    public function render_updates_page(): void
    {
        (new UpdatesPage($this->plugin))->render();
    }

    public function render_settings_page(): void
    {
        (new SettingsPage($this->plugin))->render();
    }

    public function render_about_page(): void
    {
        (new AboutPage())->render();
    }

    public function handle_sync_registry(): void
    {
        $this->verify_action('psydox_hub_sync_registry', 'manage_options');

        $registry = $this->plugin->get_registry_service()->get_registry(true);

        if (empty($registry)) {
            $this->redirect_with_notice(__('Registry sync failed.', 'psydox-wp-hub'), 'error');
        }

        $this->redirect_with_notice(__('Registry synchronized successfully.', 'psydox-wp-hub'));
    }

    public function handle_install(): void
    {
        $this->verify_action('psydox_hub_install', 'install_plugins');

        $slug = $this->get_slug();

        if ('' !== $this->resolve_plugin_file($slug)) {
            $this->redirect_with_notice(__('Plugin is already installed.', 'psydox-wp-hub'), 'success', 'psydox-wp-hub-plugins');
        }

        $metadata = $this->get_metadata_for_slug($slug);

        if (empty($metadata)) {
            $this->redirect_with_notice(__('Plugin metadata not found.', 'psydox-wp-hub'), 'error');
        }

        $result = $this->plugin->get_installer()->install((string) $metadata['download_url']);
        $this->redirect_with_result($result, 'psydox-wp-hub-plugins');
    }

    public function handle_activate(): void
    {
        $this->verify_action('psydox_hub_activate', 'activate_plugins');

        $plugin_file = $this->resolve_plugin_file($this->get_slug());
        if ('' === $plugin_file) {
            $this->redirect_with_notice(__('Plugin file not found.', 'psydox-wp-hub'), 'error', 'psydox-wp-hub-plugins');
        }

        $result = $this->plugin->get_activator()->activate($plugin_file);
        $this->redirect_with_result($result, 'psydox-wp-hub-plugins');
    }

    public function handle_deactivate(): void
    {
        $this->verify_action('psydox_hub_deactivate', 'activate_plugins');

        $plugin_file = $this->resolve_plugin_file($this->get_slug());
        if ('' === $plugin_file) {
            $this->redirect_with_notice(__('Plugin file not found.', 'psydox-wp-hub'), 'error', 'psydox-wp-hub-plugins');
        }

        $result = $this->plugin->get_deactivator()->deactivate($plugin_file);
        $this->redirect_with_result($result, 'psydox-wp-hub-plugins');
    }

    public function handle_update(): void
    {
        $this->verify_action('psydox_hub_update', 'update_plugins');

        $slug = $this->get_slug();
        $metadata = $this->get_metadata_for_slug($slug);
        $plugin_file = $this->resolve_plugin_file($slug);

        if ('' === $plugin_file || empty($metadata['download_url'])) {
            $this->redirect_with_notice(__('Plugin update data not found.', 'psydox-wp-hub'), 'error');
        }

        $result = $this->plugin->get_updater()->update_plugin($plugin_file, (string) $metadata['download_url']);
        $this->redirect_with_result($result, 'psydox-wp-hub-updates');
    }

    public function handle_update_all(): void
    {
        $this->verify_action('psydox_hub_update_all', 'update_plugins');

        $updates = $this->plugin->get_updater()->get_cached_updates();

        if (empty($updates)) {
            $this->redirect_with_notice(__('No updates available.', 'psydox-wp-hub'), 'error', 'psydox-wp-hub-updates');
        }

        $errors = 0;

        foreach ($updates as $slug => $data) {
            $plugin_file = $this->resolve_plugin_file((string) $slug);
            $download_url = (string) ($data['download_url'] ?? '');

            if ('' === $plugin_file || '' === $download_url) {
                $errors++;
                continue;
            }

            $result = $this->plugin->get_updater()->update_plugin($plugin_file, $download_url);
            if (empty($result['success'])) {
                $errors++;
            }
        }

        if ($errors > 0) {
            $this->redirect_with_notice(__('Some plugins could not be updated.', 'psydox-wp-hub'), 'error', 'psydox-wp-hub-updates');
        }

        $this->redirect_with_notice(__('All plugins updated successfully.', 'psydox-wp-hub'), 'success', 'psydox-wp-hub-updates');
    }

    public function handle_uninstall(): void
    {
        $this->verify_action('psydox_hub_uninstall', 'delete_plugins');

        $plugin_file = $this->resolve_plugin_file($this->get_slug());

        if ('' === $plugin_file) {
            $this->redirect_with_notice(__('Plugin file not found.', 'psydox-wp-hub'), 'error');
        }

        $result = $this->plugin->get_uninstaller()->uninstall($plugin_file);
        $this->redirect_with_result($result, 'psydox-wp-hub-plugins');
    }

    public function handle_clear_cache(): void
    {
        $this->verify_action('psydox_hub_clear_cache', 'manage_options');

        $deleted = $this->plugin->get_cache_manager()->clear_all();
        $this->plugin->get_registry_service()->clear_cache();
        $this->plugin->get_settings_manager()->set('last_update_check', '');
        delete_option('psydox_wp_hub_last_update_check');

        $message = sprintf(
            /* translators: %d number of cache rows removed. */
            __('Hub cache cleared. Removed %d cache entries.', 'psydox-wp-hub'),
            $deleted
        );

        $page = isset($_GET['redirect_page']) ? sanitize_key(wp_unslash((string) $_GET['redirect_page'])) : 'psydox-wp-hub-dashboard';
        if ('' === $page) {
            $page = 'psydox-wp-hub-dashboard';
        }

        $this->redirect_with_notice($message, 'success', $page);
    }

    public function handle_update_self(): void
    {
        $this->verify_action('psydox_hub_update_self', 'update_plugins');

        $update_service = new HubUpdateService();
        $update_data = $update_service->get_update_data(PSYDOX_WP_HUB_VERSION);

        if (! empty($update_data['error'])) {
            $this->redirect_with_notice((string) $update_data['error'], 'error', 'psydox-wp-hub-updates');
        }

        if (empty($update_data['update_available'])) {
            $this->redirect_with_notice(__('Psydox WP Hub is already up to date.', 'psydox-wp-hub'), 'success', 'psydox-wp-hub-updates');
        }

        $download_url = (string) ($update_data['download_url'] ?? '');
        if ('' === $download_url) {
            $this->redirect_with_notice(__('Hub update package URL is missing.', 'psydox-wp-hub'), 'error', 'psydox-wp-hub-updates');
        }

        $result = $this->plugin->get_updater()->update_plugin(PSYDOX_WP_HUB_BASENAME, $download_url);
        $this->redirect_with_result($result, 'psydox-wp-hub-updates');
    }

    private function verify_action(string $nonce_action, string $capability): void
    {
        if (! current_user_can($capability)) {
            wp_die(esc_html__('You are not allowed to perform this action.', 'psydox-wp-hub'));
        }

        check_admin_referer($nonce_action);
    }

    private function get_slug(): string
    {
        if (! isset($_GET['slug'])) {
            return '';
        }

        return sanitize_key(wp_unslash((string) $_GET['slug']));
    }

    private function get_metadata_for_slug(string $slug): array
    {
        $registry = $this->plugin->get_registry_service()->get_registry();
        $ttl = $this->plugin->get_settings_manager()->get_cache_duration_seconds();

        foreach ($registry as $entry) {
            if ($slug !== (string) ($entry['slug'] ?? '')) {
                continue;
            }

            $metadata_url = esc_url_raw((string) ($entry['metadata_url'] ?? ''));
            if ('' === $metadata_url) {
                return [];
            }

            return $this->plugin->get_metadata_service()->get_metadata($slug, $metadata_url, $ttl);
        }

        return [];
    }

    private function resolve_plugin_file(string $slug): string
    {
        if (! function_exists('get_plugins')) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        $normalized_slug = $this->normalize_slug($slug);

        $plugins = get_plugins();

        foreach ($plugins as $plugin_file => $plugin_data) {
            $plugin_folder = dirname((string) $plugin_file);
            $normalized_folder = $this->normalize_slug($plugin_folder);

            if ($normalized_folder === $normalized_slug) {
                return (string) $plugin_file;
            }

            $text_domain = $this->normalize_slug((string) ($plugin_data['TextDomain'] ?? ''));
            if ($text_domain && $text_domain === $normalized_slug) {
                return (string) $plugin_file;
            }
        }

        return '';
    }

    private function normalize_slug(string $value): string
    {
        return sanitize_key(strtolower($value));
    }

    private function redirect_with_result(array $result, string $page = 'psydox-wp-hub-plugins'): void
    {
        $message = (string) ($result['message'] ?? __('Operation completed.', 'psydox-wp-hub'));
        $type = ! empty($result['success']) ? 'success' : 'error';
        $this->redirect_with_notice($message, $type, $page);
    }

    private function redirect_with_notice(string $message, string $type = 'success', string $page = 'psydox-wp-hub-plugins'): void
    {
        $url = add_query_arg(
            [
                'page' => $page,
                'psydox_notice' => rawurlencode($message),
                'psydox_notice_type' => $type,
            ],
            admin_url('admin.php')
        );

        wp_safe_redirect($url);
        exit;
    }
}
