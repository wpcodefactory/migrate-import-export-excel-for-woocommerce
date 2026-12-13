<?php
/**
 * Prefixes the third-party PHP namespaces bundled with Store Migration for WooCommerce.
 *
 * WordPress loads every plugin in one process, so a library bundled by more than one plugin must not keep its own
 * namespace. This script, run by Composer after every autoload dump (post-autoload-dump in composer.json):
 *
 *   1. rewrites PhpSpreadsheet and its dependencies in vendor/ to the WPFactory\PROCM\Vendor\ prefix
 *      (PhpOffice\PhpSpreadsheet\ becomes WPFactory\PROCM\Vendor\PhpOffice\PhpSpreadsheet\, and so on),
 *   2. deletes what the plugin never loads (test suites, dot files, demo helpers, chart and PDF renderers),
 *   3. renames the PSR-4 keys of those packages in the generated Composer autoloader to the prefixed namespaces.
 *
 * The wpfactory/* packages already use their own WPFactory namespaces and are left as they are.
 *
 * Usage (from the plugin root): composer update (runs this), or by hand: php composer-build/prefix.php
 *
 * @author WPFactory
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$vendor_dir = isset( $argv[1] ) ? rtrim( $argv[1], '/\\' ) : dirname( __DIR__ ) . '/vendor';
$prefix     = 'WPFactory\\PROCM\\Vendor\\';

// Root namespaces of the third-party packages, and the package folders they live in.
$namespaces = array( 'PhpOffice\\PhpSpreadsheet', 'Composer\\Pcre', 'Psr\\SimpleCache', 'ZipStream', 'Matrix', 'Complex' );
$packages   = array( 'phpoffice/phpspreadsheet', 'composer/pcre', 'psr/simple-cache', 'maennchen/zipstream-php', 'markbaker/matrix', 'markbaker/complex' );

// Never loaded by the plugin: PHPUnit and demo helpers (Handler calls date_default_timezone_set), chart renderers
// (JpGraph), PDF writers (mPDF, Dompdf, TCPDF are not bundled), static analysis output and PHPStan rules.
$dead = array(
	'phpoffice/phpspreadsheet/src/PhpSpreadsheet/Helper/Handler.php',
	'phpoffice/phpspreadsheet/src/PhpSpreadsheet/Helper/Sample.php',
	'phpoffice/phpspreadsheet/src/PhpSpreadsheet/Helper/TextGrid.php',
	'phpoffice/phpspreadsheet/src/PhpSpreadsheet/Chart/Renderer',
	'phpoffice/phpspreadsheet/src/PhpSpreadsheet/Writer/Pdf.php',
	'phpoffice/phpspreadsheet/src/PhpSpreadsheet/Writer/Pdf',
	'composer/pcre/src/PHPStan',
	'composer/pcre/extension.neon',
	'maennchen/zipstream-php/results.sarif',
	'maennchen/zipstream-php/guides',
	'markbaker/matrix/buildPhar.php',
);

/**
 * Deletes a file or a folder with everything in it.
 *
 * @param string $path Path.
 */
function procm_prefix_delete( $path ) {
	if ( is_dir( $path ) && ! is_link( $path ) ) {
		foreach ( scandir( $path ) as $item ) {
			if ( '.' !== $item && '..' !== $item ) {
				procm_prefix_delete( $path . '/' . $item );
			}
		}
		rmdir( $path );
	} elseif ( file_exists( $path ) || is_link( $path ) ) {
		unlink( $path );
	}
}

/**
 * Rewrites the namespaces in one PHP file. A namespace is rewritten only where it starts a name (not inside another
 * name such as Engineering\Complex\), with one or two backslashes (code, or names in strings), and in namespace
 * declarations.
 *
 * @param string $code       File contents.
 * @param array  $namespaces Root namespaces.
 * @param string $prefix     Prefix with a trailing backslash.
 * @return string
 */
function procm_prefix_code( $code, $namespaces, $prefix ) {
	foreach ( $namespaces as $ns ) {
		$segments = explode( '\\', $ns );
		$code     = preg_replace( '/^(\s*)namespace\s+' . preg_quote( $ns, '/' ) . '\s*;/m', '$1namespace ' . str_replace( '\\', '\\\\', $prefix . $ns ) . ';', $code );
		$pattern  = '/(?<![\w\\\\])(\\\\{0,2})(' . implode( '(\\\\{1,2})', array_map( 'preg_quote', $segments ) ) . ')(\\\\{1,2})/';
		$code     = preg_replace_callback(
			$pattern,
			function ( $m ) use ( $prefix ) {
				$end = $m[ count( $m ) - 1 ];
				$sep = $end;
				if ( 0 === strpos( str_replace( '\\\\', '\\', $m[2] ), $prefix ) ) {
					return $m[0];
				}
				return $m[1] . str_replace( '\\', $sep, $prefix ) . $m[2] . $end;
			},
			$code
		);
	}
	return $code;
}

