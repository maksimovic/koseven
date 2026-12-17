<?php
/**
 * Tests Kohana_ORM against an in-memory SQLite database
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ORMDatabase_SQLiteTest extends ORMDatabaseTestCase
{
	protected function _config()
	{
		if ( ! extension_loaded('pdo_sqlite'))
		{
			$this->markTestSkipped('The pdo_sqlite extension is not available');
		}

		// No charset: Database_PDO sends SET NAMES, which SQLite does not support
		return [
			'type'         => 'PDO',
			'connection'   => [
				'dsn'        => 'sqlite::memory:',
				'persistent' => FALSE,
			],
			'table_prefix' => '',
			'identifier'   => '"',
			'caching'      => FALSE,
		];
	}

	protected function _schema()
	{
		return [
			'CREATE TABLE ormtest_users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT NOT NULL, email TEXT)',
			'CREATE TABLE ormtest_posts (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, title TEXT)',
			'CREATE TABLE ormtest_tags (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT)',
			'CREATE TABLE ormtest_posts_tags (post_id INTEGER, tag_id INTEGER)',
			'CREATE TABLE ormtest_profiles (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER, bio TEXT, settings TEXT, score REAL, created INTEGER, updated INTEGER)',
		];
	}
}
