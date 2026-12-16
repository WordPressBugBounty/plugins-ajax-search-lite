<?php

namespace WPDRMS\ASL\Cache\ORM;
\defined( 'ABSPATH' ) || exit; \defined( 'ASL_SCOPED' ) || ! \defined( 'ASL_PATH' ) || require_once ASL_PATH . 'vendor-prefixed/autoload.php';

use AjaxSearchLite\Vendor\WPDRMS\PluginCore\ORM\Model;

class CacheData extends Model {
	protected static string $table_name = 'asp_cache';
	protected static $primary_key       = 'hash';

	protected static array $columns = array(
		'hash'                 => 'VARCHAR(14) NOT NULL',
		'created_at'           => 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
		'content'              => 'MEDIUMTEXT',
		// '' for the visitors' entries, a logged-in user's own scope otherwise (ResultsCacheService::scope())
		'scope'                => "VARCHAR(16) NOT NULL DEFAULT ''",
		'INDEX idx_created_at' => '(created_at)',
		'INDEX idx_scope'      => '(scope)',
		'PRIMARY KEY'          => '(hash)',
	);

	public string $hash        = '';
	public ?string $created_at = null;
	public string $content     = '';
	public string $scope       = '';

	public function createdAtTimestamp(): int {
		return strtotime($this->created_at);
	}

	/**
	 * Writes an entry in one statement, over the existing one if there is any.
	 *
	 * The model's save() looks for the row first and then inserts or updates it: two requests caching the same
	 * search at once both found no row, both inserted, and the second one failed with a "Duplicate entry" error.
	 *
	 * @param string $hash    Max 14 characters
	 * @param string $content Empty for FileHybridCache, which keeps the content in a file
	 * @param string $scope   '' for the visitors' entries, a logged-in user's own scope otherwise
	 */
	public static function upsert( string $hash, string $content = '', string $scope = '' ): bool {
		global $wpdb;
		// The values are sent twice: MySQL 8.0.20+ deprecates VALUES(), MariaDB and MySQL 5.7 do not know its replacement
		$result = $wpdb->query( // phpcs:ignore
			$wpdb->prepare(
				'INSERT INTO ' . self::getTableName() . ' (hash, content, scope) VALUES (%s, %s, %s) ' . // phpcs:ignore
				'ON DUPLICATE KEY UPDATE content = %s, scope = %s, created_at = CURRENT_TIMESTAMP',
				$hash,
				$content,
				$scope,
				$content,
				$scope
			)
		);
		return $result !== false;
	}

	/**
	 * The visitors' entries, and the given scope's own: never another user's. The newest first.
	 *
	 * @param string $scope
	 * @param int    $limit 0 for all
	 * @return string[]
	 */
	public static function listHashes( string $scope = '', int $limit = 0 ): array {
		global $wpdb;
		$sql = 'SELECT hash FROM ' . self::getTableName() . " WHERE scope = '' OR scope = %s ORDER BY created_at DESC";
		if ( $limit > 0 ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return $wpdb->get_col( $wpdb->prepare( $sql . ' LIMIT %d', $scope, $limit ) ); // phpcs:ignore
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return $wpdb->get_col( $wpdb->prepare( $sql, $scope ) ); // phpcs:ignore
	}

	public static function count(): int {
		global $wpdb;
		return $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::getTableName() ); // phpcs:ignore
	}

	public static function olderThanCount( int $ttl_seconds ): int {
		global $wpdb;
		return $wpdb->get_var( // phpcs:ignore
			$wpdb->prepare(
				'SELECT count(*) FROM ' . self::getTableName() . ' WHERE created_at < %s', // phpcs:ignore
				date( 'Y-m-d H:i:s', time() - $ttl_seconds )
			)
		);
	}

	/**
	 * @param int $ttl_seconds
	 * @return string[]
	 */
	public static function listOlderThanHashes( int $ttl_seconds ): array {
		global $wpdb;
		return $wpdb->get_col( // phpcs:ignore
			$wpdb->prepare(
				'SELECT hash FROM ' . self::getTableName() . ' WHERE created_at < %s', // phpcs:ignore
				date( 'Y-m-d H:i:s', time() - $ttl_seconds )
			)
		);
	}

	public static function deleteOlderThan( int $ttl_seconds ): int {
		global $wpdb;
		$old_count = self::olderThanCount($ttl_seconds);
		$wpdb->query( // phpcs:ignore
			$wpdb->prepare(
				'DELETE FROM ' . self::getTableName() . ' WHERE created_at < %s', // phpcs:ignore
				date( 'Y-m-d H:i:s', time() - $ttl_seconds )
			)
		);
		return $old_count;
	}
}
