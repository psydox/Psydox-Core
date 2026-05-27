<?php
/**
 * Settings manager using Settings API.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Settings;

class SettingsManager
{
    public const OPTION_KEY = 'psydox_wp_hub_settings';

    public const SETTINGS_GROUP = 'psydox_wp_hub_settings_group';

    public static function defaults(): array
    {
        return [
            'registry_url' => 'https://raw.githubusercontent.com/Psydox/wp-plugin-registry/main/registry.json',
            'cache_duration' => 6,
            'enable_debug_logging' => 0,
            'enable_beta_releases' => 0,
            'automatic_update_checks' => 1,
            'last_registry_sync' => '',
            'last_update_check' => '',
        ];
    }

    public function register(): void
    {
        register_setting(
            self::SETTINGS_GROUP,
            self::OPTION_KEY,
            [
                'type' => 'array',
                'sanitize_callback' => [$this, 'sanitize_settings'],
                'default' => self::defaults(),
            ]
        );

        add_settings_section(
            'psydox_wp_hub_main',
            __('Hub Settings', 'psydox-wp-hub'),
            '__return_empty_string',
            'psydox-wp-hub-settings'
        );

        $this->register_field('registry_url', __('Registry URL', 'psydox-wp-hub'), 'text');
        $this->register_field('cache_duration', __('Cache Duration (hours)', 'psydox-wp-hub'), 'number');
        $this->register_field('enable_debug_logging', __('Enable Debug Logging', 'psydox-wp-hub'), 'checkbox');
        $this->register_field('enable_beta_releases', __('Enable Beta Releases', 'psydox-wp-hub'), 'checkbox');
        $this->register_field('automatic_update_checks', __('Automatic Update Checks', 'psydox-wp-hub'), 'checkbox');
    }

    public function get_all(): array
    {
        $settings = get_option(self::OPTION_KEY, []);

        if (! is_array($settings)) {
            $settings = [];
        }

        return wp_parse_args($settings, self::defaults());
    }

    public function get(string $key)
    {
        $settings = $this->get_all();

        return $settings[$key] ?? null;
    }

    public function set(string $key, $value): bool
    {
        $settings = $this->get_all();
        $settings[$key] = $value;

        return update_option(self::OPTION_KEY, $settings);
    }

    public function get_cache_duration_seconds(): int
    {
        $hours = absint((string) $this->get('cache_duration'));

        if ($hours <= 0) {
            $hours = 6;
        }

        return $hours * HOUR_IN_SECONDS;
    }

    public function sanitize_settings(array $settings): array
    {
        $defaults = self::defaults();

        $sanitized = [
            'registry_url' => esc_url_raw((string) ($settings['registry_url'] ?? $defaults['registry_url'])),
            'cache_duration' => max(1, absint((string) ($settings['cache_duration'] ?? $defaults['cache_duration']))),
            'enable_debug_logging' => empty($settings['enable_debug_logging']) ? 0 : 1,
            'enable_beta_releases' => empty($settings['enable_beta_releases']) ? 0 : 1,
            'automatic_update_checks' => empty($settings['automatic_update_checks']) ? 0 : 1,
            'last_registry_sync' => sanitize_text_field((string) ($this->get('last_registry_sync') ?? '')),
            'last_update_check' => sanitize_text_field((string) ($this->get('last_update_check') ?? '')),
        ];

        return wp_parse_args($sanitized, $defaults);
    }

    public function is_debug_logging_enabled(): bool
    {
        return (bool) $this->get('enable_debug_logging');
    }

    private function register_field(string $field_key, string $label, string $type): void
    {
        add_settings_field(
            $field_key,
            $label,
            [$this, 'render_field'],
            'psydox-wp-hub-settings',
            'psydox_wp_hub_main',
            [
                'key' => $field_key,
                'type' => $type,
            ]
        );
    }

    public function render_field(array $args): void
    {
        $key = (string) ($args['key'] ?? '');
        $type = (string) ($args['type'] ?? 'text');
        $value = $this->get($key);
        $name = self::OPTION_KEY . '[' . $key . ']';

        if ('checkbox' === $type) {
            printf(
                '<label><input type="checkbox" name="%1$s" value="1" %2$s /> %3$s</label>',
                esc_attr($name),
                checked((int) $value, 1, false),
                esc_html__('Enabled', 'psydox-wp-hub')
            );
            return;
        }

        $input_type = ('number' === $type) ? 'number' : 'url';
        printf(
            '<input class="regular-text" type="%1$s" name="%2$s" value="%3$s" />',
            esc_attr($input_type),
            esc_attr($name),
            esc_attr((string) $value)
        );
    }
}
