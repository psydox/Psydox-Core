<?php
/**
 * Plugin installer.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Installer;

use Psydox\WPHub\Helpers\Logger;

class PluginInstaller
{
    private Logger $logger;

    public function __construct(Logger $logger)
    {
        $this->logger = $logger;
    }

    public function install(string $download_url): array
    {
        if (! current_user_can('install_plugins')) {
            return ['success' => false, 'message' => __('Insufficient permissions to install plugins.', 'psydox-wp-hub')];
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/misc.php';
        require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

        wp_cache_flush();

        $skin = new \Automatic_Upgrader_Skin();
        $upgrader = new \Plugin_Upgrader($skin);

        $result = $upgrader->install(esc_url_raw($download_url));

        if (is_wp_error($result)) {
            $this->logger->debug('Plugin install error (WP_Error)', ['error' => $result->get_error_message()]);
            return ['success' => false, 'message' => $result->get_error_message()];
        }

        if (! $result) {
            $message = $this->get_skin_error_message($skin, __('Installation failed.', 'psydox-wp-hub'));
            $this->logger->debug('Plugin install failed', ['message' => $message]);
            return ['success' => false, 'message' => $message];
        }

        wp_clean_plugins_cache(true);

        return ['success' => true, 'message' => __('Plugin installed successfully.', 'psydox-wp-hub')];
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
