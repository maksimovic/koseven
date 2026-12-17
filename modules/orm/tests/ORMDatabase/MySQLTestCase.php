<?php
/**
 * Tests Kohana_ORM against the MySQL server named by the
 * KOSEVEN_TEST_MYSQL_* environment variables. Skipped when
 * KOSEVEN_TEST_MYSQL_HOST is not set.
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @group      kohana.database.mysql
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
abstract class ORMDatabase_MySQLTestCase extends ORMDatabaseTestCase
{
	/**
	 * @var  string  driver to test, PDO or MySQLi
	 */
	protected $_type;

	protected function _config()
	{
		$config = Unittest_Helpers::mysql_config($this->_type);

		if ($config === NULL)
		{
			$this->markTestSkipped('Set KOSEVEN_TEST_MYSQL_HOST to test against MySQL.');
		}

		return $config;
	}

	protected function _schema()
	{
		$options = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';

		return [
			"CREATE TABLE ormtest_users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(100) NOT NULL, email VARCHAR(100)) $options",
			"CREATE TABLE ormtest_posts (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, title VARCHAR(100)) $options",
			"CREATE TABLE ormtest_tags (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100)) $options",
			"CREATE TABLE ormtest_posts_tags (post_id INT, tag_id INT) $options",
			"CREATE TABLE ormtest_profiles (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT, bio VARCHAR(100), settings VARCHAR(255), score DOUBLE, created INT, updated INT) $options",
		];
	}
}
