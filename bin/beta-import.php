<?php
/**
 * One run on the test copy: loads the database from db.sql.gz next to this file into this WordPress, then removes
 * itself (docs/test-copy.md, "Texts and captions"). The deploy (.github/workflows/deploy-staging.yml) fills in the
 * three values below, uploads both files over FTP into a folder with a random name and calls this file once.
 *
 * - Only a POST with the right code; any other call removes the folder at once.
 * - Only into a WordPress whose wp-config.php says the expected environment and whose address is the expected one,
 *   and only a dump with that same address: never the live site by mistake.
 * - Users stay as they are: the users tables are never touched, so the logins of the admin go on working.
 * - The new tables load beside the old ones and take their place in one step: a load that stops halfway changes
 *   nothing on the site.
 *
 * @package amour
 */

declare(strict_types=1);

const AMOUR_SYNC_TOKEN_SHA256 = '__AMOUR_TOKEN_SHA256__';
const AMOUR_SYNC_HOST         = '__AMOUR_HOST__';
const AMOUR_SYNC_ENV          = '__AMOUR_ENV__';
const AMOUR_SYNC_KEEP         = array( 'users', 'usermeta' );
const AMOUR_SYNC_NEW          = 'amoursync_';
const AMOUR_SYNC_OLD          = 'amourold_';

/**
 * Says how it went, removes this folder and stops.
 *
 * @param int   $code HTTP status.
 * @param array $out  The answer, as JSON.
 */
function amour_sync_end( int $code, array $out ): void {
	foreach ( (array) scandir( __DIR__ ) as $file ) {
		if ( is_file( __DIR__ . '/' . $file ) ) {
			unlink( __DIR__ . '/' . $file );
		}
	}
	rmdir( __DIR__ );
	http_response_code( $code );
	header( 'Content-Type: application/json; charset=utf-8' );
	header( 'Cache-Control: no-store' );
	echo json_encode( $out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
	exit;
}

/**
 * The host of an address, with its port when it has one.
 *
 * @param string $url Address.
 */
function amour_sync_host( string $url ): string {
	$host = (string) parse_url( $url, PHP_URL_HOST );
	$port = parse_url( $url, PHP_URL_PORT );
	return strtolower( $host . ( $port ? ':' . $port : '' ) );
}

$amour_token = isset( $_POST['token'] ) ? (string) $_POST['token'] : '';
if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || 64 !== strlen( AMOUR_SYNC_TOKEN_SHA256 )
	|| ! hash_equals( AMOUR_SYNC_TOKEN_SHA256, hash( 'sha256', $amour_token ) ) ) {
	amour_sync_end( 403, array( 'ok' => false, 'error' => 'Not allowed.' ) );
}

ignore_user_abort( true );
set_time_limit( 300 );

// WordPress only as far as its database connection.
define( 'SHORTINIT', true );
require dirname( __DIR__, 2 ) . '/wp-load.php';
global $wpdb;
$amour_db     = $wpdb->dbh;
$amour_prefix = $wpdb->prefix;

/**
 * Runs one statement; on an error throws it.
 *
 * @param string $sql Statement.
 */
function amour_sync_query( string $sql ) {
	global $amour_db;
	$result = mysqli_query( $amour_db, $sql );
	if ( false === $result ) {
		throw new RuntimeException( mysqli_error( $amour_db ) . ' — in: ' . substr( $sql, 0, 120 ) );
	}
	return $result;
}

/**
 * The tables of this database whose names start with a given prefix.
 *
 * @param string $start Prefix.
 * @return string[]
 */
function amour_sync_tables( string $start ): array {
	global $amour_db;
	$like   = mysqli_real_escape_string( $amour_db, addcslashes( $start, '_%\\' ) );
	$tables = array();
	$result = amour_sync_query( "SHOW TABLES LIKE '{$like}%'" );
	while ( $row = mysqli_fetch_row( $result ) ) {
		$tables[] = $row[0];
	}
	return $tables;
}

/** Removes the tables of an unfinished load. */
function amour_sync_clean(): void {
	foreach ( array_merge( amour_sync_tables( AMOUR_SYNC_NEW ), amour_sync_tables( AMOUR_SYNC_OLD ) ) as $table ) {
		amour_sync_query( "DROP TABLE IF EXISTS `{$table}`" );
	}
}

