<?php
/**
 * Transient cache manager.
 *
 * @package PsydoxWPHub
 */

declare(strict_types=1);

namespace Psydox\WPHub\Cache;

class CacheManager
{
    private string $prefix;

    public function __construct(string $prefix = 'psydox_wp_hub_')
    {
        $this->prefix = $prefix;
    }

    public function get(string $key)
    {
        return get_transient($this->build_key($key));
    }

    public function set(string $key, $value, int $ttl): bool
    {
        return set_transient($this->build_key($key), $value, $ttl);
    }

    public function delete(string $key): bool
    {
        return delete_transient($this->build_key($key));
    }

    /**
     * Clear all hub transients.
     *
     * @return int Number of deleted rows.
     */
    public function clear_all(): int
    {
        global $wpdb;

        if (! isset($wpdb) || ! method_exists($wpdb, 'prepare')) {
            return 0;
        }

        $transient_like = '_transient_' . $wpdb->esc_like($this->prefix) . '%';
        $timeout_like = '_transient_timeout_' . $wpdb->esc_like($this->prefix) . '%';

        $deleted = $wpdb->query(
            $wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
                $transient_like,
                $timeout_like
            )
        );

        return is_numeric($deleted) ? (int) $deleted : 0;
    }

    private function build_key(string $key): string
    {
        return $this->prefix . md5($key);
    }
}