// 1. and 2. Package files.
$rewritten = 0;
foreach ( $packages as $package ) {
	$dir = $vendor_dir . '/' . $package;
	if ( ! is_dir( $dir ) ) {
		fwrite( STDERR, "Missing package folder: {$dir}" . PHP_EOL );
		exit( 1 );
	}
	// Dot files, test suites and docs anywhere in the package.
	$items = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ), RecursiveIteratorIterator::SELF_FIRST );
	$drop  = array();
	foreach ( $items as $item ) {
		$name = $item->getFilename();
		if ( '.' === $name[0] || ( $item->isDir() && in_array( strtolower( $name ), array( 'test', 'tests', 'docs', 'doc', 'examples', 'samples' ), true ) ) || preg_match( '/^(phpunit|psalm|phpstan|phpcs|infection|phpdoc)\b.*\.(xml|neon|json)(\.dist)?$/i', $name ) || preg_match( '/\.dist$/', $name ) ) {
			$drop[] = $item->getPathname();
		}
	}
	foreach ( $drop as $path ) {
		procm_prefix_delete( $path );
	}
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $dir, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( 'php' !== strtolower( $file->getExtension() ) ) {
			continue;
		}
		$code = file_get_contents( $file->getPathname() );
		$new  = procm_prefix_code( $code, $namespaces, $prefix );
		if ( $new !== $code ) {
			file_put_contents( $file->getPathname(), $new );
			++$rewritten;
		}
	}
}
foreach ( $dead as $path ) {
	procm_prefix_delete( $vendor_dir . '/' . $path );
}
echo "Prefixed {$rewritten} file(s)." . PHP_EOL;

// 3. Autoloader: the PSR-4 keys of the prefixed packages get the prefix.
$psr4_file = $vendor_dir . '/composer/autoload_psr4.php';
$code      = file_get_contents( $psr4_file );
foreach ( $namespaces as $ns ) {
	$key  = "'" . str_replace( '\\', '\\\\', $ns ) . "\\\\'";
	$code = str_replace( $key, "'" . str_replace( '\\', '\\\\', $prefix . $ns ) . "\\\\'", $code );
}
file_put_contents( $psr4_file, $code );

$static_file = $vendor_dir . '/composer/autoload_static.php';
$static      = file_get_contents( $static_file );
$map         = require $psr4_file; // Absolute folders, from $vendorDir and $baseDir.
$vendor_abs  = dirname( $psr4_file, 2 );
$base_abs    = dirname( $vendor_abs );
krsort( $map );
$lengths = array();
$dirs    = '';
foreach ( $map as $ns => $folders ) {
	$lengths[ $ns[0] ][ $ns ] = strlen( $ns );
	$dirs                    .= "        '" . str_replace( '\\', '\\\\', $ns ) . "' => \n        array (\n";
	foreach ( array_values( $folders ) as $n => $folder ) {
		$folder = str_replace( '\\', '/', $folder );
		$v      = str_replace( '\\', '/', $vendor_abs );
		$b      = str_replace( '\\', '/', $base_abs );
		if ( 0 === strpos( $folder, $v . '/' ) ) {
			$expr = "__DIR__ . '/..' . '" . substr( $folder, strlen( $v ) ) . "'";
		} elseif ( 0 === strpos( $folder, $b . '/' ) ) {
			$expr = "__DIR__ . '/../..' . '" . substr( $folder, strlen( $b ) ) . "'";
		} else {
			fwrite( STDERR, "Unexpected autoload folder: {$folder}" . PHP_EOL );
			exit( 1 );
		}
		$dirs .= "            {$n} => {$expr},\n";
	}
	$dirs .= "        ),\n";
}
krsort( $lengths );
$len_code = '';
foreach ( $lengths as $letter => $items ) {
	$len_code .= "        '{$letter}' => \n        array (\n";
	foreach ( $items as $ns => $length ) {
		$len_code .= "            '" . str_replace( '\\', '\\\\', $ns ) . "' => {$length},\n";
	}
	$len_code .= "        ),\n";
}
$static = preg_replace_callback(
	'/public static \$prefixLengthsPsr4 = array \(\n.*?\n    \);/s',
	function () use ( $len_code ) {
		return "public static \$prefixLengthsPsr4 = array (\n" . $len_code . '    );';
	},
	$static,
	1
);
$static = preg_replace_callback(
	'/public static \$prefixDirsPsr4 = array \(\n.*?\n    \);/s',
	function () use ( $dirs ) {
		return "public static \$prefixDirsPsr4 = array (\n" . $dirs . '    );';
	},
	$static,
	1
);
file_put_contents( $static_file, $static );

// Nothing may still name a package by its own namespace (a missed rewrite would load nothing, or another plugin's copy).
$left = array();
foreach ( $packages as $package ) {
	foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $vendor_dir . '/' . $package, FilesystemIterator::SKIP_DOTS ) ) as $file ) {
		if ( 'php' === strtolower( $file->getExtension() ) && preg_match( '/(?<![\w\\\\])\\\\?(PhpOffice\\\\{1,2}PhpSpreadsheet|Composer\\\\{1,2}Pcre|Psr\\\\{1,2}SimpleCache|ZipStream|Matrix|Complex)\\\\{1,2}[A-Z]/', file_get_contents( $file->getPathname() ), $m ) ) {
			$left[] = substr( $file->getPathname(), strlen( $vendor_dir ) + 1 ) . ': ' . $m[0];
		}
	}
}
if ( $left ) {
	fwrite( STDERR, 'Not prefixed:' . PHP_EOL . implode( PHP_EOL, array_slice( $left, 0, 20 ) ) . PHP_EOL );
	exit( 1 );
}
echo 'Autoloader prefixed.' . PHP_EOL;
