<?php
/**
 * Tests for the DediData\Singleton base class and the
 * DediData\Theme_Autoloader.
 *
 * The Theme_Autoloader resolves class files relative to the file that
 * instantiates it, so the loading tests run probe scripts located in
 * the theme root (or a temporary theme-like tree) in a subprocess.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for Singleton and Theme_Autoloader.
 */
final class SingletonAutoloaderTest extends FoldTestCase {

	/**
	 * get_instance() must return the same instance per class and a
	 * distinct instance for each subclass.
	 *
	 * @return void
	 */
	public function test_get_instance_returns_same_instance_per_class(): void {
		$this->assertSame( \Fold\Fold::get_instance(), \Fold\Fold::get_instance() );
		$this->assertSame( \Fold\Theme_Service::get_instance(), \Fold\Theme_Service::get_instance() );
		$this->assertSame( \Fold\Customizer_Service::get_instance(), \Fold\Customizer_Service::get_instance() );
		$this->assertSame( \Fold\PWA::get_instance(), \Fold\PWA::get_instance() );
		$this->assertSame( \Fold\Sitemap::get_instance(), \Fold\Sitemap::get_instance() );
		$this->assertNotSame( \Fold\Fold::get_instance(), \Fold\Theme_Service::get_instance() );
		$this->assertNotSame( \Fold\Customizer_Service::get_instance(), \Fold\PWA::get_instance() );
		$this->assertInstanceOf( 'Fold\\Theme_Service', \Fold\Theme_Service::get_instance() );
		$this->assertInstanceOf( 'Fold\\Fold', \Fold\Theme_Service::get_instance() );
	}

	/**
	 * The Singleton constructor (in the abstract class) is private and
	 * get_instance(), get() and set() are final.
	 *
	 * @return void
	 */
	public function test_singleton_api_shape(): void {
		$constructor = new \ReflectionMethod( 'DediData\\Singleton', '__construct' );
		$this->assertTrue( $constructor->isPrivate() );
		foreach ( array( 'get_instance', 'get', 'set' ) as $method ) {
			$reflection = new \ReflectionMethod( 'DediData\\Singleton', $method );
			$this->assertTrue( $reflection->isPublic(), $method . ' is public' );
			$this->assertTrue( $reflection->isFinal(), $method . ' is final' );
		}
		$this->assertTrue( ( new \ReflectionMethod( 'DediData\\Singleton', 'get_instance' ) )->isStatic() );
	}

	/**
	 * get() returns declared property values and a WP_Error for
	 * properties that do not exist.
	 *
	 * @return void
	 */
	public function test_get_returns_property_or_wp_error(): void {
		$instance = \Fold\Fold::get_instance();
		$instance->set( 'primary_bg_mode', 'bg-light' );
		$this->assertSame( 'bg-light', $instance->get( 'primary_bg_mode' ) );

		$error = $instance->get( 'no_such_property' );
		$this->assertInstanceOf( 'WP_Error', $error );
		$this->assertStringContainsString( 'no_such_property', $error->get_error_message() );
		$this->assertStringContainsString( 'does not exist', $error->get_error_message() );
	}

	/**
	 * set() writes declared properties, visible through get() and the
	 * public property itself (including on the Theme_Service subclass).
	 *
	 * @return void
	 */
	public function test_set_updates_declared_properties(): void {
		$instance = new \Fold\Fold();
		$instance->set( 'secondary_bg_mode', 'bg-light' );
		$this->assertSame( 'bg-light', $instance->secondary_bg_mode );
		$this->assertSame( 'bg-light', $instance->get( 'secondary_bg_mode' ) );

		$service = new \Fold\Theme_Service();
		$service->set( 'primary_bg_mode', 'bg-dark' );
		$this->assertSame( 'bg-dark', $service->get( 'primary_bg_mode' ) );
	}

	/**
	 * The autoloader constructor stores the namespaces, derives the
	 * theme file from the caller's trace and registers itself.
	 *
	 * @return void
	 */
	public function test_autoloader_constructor_stores_namespaces_and_registers(): void {
		$loader = new \DediData\Theme_Autoloader( array( 'DediData', 'Fold' ) );
		try {
			$namespaces = new \ReflectionProperty( 'DediData\\Theme_Autoloader', 'name_spaces' );
			$namespaces->setAccessible( true );
			$this->assertSame( array( 'DediData', 'Fold' ), $namespaces->getValue( $loader ) );

			$theme_file = new \ReflectionProperty( 'DediData\\Theme_Autoloader', 'theme_file' );
			$theme_file->setAccessible( true );
			$this->assertSame( __FILE__, $theme_file->getValue( $loader ) );

			$registered = false;
			foreach ( spl_autoload_functions() as $callback ) {
				if ( is_array( $callback ) && isset( $callback[0] ) && $callback[0] === $loader && 'autoloader' === $callback[1] ) {
					$registered = true;
				}
			}
			$this->assertTrue( $registered, 'Theme_Autoloader registers its autoloader method' );
		} finally {
			spl_autoload_unregister( array( $loader, 'autoloader' ) );
		}
	}

	/**
	 * autoloader() ignores classes outside the registered namespaces
	 * and classes whose files do not exist, without errors.
	 *
	 * @return void
	 */
	public function test_autoloader_ignores_unknown_namespaces_and_missing_files(): void {
		$loader = $this->make_loader( array( 'DediData', 'Fold' ) );
		$loader->autoloader( 'Vendor\\Missing\\Thing' );
		$loader->autoloader( 'Fold\\No_Such_Class' );
		$loader->autoloader( 'Fold' );
		$this->assertFalse( class_exists( 'Fold\\No_Such_Class', false ) );
	}

