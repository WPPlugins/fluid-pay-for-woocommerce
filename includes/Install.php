<?php

namespace FpPmGwWc;

defined( 'ABSPATH' ) || exit;


final class Install {
	private Container $c;

	public function __construct( Container $c ) {
		$this->c = $c;
	}

	public function get_db_version_key(): string {
		return Constants::DB_VERSION_KEY;
	}

	private const LOCK_OPTION = Constants::PLUGIN_ID . '_updating';
	private const LOCK_TIMEOUT = 10 * MINUTE_IN_SECONDS;

	public function run_updates(): void {
		// Cheap pre-check: run_updates() is hooked to every admin request.
		if ( ! $this->get_runnable_updates() || ! $this->acquire_lock() ) {
			return;
		}

		try {
			// Re-read under the lock - a concurrent request may have finished them meanwhile.
			foreach ( $this->get_runnable_updates() as $key => $update ) {
				call_user_func( array( __CLASS__, $update ) );
				update_option( Constants::DB_VERSION_KEY, $key );
			}
		} finally {
			$this->release_lock();
		}
	}

	// Same atomic options-table lock as WC_Install::create_lock().
	private function acquire_lock(): bool {
		global $wpdb;
		$now = time();

		// phpcs:disable WordPress.DB.DirectDatabaseQuery
		return (bool) $wpdb->query( $wpdb->prepare(
			"INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %d, 'no')",
			self::LOCK_OPTION,
			$now
		) ) || (bool) $wpdb->query( $wpdb->prepare(
			"UPDATE {$wpdb->options} SET option_value = %d WHERE option_name = %s AND option_value < %d",
			$now,
			self::LOCK_OPTION,
			$now - self::LOCK_TIMEOUT
		) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery
	}

	private function release_lock(): void {
		delete_option( self::LOCK_OPTION );
	}

	public function get_all_updates(): array {
		$updates = array();
		foreach ( preg_grep( '/_\\d+$/', get_class_methods( __CLASS__ ) ) as $update ) {
			$updates[ substr( $update, strrpos( $update, '_' ) + 1 ) ] = $update;
		}

		return $updates;
	}

	public function get_runnable_updates(): array {
		$updates    = $this->get_all_updates();
		$db_version = get_option( Constants::DB_VERSION_KEY );
		// No stored version yet - run every update.
		if ( $db_version === false ) {
			add_option( Constants::DB_VERSION_KEY, 0 );
			$db_version = 0;
		}
		$updates = array_filter(
			$updates,
			function ( $key ) use ( $db_version ) {
				return $key > $db_version;
			},
			ARRAY_FILTER_USE_KEY
		);
		ksort( $updates );

		return $updates;
	}

	// Renames the general settings' live/test-prefixed keys to production/sandbox.
	public static function update_1(): void {
		$option_key = Constants::PLUGIN_ID . '_settings_general';
		$raw        = get_option( $option_key, '' );

		if ( empty( $raw ) ) {
			return;
		}

		$data = json_decode( $raw, true );

		if ( ! is_array( $data ) ) {
			return;
		}

		$key_map = array(
			'test_mode'        => 'sandbox_mode',
			'test_api_url'     => 'sandbox_api_url',
			'test_public_key'  => 'sandbox_public_key',
			'test_api_key'     => 'sandbox_api_key',
			'test_merchant_id' => 'sandbox_merchant_id',
			'test_webhook'     => 'sandbox_webhook',
			'live_api_url'     => 'production_api_url',
			'live_public_key'  => 'production_public_key',
			'live_api_key'     => 'production_api_key',
			'live_webhook'     => 'production_webhook',
		);

		$migrated = array();
		foreach ( $data as $key => $value ) {
			$migrated[ $key_map[ $key ] ?? $key ] = $value;
		}

		update_option( $option_key, wp_json_encode( $migrated ) );
	}
}
