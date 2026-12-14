<?php
/**
 * Two-days-ago commit record tests for the Fold theme.
 *
 * These tests need no WordPress install: they verify that the commit
 * identified with `git log --since='2 days ago'` on 2026-12-14 is
 * recorded in two-days-ago-commit.txt in the theme root, together with
 * the identification window and the surrounding context (the parent
 * commit at the start of the window and HEAD at identification time),
 * so later work can refer to that commit by its full hash.
 *
 * Run with: vendor/bin/phpunit
 *
 * @package Fold
 */

/**
 * Tests for the recorded two-days-ago commit.
 */
final class TwoDaysAgoCommitTest extends \PHPUnit\Framework\TestCase {

	/**
	 * Returns the theme root directory.
	 *
	 * @return string Theme root path.
	 */
	private function theme_root(): string {
		return dirname( __DIR__ );
	}

	/**
	 * Returns the contents of the two-days-ago commit record.
	 *
	 * @return string Record contents.
	 */
	private function record_contents(): string {
		$record = $this->theme_root() . '/two-days-ago-commit.txt';
		$this->assertFileExists( $record );
		return (string) file_get_contents( $record ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Standalone test, WordPress is not loaded.
	}

	/**
	 * The record file must exist and record the full hash of the
	 * oldest commit in the two-day window.
	 *
	 * @return void
	 */
	public function test_record_records_two_days_ago_commit_hash(): void {
		$contents = $this->record_contents();
		$this->assertStringContainsString( 'd00e7082f438066b8a654876e3226e04b3e24afb', $contents );
		$this->assertMatchesRegularExpression( '/\b[0-9a-f]{40}\b/', $contents );
	}

	/**
	 * The record must document how the commit was identified and the
	 * context needed to use it later: the identification date, the
	 * command, the window start, the parent commit before the window
	 * and HEAD at identification time.
	 *
	 * @return void
	 */
	public function test_record_documents_identification_window_and_context(): void {
		$contents = $this->record_contents();
		$this->assertStringContainsString( "git log --since='2 days ago'", $contents );
		$this->assertStringContainsString( '2026-12-14T07:48:42Z', $contents );
		$this->assertStringContainsString( '2026-12-12T07:48:42Z', $contents );
		$this->assertStringContainsString( 'deba5454989142f966ca05b17f03bc16e41a2621', $contents );
		$this->assertStringContainsString( '5b018ede90a135fe629824fa7b2bd3e63000dfd5', $contents );
	}
}