	/**
	 * In the theme root, the autoloader loads PSR-4 class files for
	 * both registered namespaces (verified in a subprocess, because
	 * the Composer autoloader would otherwise mask the result and the
	 * trace-based theme path must be the theme root).
	 *
	 * @return void
	 */
	public function test_autoloader_loads_psr4_classes_from_theme_root(): void {
		$probe = $this->theme_root() . '/tests-autoload-probe.php';
		$code = <<<'PHP'
<?php
require __DIR__ . '/includes/DediData/Theme_Autoloader.php';
new \DediData\Theme_Autoloader( array( 'DediData', 'Fold' ) );
echo 'PWA:' . ( class_exists( 'Fold\PWA' ) ? 'yes' : 'no' ) . "\n";
echo 'SingletonParent:' . get_parent_class( 'Fold\PWA' ) . "\n";
echo 'Singleton:' . ( class_exists( 'DediData\Singleton', false ) ? 'yes' : 'no' ) . "\n";
PHP;
		$this->write_file( $probe, $code );
		try {
			list( $exit, $output ) = $this->run_php_file( $probe );
			$this->assertSame( 0, $exit, 'Probe script output: ' . $output );
			$this->assertStringContainsString( 'PWA:yes', $output );
			$this->assertStringContainsString( 'SingletonParent:DediData\Singleton', $output );
			$this->assertStringContainsString( 'Singleton:yes', $output );
		} finally {
			$this->delete_file( $probe );
		}
	}

	/**
	 * The autoloader falls back to the legacy class-*.php file name
	 * when no PSR-4 file exists (verified in a subprocess against a
	 * temporary theme-like tree).
	 *
	 * @return void
	 */
	public function test_autoloader_falls_back_to_legacy_class_file(): void {
		$loader_code = (string) file_get_contents( $this->theme_root() . '/includes/DediData/Theme_Autoloader.php' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
		$temp_root   = $this->theme_root() . '/tests-autoload-temp';
		$this->delete_tree( $temp_root );
		$probe = $temp_root . '/probe.php';
		$this->write_file( $temp_root . '/includes/DediData/Theme_Autoloader.php', $loader_code );
		$this->write_file(
			$temp_root . '/includes/Fold/Probe_Psr4.php',
			"<?php\nnamespace Fold;\nclass Probe_Psr4 {\n\tpublic static function marker() {\n\t\treturn 'psr4';\n\t}\n}\n"
		);
		$this->write_file(
			$temp_root . '/includes/Fold/class-probe-legacy.php',
			"<?php\nnamespace Fold;\nclass Probe_Legacy {\n\tpublic static function marker() {\n\t\treturn 'legacy';\n\t}\n}\n"
		);
		$this->write_file(
			$probe,
			"<?php\nrequire __DIR__ . '/includes/DediData/Theme_Autoloader.php';\nnew \\DediData\\Theme_Autoloader( array( 'Fold' ) );\necho \\Fold\\Probe_Psr4::marker() . \"\\n\";\necho \\Fold\\Probe_Legacy::marker() . \"\\n\";\n"
		);
		try {
			list( $exit, $output ) = $this->run_php_file( $probe );
			$this->assertSame( 0, $exit, 'Probe script output: ' . $output );
			$this->assertStringContainsString( 'psr4', $output );
			$this->assertStringContainsString( 'legacy', $output );
		} finally {
			$this->delete_tree( $temp_root );
		}
	}

	/**
	 * Builds a Theme_Autoloader without running its constructor and
	 * points it at the theme root.
	 *
	 * @param array<string> $namespaces Namespaces to register.
	 * @return \DediData\Theme_Autoloader Loader instance.
	 */
	private function make_loader( array $namespaces ): \DediData\Theme_Autoloader {
		$reflection = new \ReflectionClass( 'DediData\\Theme_Autoloader' );
		$loader     = $reflection->newInstanceWithoutConstructor();
		$namespaces_property = new \ReflectionProperty( 'DediData\\Theme_Autoloader', 'name_spaces' );
		$namespaces_property->setAccessible( true );
		$namespaces_property->setValue( $loader, $namespaces );
		$theme_file = new \ReflectionProperty( 'DediData\\Theme_Autoloader', 'theme_file' );
		$theme_file->setAccessible( true );
		$theme_file->setValue( $loader, $this->theme_root() . '/functions.php' );
		return $loader;
	}

	/**
	 * Writes a file, creating parent directories as needed.
	 *
	 * @param string $path    File path.
	 * @param string $content File contents.
	 * @return void
	 */
	private function write_file( string $path, string $content ): void {
		$directory = dirname( $path );
		if ( ! is_dir( $directory ) ) {
			mkdir( $directory, 0777, true );
		}
		file_put_contents( $path, $content ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- Standalone test probe script.
	}

	/**
	 * Deletes a file when it exists.
	 *
	 * @param string $path File path.
	 * @return void
	 */
	private function delete_file( string $path ): void {
		if ( file_exists( $path ) ) {
			unlink( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Standalone test probe cleanup.
		}
	}

	/**
	 * Deletes a directory tree when it exists.
	 *
	 * @param string $path Directory path.
	 * @return void
	 */
	private function delete_tree( string $path ): void {
		if ( ! is_dir( $path ) ) {
			return;
		}
		$iterator = new \RecursiveIteratorIterator(
			new \RecursiveDirectoryIterator( $path, \FilesystemIterator::SKIP_DOTS ),
			\RecursiveIteratorIterator::CHILD_FIRST
		);
		foreach ( $iterator as $file_info ) {
			if ( $file_info->isDir() ) {
				rmdir( $file_info->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Standalone test probe cleanup.
			} else {
				unlink( $file_info->getPathname() ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink -- Standalone test probe cleanup.
			}
		}
		rmdir( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- Standalone test probe cleanup.
	}
}