try {
	if ( ! defined( 'WP_ENVIRONMENT_TYPE' ) || AMOUR_SYNC_ENV !== WP_ENVIRONMENT_TYPE ) {
		throw new RuntimeException( 'wp-config.php here does not say WP_ENVIRONMENT_TYPE ' . AMOUR_SYNC_ENV . '.' );
	}
	$amour_site = (string) $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'siteurl'" );
	if ( AMOUR_SYNC_HOST !== amour_sync_host( $amour_site ) ) {
		throw new RuntimeException( 'This WordPress is not ' . AMOUR_SYNC_HOST . '.' );
	}
	$amour_file = gzopen( __DIR__ . '/db.sql.gz', 'rb' );
	if ( false === $amour_file ) {
		throw new RuntimeException( 'No db.sql.gz next to this file.' );
	}

	amour_sync_clean();
	$amour_loaded = array();
	$amour_count  = 0;
	$amour_sql    = '';
	$amour_dump   = '';
	while ( false !== ( $amour_line = gzgets( $amour_file ) ) ) {
		if ( '' === $amour_sql && ( '' === trim( $amour_line ) || str_starts_with( $amour_line, '--' ) || str_starts_with( $amour_line, '/*M!' ) ) ) {
			continue; // Comments, and MariaDB-only settings that MySQL would read as an empty query.
		}
		$amour_sql .= $amour_line;
		if ( ! str_ends_with( rtrim( $amour_line ), ';' ) ) {
			continue;
		}
		$amour_statement = rtrim( $amour_sql );
		$amour_sql       = '';

		if ( preg_match( '/^(?:LOCK TABLES|UNLOCK TABLES|\/\*!\d+ ALTER TABLE)/', $amour_statement ) ) {
			continue; // Locks and key switches of the dump: not needed for new tables.
		}
		if ( preg_match( '/^(?:SET |COMMIT;|\/\*!\d+ SET )/', $amour_statement ) ) {
			amour_sync_query( $amour_statement );
			continue;
		}
		if ( ! preg_match( '/^(DROP TABLE IF EXISTS|CREATE TABLE|INSERT INTO) `([A-Za-z0-9_]+)`/', $amour_statement, $amour_m ) ) {
			throw new RuntimeException( 'Unexpected statement in the dump: ' . substr( $amour_statement, 0, 80 ) );
		}
		if ( ! str_starts_with( $amour_m[2], $amour_prefix ) ) {
			throw new RuntimeException( "The table {$amour_m[2]} in the dump has another prefix than {$amour_prefix} here." );
		}
		$amour_base = substr( $amour_m[2], strlen( $amour_prefix ) );
		if ( in_array( $amour_base, AMOUR_SYNC_KEEP, true ) ) {
			continue; // Users stay as they are.
		}
		if ( 'options' === $amour_base && 'INSERT INTO' === $amour_m[1]
			&& preg_match( "/\\(\\d+,'siteurl','([^']*)'/", $amour_statement, $amour_url ) ) {
			$amour_dump = $amour_url[1];
		}
		$amour_loaded[ $amour_base ] = true;
		amour_sync_query( $amour_m[1] . ' `' . AMOUR_SYNC_NEW . $amour_base . '`' . substr( $amour_statement, strlen( $amour_m[0] ) ) );
		++$amour_count;
	}
	gzclose( $amour_file );

	if ( '' !== trim( $amour_sql ) ) {
		throw new RuntimeException( 'The dump ends in the middle of a statement.' );
	}
	if ( ! isset( $amour_loaded['options'], $amour_loaded['posts'], $amour_loaded['postmeta'] ) ) {
		throw new RuntimeException( 'The dump has no options, posts or postmeta.' );
	}
	if ( AMOUR_SYNC_HOST !== amour_sync_host( $amour_dump ) ) {
		throw new RuntimeException( 'The dump is for ' . ( $amour_dump ? $amour_dump : 'an unknown address' ) . ', not ' . AMOUR_SYNC_HOST . '.' );
	}

	// All new tables take their place in one step; the old ones go after.
	$amour_pairs = array();
	foreach ( array_keys( $amour_loaded ) as $amour_base ) {
		$amour_table = $amour_prefix . $amour_base;
		if ( in_array( $amour_table, amour_sync_tables( $amour_table ), true ) ) {
			$amour_pairs[] = "`{$amour_table}` TO `" . AMOUR_SYNC_OLD . "{$amour_base}`";
		}
		$amour_pairs[] = '`' . AMOUR_SYNC_NEW . "{$amour_base}` TO `{$amour_table}`";
	}
	amour_sync_query( 'RENAME TABLE ' . implode( ', ', $amour_pairs ) );
	amour_sync_clean();

	amour_sync_end(
		200,
		array(
			'ok'         => true,
			'tables'     => array_keys( $amour_loaded ),
			'statements' => $amour_count,
			'kept'       => AMOUR_SYNC_KEEP,
		)
	);
} catch ( Throwable $amour_error ) {
	try {
		amour_sync_clean();
	} catch ( Throwable $amour_ignored ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- the first error is the one to report.
	}
	amour_sync_end( 500, array( 'ok' => false, 'error' => $amour_error->getMessage() ) );
}
