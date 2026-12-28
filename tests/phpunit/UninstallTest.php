<?php

/**
 * Tests for the plugin's uninstall.php sweep.
 *
 * uninstall.php runs at file scope, so we exercise it in a separate PHP
 * process — that way the @runInSeparateProcess flag isolates the
 * WP_UNINSTALL_PLUGIN constant definition (and any side effects) from
 * the rest of the suite. The process inherits this PHPUnit bootstrap,
 * so WordPress + the test DB are available.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
class UninstallTest extends WP_UnitTestCase {


	public function test_uninstall_removes_options_and_notice_transients(): void {
		// Seed state that uninstall.php must remove.
		update_option( 'smoxy_settings', array( 'secret_key' => 'will-be-deleted' ) );

		// Two user-scoped notice transients, mimicking what handle_purge*()
		// writes after a form submit.
		set_transient(
			'smoxy_purge_notice_42',
			array(
				'ok'      => true,
				'message' => 'done',
			),
			60
		);
		set_transient(
			'smoxy_purge_notice_7',
			array(
				'ok'      => false,
				'message' => 'oops',
			),
			60
		);

		$this->assertNotEmpty( get_option( 'smoxy_settings' ) );
		$this->assertNotFalse( get_transient( 'smoxy_purge_notice_42' ) );

		// uninstall.php guards on WP_UNINSTALL_PLUGIN before doing anything.
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}

		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_option( 'smoxy_settings', false ) );
		$this->assertFalse( get_transient( 'smoxy_purge_notice_42' ) );
		$this->assertFalse( get_transient( 'smoxy_purge_notice_7' ) );

		// Belt-and-braces: assert no orphan rows are left in wp_options for
		// either the transient value or its timeout sibling.
		global $wpdb;
		$leftover = (int) $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '\\_transient\\_smoxy\\_purge\\_notice\\_%' OR option_name LIKE '\\_transient\\_timeout\\_smoxy\\_purge\\_notice\\_%'"
		);
		$this->assertSame( 0, $leftover, 'No smoxy_purge_notice transient rows should remain after uninstall' );
	}

	public function test_uninstall_removes_update_checker_state(): void {
		update_site_option( 'external_updates-smoxy', (object) array( 'checkedVersion' => '1.0.0' ) );
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'puc_cron_check_updates-smoxy' );

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}

		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_site_option( 'external_updates-smoxy', false ) );
		$this->assertFalse( wp_next_scheduled( 'puc_cron_check_updates-smoxy' ) );
	}

	/**
	 * uninstall.php hard-codes the names the bundled update checker derives
	 * from the plugin slug, so an update of the library must not change them
	 * unnoticed. Runs the plugin's own checker (HTTP is mocked).
	 */
	public function test_update_checker_uses_the_names_uninstall_removes(): void {
		delete_site_option( 'external_updates-smoxy' );
		$cron_hook = 'puc_cron_check_updates-smoxy';
		$this->assertNotFalse( has_action( $cron_hook ) );

		do_action( $cron_hook );

		$this->assertNotFalse( get_site_option( 'external_updates-smoxy', false ) );
	}

	/**
	 * WordPress runs uninstall.php once per network, so every site's tokens
	 * have to go, not just those of the site the deletion ran on.
	 *
	 * @group ms-required
	 */
	public function test_uninstall_cleans_every_site_of_a_network(): void {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Needs a multisite test run (WP_MULTISITE=1).' );
		}

		$blog_id = self::factory()->blog->create();
		update_option( 'smoxy_settings', array( 'api_token' => 'main' ) );
		switch_to_blog( $blog_id );
		update_option( 'smoxy_settings', array( 'api_token' => 'sub' ) );
		set_transient( 'smoxy_purge_notice_42', array( 'ok' => true ), 60 );
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'puc_cron_check_updates-smoxy' );
		restore_current_blog();
		$before = get_current_blog_id();

		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', true );
		}

		require dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertSame( $before, get_current_blog_id() );
		$this->assertFalse( get_option( 'smoxy_settings', false ) );
		switch_to_blog( $blog_id );
		$this->assertFalse( get_option( 'smoxy_settings', false ) );
		$this->assertFalse( get_transient( 'smoxy_purge_notice_42' ) );
		$this->assertFalse( wp_next_scheduled( 'puc_cron_check_updates-smoxy' ) );
		restore_current_blog();
	}
}
