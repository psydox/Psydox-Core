<?php
/**
 * Plugin Name: Psydox WP Hub
 * Plugin URI: https://github.com/Psydox/psydox-wp-hub
 * Description: Centralized plugin management hub for approved Psydox WordPress plugins.
 * Version: 2026.05.27.1517
 * Requires at least: 6.5
 * Requires PHP: 8.2
 * Author: Psydox
 * Author URI: https://github.com/Psydox
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Text Domain: psydox-wp-hub
 * Domain Path: /languages
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

if (! defined('ABSPATH')) {
    exit;
}

define('PSYDOX_WP_HUB_VERSION', '2026.05.27.1517');
define('PSYDOX_WP_HUB_FILE', __FILE__);
define('PSYDOX_WP_HUB_PATH', plugin_dir_path(__FILE__));
define('PSYDOX_WP_HUB_URL', plugin_dir_url(__FILE__));
define('PSYDOX_WP_HUB_BASENAME', plugin_basename(__FILE__));

spl_autoload_register(
    static function (string $class): void {
        $prefix = 'Psydox\\WPHub\\';

        if (strpos($class, $prefix) !== 0) {
            return;
        }

        $relative_class = substr($class, strlen($prefix));
        $relative_path  = str_replace('\\', DIRECTORY_SEPARATOR, $relative_class) . '.php';
        $file           = PSYDOX_WP_HUB_PATH . 'includes' . DIRECTORY_SEPARATOR . $relative_path;

        if (is_readable($file)) {
            require_once $file;
        }
    }
);

add_action(
    'plugins_loaded',
    static function (): void {
        $bootstrap = new \Psydox\WPHub\Core\Bootstrap();
        $bootstrap->run();
    }
);

register_activation_hook(
    __FILE__,
    ['Psydox\\WPHub\\Core\\Bootstrap', 'activate']
);

register_deactivation_hook(
    __FILE__,
    ['Psydox\\WPHub\\Core\\Bootstrap', 'deactivate']
);
