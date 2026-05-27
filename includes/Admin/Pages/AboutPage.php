<?php
/**
 * About admin page.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Admin\Pages;

class AboutPage
{
    public function render(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die(esc_html__('You are not allowed to access this page.', 'psydox-wp-hub'));
        }

        echo '<div class="wrap psydox-hub-wrap">';
        echo '<h1>' . esc_html__('About Psydox WP Hub', 'psydox-wp-hub') . '</h1>';
        echo '<p>' . esc_html__('Psydox WP Hub is an open-source control center for Psydox WordPress plugins. It gives you one clean place to discover plugins from the central Psydox registry, install them, activate or deactivate them, check for new versions, run updates, and uninstall them using native WordPress APIs.', 'psydox-wp-hub') . '</p>';
        echo '<p>' . esc_html__('The goal is to keep plugin management simple, predictable, and transparent. Instead of scanning random repositories, the Hub only reads from the official registry and each plugin metadata file so you always know exactly what is available and where updates come from.', 'psydox-wp-hub') . '</p>';
        echo '<p>' . esc_html__('Version: ', 'psydox-wp-hub') . esc_html(PSYDOX_WP_HUB_VERSION) . '</p>';
        echo '<p><a class="button button-secondary" target="_blank" rel="noopener noreferrer" href="' . esc_url('https://github.com/Psydox/psydox-wp-hub') . '">' . esc_html__('Check Project Repository', 'psydox-wp-hub') . '</a></p>';

        echo '<hr style="margin:24px 0;" />';
        echo '<h2>' . esc_html__('Support My Craft', 'psydox-wp-hub') . '</h2>';
        echo '<p>' . esc_html__('If you enjoy my plugins and they help your site, you can support my work. No pressure at all. Support is completely voluntary and always appreciated.', 'psydox-wp-hub') . '</p>';
        echo '<p><a class="button button-primary" target="_blank" rel="noopener noreferrer" href="' . esc_url('https://brianrosario.com/support-me/') . '">' . esc_html__('Support Me', 'psydox-wp-hub') . '</a></p>';
        echo '</div>';
    }
}
