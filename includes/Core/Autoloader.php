<?php
/**
 * Lightweight PSR-4 autoloader.
 *
 * @package Psydox\WPHub
 */

namespace Psydox\WPHub\Core;

final class Autoloader {
	private const PREFIX = 'Psydox\\WPHub\\';

	/**
	 * Register autoload callback.
	 *
	 * @return void
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
	}

	/**
	 * Autoload namespaced class.
	 *
	 * @param string $class Fully qualified class name.
	 *
	 * @return void
	 */
	private static function autoload( string $class ): void {
		if ( 0 !== strpos( $class, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$path     = PSYDOX_WP_HUB_PLUGIN_DIR . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';

		if ( file_exists( $path ) ) {
			require_once $path;
		}
	}
}
