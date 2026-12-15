<?php

/**
 * Tests Kohana_ORM against a real database. Each test case supplies its
 * connection and the schema of the ormtest_* tables.
 *
 * Taken from Konine (https://github.com/hospicedev/konine).
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/hospicedev/konine/blob/master/LICENSE.md
 */

abstract class ORMDatabaseTestCase extends Unittest_TestCase
{
	/**
	 * @var Database
	 */
	protected $db;

	/**
	 * Returns the configuration of the connection to test. Marks the test
	 * skipped when that database is not available.
	 *
	 * @return  array
	 */
	abstract protected function _config();

	/**
	 * Returns the statements creating the ormtest_* tables
	 *
	 * @return  array
	 */
	abstract protected function _schema();

	/**
	 * Drops the ormtest_* tables, which outlive the connection on a server
	 */
	protected function _drop_tables()
	{
		foreach (['ormtest_profiles', 'ormtest_posts_tags', 'ormtest_tags', 'ormtest_posts', 'ormtest_users'] as $table)
		{
			$this->db->query(NULL, 'DROP TABLE IF EXISTS '.$table);
		}
	}

	public function setUp(): void
	{
		parent::setUp();

		$this->db = Database::instance('unittest_orm', $this->_config());

		$this->_drop_tables();

		$statements = array_merge($this->_schema(), [
			"INSERT INTO ormtest_users (username, email) VALUES ('alice', 'alice@example.com'), ('bob', 'bob@example.com')",
			"INSERT INTO ormtest_posts (user_id, title) VALUES (1, 'First'), (1, 'Second'), (2, 'Third')",
			"INSERT INTO ormtest_tags (name) VALUES ('php'), ('sqlite'), ('orm')",
			'INSERT INTO ormtest_posts_tags (post_id, tag_id) VALUES (1, 1), (1, 2)',
			"INSERT INTO ormtest_profiles (user_id, bio, settings, score, created, updated) VALUES (1, 'Writes things', '{\"theme\":\"dark\"}', 4.5, 100, 100)",
		]);

		foreach ($statements as $sql)
		{
			$this->db->query(NULL, $sql);
		}
	}

	public function tearDown(): void
	{
		if ($this->db)
		{
			$this->_drop_tables();
			$this->db->disconnect();
			$this->db = NULL;
		}

		unset(Database::$instances['unittest_orm']);

		parent::tearDown();
	}

	/**
	 * @test
	 * @covers ORM::__construct
	 * @covers ORM::find
	 * @covers ORM::_load_values
	 * @covers ORM::loaded
	 * @covers ORM::pk
	 */
	public function test_loads_record_by_primary_key()
	{
		$user = ORM::factory('ORMTest_User', 2);

		$this->assertTrue($user->loaded());
		$this->assertEquals(2, $user->pk());
		$this->assertSame('bob', $user->username);
		$this->assertSame('bob@example.com', $user->email);
	}

	/**
	 * @test
	 * @covers ORM::__construct
	 * @covers ORM::find
	 * @covers ORM::clear
	 * @covers ORM::loaded
	 */
	public function test_missing_primary_key_is_not_loaded()
	{
		$user = ORM::factory('ORMTest_User', 99);

		$this->assertFalse($user->loaded());
		$this->assertNull($user->pk());
		$this->assertNull($user->username);
	}

	/**
	 * @test
	 * @covers ORM::where
	 * @covers ORM::find
	 * @covers ORM::_load_result
	 * @covers ORM::_load_values
	 */
	public function test_find_loads_first_matching_row()
	{
		$user = ORM::factory('ORMTest_User')
			->where('username', '=', 'bob')
			->find();

		$this->assertTrue($user->loaded());
		$this->assertEquals(2, $user->pk());
	}

	/**
	 * @test
	 * @covers ORM::where
	 * @covers ORM::order_by
	 * @covers ORM::find_all
	 * @covers ORM::_load_result
	 * @covers ORM::__construct
	 */
	public function test_find_all_returns_models_for_matching_rows()
	{
		$posts = ORM::factory('ORMTest_Post')
			->where('user_id', '=', 1)
			->order_by('id', 'DESC')
			->find_all();

		$this->assertCount(2, $posts);
		$this->assertContainsOnlyInstancesOf('Model_ORMTest_Post', $posts);
		$this->assertSame(['Second', 'First'], $posts->as_array(NULL, 'title'));
		$this->assertTrue($posts[0]->loaded());
	}

	/**
	 * @test
	 * @covers ORM::set
	 * @covers ORM::save
	 * @covers ORM::create
	 * @covers ORM::check
	 * @covers ORM::saved
	 * @covers ORM::changed
	 */
	public function test_save_creates_record_and_sets_primary_key()
	{
		$user = ORM::factory('ORMTest_User');
		$user->username = 'carol';
		$user->save();

		$this->assertTrue($user->loaded());
		$this->assertTrue($user->saved());
		$this->assertEquals(3, $user->pk());
		$this->assertSame([], $user->changed());
		$this->assertSame('carol', ORM::factory('ORMTest_User', $user->pk())->username);
	}

	/**
	 * values() is the mass-assignment guard for request data, so keys outside
	 * $expected must be ignored.
	 *
	 * @test
	 * @covers ORM::values
	 * @covers ORM::set
	 * @covers ORM::changed
	 * @covers ORM::save
	 * @covers ORM::create
	 */
	public function test_values_ignores_keys_not_expected()
	{
		$user = ORM::factory('ORMTest_User')
			->values(['username' => 'carol', 'email' => 'carol@example.com', 'id' => 99], ['username']);

		$this->assertSame(['username' => 'username'], $user->changed());
		$this->assertNull($user->email);

		$user->save();

		$this->assertEquals(3, $user->pk());
		$this->assertFalse(ORM::factory('ORMTest_User', 99)->loaded());
	}

	/**
	 * Without $expected, values() must still drop the primary key, so that
	 * ->values($_POST) cannot choose the id of a new record.
	 *
	 * @test
	 * @covers ORM::values
	 * @covers ORM::set
	 * @covers ORM::changed
	 * @covers ORM::save
	 * @covers ORM::create
	 */
	public function test_values_without_expected_skips_primary_key_on_create()
	{
		$user = ORM::factory('ORMTest_User')
			->values(['id' => 99, 'username' => 'carol', 'email' => 'carol@example.com']);

		$this->assertSame(['username' => 'username', 'email' => 'email'], $user->changed());

		$user->save();

		$this->assertEquals(3, $user->pk());
		$this->assertFalse(ORM::factory('ORMTest_User', 99)->loaded());
	}

	/**
	 * Without $expected, values() must not let ->values($_POST) move an
	 * update onto another record.
	 *
	 * @test
	 * @covers ORM::values
	 * @covers ORM::set
	 * @covers ORM::save
	 * @covers ORM::update
	 */
	public function test_values_without_expected_skips_primary_key_on_update()
	{
		$user = ORM::factory('ORMTest_User', 1)
			->values(['id' => 2, 'email' => 'new@example.com'])
			->save();

		$this->assertEquals(1, $user->pk());
		$this->assertSame('new@example.com', ORM::factory('ORMTest_User', 1)->email);
		$this->assertSame('bob@example.com', ORM::factory('ORMTest_User', 2)->email);
	}

	/**
	 * The email is changed behind the model's back, so it only survives if
	 * update() writes nothing but the changed column.
	 *
	 * @test
	 * @covers ORM::set
	 * @covers ORM::changed
	 * @covers ORM::save
	 * @covers ORM::update
	 */
	public function test_update_writes_only_changed_columns()
	{
		$user = ORM::factory('ORMTest_User', 1);

		$user->email = 'alice@example.com';
		$user->username = 'alicia';

		$this->assertSame(['username' => 'username'], $user->changed());

		DB::update('ormtest_users')
			->set(['email' => 'changed@example.com'])
			->where('id', '=', 1)
			->execute($this->db);

		$user->save();

		$this->assertSame([], $user->changed());

		$row = DB::select('username', 'email')
			->from('ormtest_users')
			->where('id', '=', 1)
			->execute($this->db)
			->current();

		$this->assertSame(['username' => 'alicia', 'email' => 'changed@example.com'], $row);
	}

	/**
	 * @test
	 * @covers ORM::delete
	 * @covers ORM::clear
	 * @covers ORM::count_all
	 */
	public function test_delete_removes_record_and_clears_model()
	{
		$user = ORM::factory('ORMTest_User', 1);
		$user->delete();

		$this->assertFalse($user->loaded());
		$this->assertNull($user->pk());
		$this->assertFalse(ORM::factory('ORMTest_User', 1)->loaded());
		$this->assertSame(1, ORM::factory('ORMTest_User')->count_all());
	}

	/**
	 * @test
	 * @covers ORM::get
	 * @covers ORM::_related
	 */
	public function test_belongs_to_loads_parent()
	{
		$post = ORM::factory('ORMTest_Post', 3);

		$this->assertInstanceOf('Model_ORMTest_User', $post->author);
		$this->assertTrue($post->author->loaded());
		$this->assertSame('bob', $post->author->username);
	}

	/**
	 * @test
	 * @covers ORM::get
	 * @covers ORM::find_all
	 * @covers ORM::count_all
	 */
	public function test_has_many_finds_children()
	{
		$user = ORM::factory('ORMTest_User', 1);

		$titles = $user->posts->order_by('id')->find_all()->as_array(NULL, 'title');

		$this->assertSame(['First', 'Second'], $titles);
		$this->assertSame(1, ORM::factory('ORMTest_User', 2)->posts->count_all());
	}

	/**
	 * @test
	 * @covers ORM::get
	 * @covers ORM::join
	 * @covers ORM::on
	 * @covers ORM::find_all
	 */
	public function test_has_many_through_finds_related()
	{
		$post = ORM::factory('ORMTest_Post', 1);

		$names = $post->tags->order_by('id')->find_all()->as_array(NULL, 'name');

		$this->assertSame(['php', 'sqlite'], $names);
	}

	/**
	 * @test
	 * @covers ORM::add
	 * @covers ORM::remove
	 * @covers ORM::has
	 * @covers ORM::count_relations
	 */
	public function test_add_and_remove_has_many_through()
	{
		$post = ORM::factory('ORMTest_Post', 2);
		$tag = ORM::factory('ORMTest_Tag', 3);

		$this->assertFalse($post->has('tags'));

		$post->add('tags', $tag);
		$post->add('tags', [1, 2]);

		$this->assertTrue($post->has('tags', $tag));
		$this->assertTrue($post->has('tags', [1, 2, 3]));

		$post->remove('tags', 2);

		$this->assertFalse($post->has('tags', 2));
		$this->assertFalse($post->has('tags', [1, 2, 3]));
		$this->assertTrue($post->has('tags', [1, 3]));

		$post->remove('tags');

		$this->assertFalse($post->has('tags'));
	}

	/**
	 * @test
	 * @covers ORM::save
	 * @covers ORM::create
	 * @covers ORM::check
	 * @covers ORM::_validation
	 * @covers ORM_Validation_Exception::errors
	 */
	public function test_failed_rules_throw_validation_exception()
	{
		$user = ORM::factory('ORMTest_User');
		$user->email = 'nobody@example.com';

		try
		{
			$user->save();

			$this->fail('Expected ORM_Validation_Exception');
		}
		catch (ORM_Validation_Exception $e)
		{
			$errors = $e->errors();

			$this->assertSame(['username'], array_keys($errors));
			$this->assertSame('not_empty', $errors['username'][0]);
		}

		$this->assertFalse($user->loaded());
		$this->assertSame(2, ORM::factory('ORMTest_User')->count_all());
	}

	/**
	 * ORM reloads the record on wakeup by default, so a row changed while the
	 * model was serialized (e.g. stored in a session) must come back with the
	 * current database values rather than the serialized ones.
	 *
	 * @test
	 * @covers ORM::__unserialize
	 * @covers ORM::unserialize
	 * @covers ORM::reload
	 */
	public function test_unserialize_reloads_current_row()
	{
		$serialized = serialize(ORM::factory('ORMTest_User', 2));

		DB::update('ormtest_users')
			->set(['email' => 'changed@example.com'])
			->where('id', '=', 2)
			->execute($this->db);

		$user = unserialize($serialized);

		$this->assertInstanceOf('Model_ORMTest_User', $user);
		$this->assertTrue($user->loaded());
		$this->assertEquals(2, $user->pk());
		$this->assertSame('bob', $user->username);
		$this->assertSame('changed@example.com', $user->email);
	}

	/**
	 * PHP 7.4 and 8.0 write the Serializable format. PHP 8.1 deprecates it,
	 * so models use __serialize() there.
	 *
	 * @test
	 * @covers ORM::serialize
	 */
	public function test_serialize_uses_serializable_format_before_php_81()
	{
		$serialized = serialize(ORM::factory('ORMTest_User', 2));

		$this->assertSame(PHP_VERSION_ID < 80100 ? 'C' : 'O', $serialized[0]);
	}

	/**
	 * Provides models serialized in both formats, as every PHP version must
	 * read both: Serializable from 7.4 and 8.0, __serialize() from 8.1 on
	 *
	 * @return array
	 */
	public function provider_unserialize_reads_both_formats()
	{
		return [
			['serializable'],
			['__serialize'],
		];
	}

	/**
	 * @test
	 * @dataProvider provider_unserialize_reads_both_formats
	 * @covers ORM::unserialize
	 * @covers ORM::__unserialize
	 */
	public function test_unserialize_reads_both_formats($format)
	{
		$class = 'Model_ORMTest_User';
		$data = ORM::factory('ORMTest_User', 2)->serialize();

		$serialized = ($format === 'serializable')
			? sprintf('C:%d:"%s":%d:{%s}', strlen($class), $class, strlen($data), $data)
			: sprintf('O:%d:"%s":1:{i:0;%s}', strlen($class), $class, serialize($data));

		$user = unserialize($serialized);

		$this->assertInstanceOf($class, $user);
		$this->assertTrue($user->loaded());
		$this->assertSame('bob', $user->username);
	}

	/**
	 * A model that overrides serialize() is serialized by it also on PHP
	 * versions that use __serialize()
	 *
	 * @test
	 */
	public function test_serialize_uses_overridden_serialize_method()
	{
		Model_ORMTest_Serialized_User::$serialize_calls = 0;

		serialize(ORM::factory('ORMTest_Serialized_User', 2));

		$this->assertSame(1, Model_ORMTest_Serialized_User::$serialize_calls);
	}

	/**
	 * @test
	 */
	public function test_construct_with_column_values()
	{
		$user = ORM::factory('ORMTest_User', ['username' => 'bob']);

		$this->assertTrue($user->loaded());
		$this->assertEquals(2, $user->pk());
		$this->assertSame('2', (string) $user);
	}

	/**
	 * Names, keys and relations derived from the model
	 *
	 * @test
	 */
	public function test_defaults_derived_from_the_model()
	{
		$post = ORM::factory('ORMTest_Post');

		$this->assertSame('ormtest_post', $post->object_name());
		$this->assertSame('ormtest_posts', $post->object_plural());
		$this->assertSame('ormtest_posts', $post->table_name());
		$this->assertSame('ormtest_post', $post->errors_filename());
		$this->assertSame('id', $post->primary_key());
		$this->assertSame(['id', 'user_id', 'title'], array_keys($post->table_columns()));
		$this->assertEquals(['model' => 'ORMTest_User', 'foreign_key' => 'user_id'], $post->belongs_to()['author']);
		$this->assertSame('ormtest_posts_tags', $post->has_many()['tags']['through']);
		$this->assertSame([], $post->has_one());
		$this->assertSame([], $post->load_with());
		$this->assertNull($post->created_column());
		$this->assertNull($post->updated_column());
		$this->assertFalse($post->loaded());
		$this->assertFalse($post->saved());
		$this->assertSame(['id' => NULL, 'user_id' => NULL, 'title' => NULL], $post->object());
		$this->assertSame([], $post->original_values());
		$this->assertInstanceOf('Validation', $post->validation());

		$user = ORM::factory('ORMTest_User');

		$this->assertEquals(['model' => 'Ormtest_Profile', 'foreign_key' => 'user_id'], $user->has_one()['ormtest_profile']);
		$this->assertSame('user_id', ORM::factory('ORMTest_Profile')->belongs_to()['user']['foreign_key']);
		$this->assertSame('Ormtest_Post', ORM::factory('ORMTest_Tag')->has_many()['ormtest_posts']['model']);
	}

	/**
	 * @test
	 */
	public function test_isset_unset_and_changed()
	{
		$post = ORM::factory('ORMTest_Post', 1);

		$this->assertTrue(isset($post->title));
		$this->assertTrue(isset($post->author));
		$this->assertTrue(isset($post->tags));
		$this->assertFalse(isset($post->missing));

		$post->title = 'Changed';

		$this->assertSame(['title' => 'title'], $post->changed());
		$this->assertSame('title', $post->changed('title'));
		$this->assertNull($post->changed('user_id'));

		unset($post->title);

		$this->assertFalse(isset($post->title));
		$this->assertSame([], $post->changed());
	}

	/**
	 * @test
	 */
	public function test_unknown_properties_throw()
	{
		$post = ORM::factory('ORMTest_Post', 1);

		foreach ([
			function () use ($post) { return $post->missing; },
			function () use ($post) { $post->missing = 'x'; },
			function () use ($post) { $post->tags = [1]; },
		] as $access)
		{
			try
			{
				$access();
				$this->fail('Expected a Kohana_Exception');
			}
			catch (Kohana_Exception $e)
			{
				$this->assertStringContainsString('ORMTest_Post', $e->getMessage());
			}
		}
	}

	/**
	 * @test
	 */
	public function test_has_one_and_belongs_to()
	{
		$user = ORM::factory('ORMTest_User', 1);
		$profile = $user->ormtest_profile;

		$this->assertTrue($profile->loaded());
		$this->assertSame('Writes things', $profile->bio);
		$this->assertSame('alice', $profile->user->username);

		// A related model can be set, or cleared with anything else
		$post = ORM::factory('ORMTest_Post', 3);
		$post->author = $user;

		$this->assertEquals(1, $post->user_id);
		$this->assertSame('user_id', $post->changed('author'));

		$post->author = 'nobody';

		$this->assertNull($post->user_id);
	}

	/**
	 * Setting a has_many relation marked "update" adds and removes links
	 *
	 * @test
	 */
	public function test_has_many_update_links_ids()
	{
		$post = ORM::factory('ORMTest_Tagged_Post', 1);

		$post->tags = [2, 3];

		$this->assertFalse($post->has('tags', 1));
		$this->assertTrue($post->has('tags', [2, 3]));
		$this->assertTrue($post->has_any('tags', [1, 3]));
		$this->assertTrue($post->has('tags'));
		$this->assertSame(2, $post->count_relations('tags'));
		$this->assertSame(0, ORM::factory('ORMTest_Post')->count_relations('tags', [1]));

		$tag = ORM::factory('ORMTest_Tag', 3);

		$this->assertTrue($post->has('tags', new ArrayObject([2, 3])));
		$this->assertSame(['First'], $tag->ormtest_posts->find_all()->as_array(NULL, 'title'));
	}

	/**
	 * Serialized columns, timestamps, filters and private columns
	 *
	 * @test
	 */
	public function test_profile_columns()
	{
		$before = time();

		$profile = ORM::factory('ORMTest_Profile');
		$profile->user_id = 2;
		$profile->bio = '  quiet ';
		$profile->settings = ['theme' => 'light', 'size' => 2];
		$profile->score = '7.25';
		$profile->save();

		$this->assertGreaterThanOrEqual($before, $profile->created);
		$this->assertNull($profile->updated);

		$profile = ORM::factory('ORMTest_Profile', $profile->pk());

		$this->assertSame('QUIET!', $profile->bio);
		$this->assertSame(['theme' => 'light', 'size' => 2], $profile->settings);
		$this->assertArrayNotHasKey('settings', $profile->as_array());
		$this->assertArrayHasKey('settings', $profile->as_array(TRUE));

		$object = $profile->as_object();

		$this->assertSame(7.25, $object->score);
		$this->assertSame(2, $object->user_id);
		$this->assertSame('QUIET!', $object->bio);
		$this->assertObjectNotHasProperty('settings', $object);
		$this->assertSame(['theme' => 'light', 'size' => 2], $profile->as_object(TRUE)->settings);
		$this->assertSame('int', $profile->table_column_type('user_id'));
		$this->assertFalse($profile->table_column_type('missing'));

		$profile->bio = 'loud';
		$profile->save();

		$this->assertGreaterThanOrEqual($before, $profile->updated);
		$this->assertSame('LOUD!', ORM::factory('ORMTest_Profile', $profile->pk())->bio);
	}

	/**
	 * Related models loaded through as_array() and as_object()
	 *
	 * @test
	 */
	public function test_related_models_in_arrays_and_objects()
	{
		$post = ORM::factory('ORMTest_Post', 1);
		$post->author;

		$this->assertSame('alice', $post->as_array()['author']['username']);
		$this->assertSame('alice', $post->as_object()->author->username);
		$this->assertNull(ORM::factory('ORMTest_Post')->as_object()->title);
	}

	/**
	 * Labels name the field in validation errors, and errors of extra
	 * validation are kept apart
	 *
	 * @test
	 */
	public function test_validation_errors()
	{
		$profile = ORM::factory('ORMTest_Profile', 1);
		$profile->bio = str_repeat('x', 30);

		$extra = Validation::factory(['terms' => ''])->rule('terms', 'not_empty');

		try
		{
			$profile->check($extra);
			$this->fail('Expected an ORM_Validation_Exception');
		}
		catch (ORM_Validation_Exception $e)
		{
			$errors = $e->errors('');

			$this->assertSame('Biography must not exceed 20 characters long', $errors['bio']);
			$this->assertArrayHasKey('terms', $errors['_external']);
			$this->assertSame('ormtest_profile', $e->alias());
		}

		// Extra validation alone also fails
		$profile = ORM::factory('ORMTest_Profile', 1);

		$this->expectException(ORM_Validation_Exception::class);

		$profile->update($extra);
	}

	/**
	 * Models refuse operations their state does not allow
	 *
	 * @test
	 */
	public function test_state_errors()
	{
		$loaded = ORM::factory('ORMTest_Post', 1);
		$empty = ORM::factory('ORMTest_Post');

		foreach ([
			function () use ($loaded) { $loaded->find(); },
			function () use ($loaded) { $loaded->find_all(); },
			function () use ($loaded) { $loaded->create(); },
			function () use ($empty) { $empty->update(); },
			function () use ($empty) { $empty->delete(); },
		] as $call)
		{
			try
			{
				$call();
				$this->fail('Expected a Kohana_Exception');
			}
			catch (Kohana_Exception $e)
			{
				$this->assertMatchesRegularExpression('/cannot be called on loaded objects|because it is (already|not) loaded/', $e->getMessage());
			}
		}
	}

	/**
	 * @test
	 */
	public function test_update_without_changes_does_nothing()
	{
		$post = ORM::factory('ORMTest_Post', 1);

		$this->assertSame($post, $post->update());
		$this->assertSame('First', $post->title);
	}

	/**
	 * @test
	 */
	public function test_reload_and_clear()
	{
		$post = ORM::factory('ORMTest_Post', 1);
		$post->title = 'Unsaved';

		$this->assertSame('First', $post->reload()->title);
		$this->assertFalse(ORM::factory('ORMTest_Post')->reload()->loaded());
		$this->assertNull($post->clear()->title);
		$this->assertFalse($post->loaded());
	}

	/**
	 * with() joins related models into one query, also nested ones
	 *
	 * @test
	 */
	public function test_with_loads_related_models_in_one_query()
	{
		$posts = ORM::factory('ORMTest_Post')
			->with('author')
			->with('author')
			->with('author:ormtest_profile')
			->with('missing')
			->order_by('ormtest_post.id')
			->find_all();

		$this->assertSame(['alice', 'alice', 'bob'], array_map(function ($post) { return $post->author->username; }, $posts->as_array()));
		$this->assertSame('Writes things', $posts[0]->author->ormtest_profile->bio);
		$this->assertFalse($posts[2]->author->ormtest_profile->loaded());

		// Models can load a relation with every query
		$post = ORM::factory('ORMTest_Eager_Post', 3);

		$this->assertSame('bob', $post->as_array()['author']['username']);
		$this->assertSame(1, ORM::factory('ORMTest_Eager_Post')->where('ormtest_eager_post.id', '=', 3)->count_all());
	}

	/**
	 * @test
	 */
	public function test_default_sorting()
	{
		$titles = ORM::factory('ORMTest_Sorted_Post')->find_all()->as_array(NULL, 'title');

		$this->assertSame(['Third', 'Second', 'First'], $titles);
	}

	/**
	 * The query builder methods of ORM pass on to the query
	 *
	 * @test
	 */
	public function test_query_builder_methods()
	{
		$titles = function (ORM $model)
		{
			return $model->find_all()->as_array(NULL, 'title');
		};

		$this->assertSame(['First', 'Third'], $titles(ORM::factory('ORMTest_Post')
			->where_open()
				->where('title', '=', 'First')
				->or_where_open()
					->where('title', '=', 'Third')
				->or_where_close()
			->where_close()
			->and_where_open()
				->and_where('id', '>', 0)
			->and_where_close()
			->order_by('title')));

		$this->configureFileCache();

		// A unique condition, so no cache entry of an earlier run answers it
		$this->assertSame(['Second'], $titles(ORM::factory('ORMTest_Post')
			->where('title', '=', ':title')
			->param(':title', 'Second')
			->where('title', '!=', uniqid())
			->cached(60)));

		$this->assertSame(['Second', 'Third'], $titles(ORM::factory('ORMTest_Post')
			->order_by('id')
			->limit(2)
			->offset(1)));

		$users = ORM::factory('ORMTest_User')
			->distinct(TRUE)
			->select('ormtest_user.username')
			->join(['ormtest_posts', 'post'])
			->on('post.user_id', '=', 'ormtest_user.id')
			->group_by('ormtest_user.id', 'ormtest_user.username', 'ormtest_user.email')
			->having(DB::expr('COUNT(post.id)'), '>', 1)
			->and_having_open()
				->and_having(DB::expr('COUNT(post.id)'), '<', 5)
				->or_having(DB::expr('COUNT(post.id)'), '=', 0)
			->and_having_close()
			->or_having_open()
				->having(DB::expr('1'), '=', 0)
			->or_having_close()
			->having_open()
				->having(DB::expr('1'), '=', 1)
			->having_close()
			->find_all()
			->as_array(NULL, 'username');

		$this->assertSame(['alice'], $users);

		$this->assertSame(['alice'], ORM::factory('ORMTest_User')
			->from(['ormtest_users', 'ormtest_user'])
			->join('ormtest_posts')
			->using('id')
			->where('ormtest_posts.title', '=', 'First')
			->find_all()
			->as_array(NULL, 'username'));

		$this->assertStringContainsString('ormtest_users', ORM::factory('ORMTest_User', 1)->last_query());
	}

	/**
	 * count_all() keeps the selects of the query for the next one
	 *
	 * @test
	 */
	public function test_count_all_keeps_selects()
	{
		$posts = ORM::factory('ORMTest_Post')->select('title')->where('user_id', '=', 1);

		$this->assertSame(2, $posts->count_all());
		$this->assertSame(3, ORM::factory('ORMTest_Post')->count_all());
	}

	/**
	 * @test
	 */
	public function test_unique()
	{
		$this->assertFalse(ORM::factory('ORMTest_User')->unique('username', 'bob'));
		$this->assertTrue(ORM::factory('ORMTest_User')->unique('username', 'carol'));
		$this->assertTrue(ORM::factory('ORMTest_User', 2)->unique('username', 'bob'));
		$this->assertFalse(ORM::factory('ORMTest_User', 1)->unique('username', 'bob'));
	}

	/**
	 * reset(FALSE) keeps the conditions for the next query
	 *
	 * @test
	 */
	public function test_reset_keeps_conditions_once()
	{
		$posts = ORM::factory('ORMTest_Post')->where('user_id', '=', 1)->reset(FALSE);

		$this->assertSame(2, $posts->count_all());
		$this->assertCount(2, $posts->find_all());
		$this->assertCount(3, $posts->find_all());
	}

	/**
	 * @test
	 */
	public function test_values_of_related_models()
	{
		$post = ORM::factory('ORMTest_Post', 1)->values([
			'title'  => 'Changed',
			'author' => ['username' => 'alicia', 'email' => 'alicia@example.com'],
		], ['title', 'author' => ['username']]);

		$this->assertSame('Changed', $post->title);
		$this->assertSame('alicia', $post->author->username);
		$this->assertSame('alice@example.com', $post->author->email);

		$post->values(['title' => 'Again'], ['title', 'author' => ['username']]);

		$this->assertSame('Again', $post->title);
		$this->assertSame('alicia', $post->author->username);
	}

	/**
	 * @test
	 */
	public function test_or_where()
	{
		$posts = ORM::factory('ORMTest_Post')
			->where('title', '=', 'First')
			->or_where('title', '=', 'Third')
			->order_by('id')
			->find_all();

		$this->assertSame(['First', 'Third'], $posts->as_array(NULL, 'title'));
	}

	/**
	 * @test
	 */
	public function test_with_joins_the_parent_of_a_path_first()
	{
		$post = ORM::factory('ORMTest_Post')
			->with('author:ormtest_profile')
			->where('ormtest_post.id', '=', 1)
			->find();

		$this->assertSame('alice', $post->author->username);
		$this->assertSame('Writes things', $post->author->ormtest_profile->bio);
	}

	/**
	 * @test
	 */
	public function test_find_all_loads_related_models_with_them()
	{
		$posts = ORM::factory('ORMTest_Eager_Post')->order_by('ormtest_eager_post.id')->find_all();

		$this->assertSame(['alice', 'alice', 'bob'], array_map(function ($post) {
			return $post->author->username;
		}, $posts->as_array()));
	}

	/**
	 * @test
	 */
	public function test_create_with_a_primary_key()
	{
		$user = ORM::factory('ORMTest_User');
		$user->id = 10;
		$user->username = 'carol';
		$user->save();

		$this->assertEquals(10, $user->pk());
		$this->assertSame('carol', ORM::factory('ORMTest_User', 10)->username);
	}

	/**
	 * @test
	 */
	public function test_update_changes_the_primary_key()
	{
		$user = ORM::factory('ORMTest_User', 2);
		$user->id = 20;
		$user->save();

		$this->assertEquals(20, $user->pk());
		$this->assertFalse(ORM::factory('ORMTest_User', 2)->loaded());
		$this->assertSame('bob', ORM::factory('ORMTest_User', 20)->username);
	}

	/**
	 * @test
	 */
	public function test_build_update_and_delete_queries()
	{
		ORM::factory('ORMTest_Built_Post')
			->where('id', '=', 1)
			->builder(Database::UPDATE)
			->set(['title' => 'Changed'])
			->execute($this->db);

		ORM::factory('ORMTest_Built_Post')
			->where('user_id', '=', 2)
			->builder(Database::DELETE)
			->execute($this->db);

		$this->assertSame(['Changed', 'Second'], ORM::factory('ORMTest_Post')->order_by('id')->find_all()->as_array(NULL, 'title'));
	}

	/**
	 * @test
	 */
	public function test_belongs_to_model_comes_from_the_alias()
	{
		$post = ORM::factory('ORMTest_Owned_Post', 3);

		$this->assertSame('Ormtest_User', $post->belongs_to()['ormtest_user']['model']);
		$this->assertSame('bob', $post->ormtest_user->username);
	}
}

/**
 * Base for models stored in the unittest_orm SQLite database. Database_PDO
 * does not implement list_columns(), so the models declare their columns.
 */
abstract class ORM_SQLite_Example extends ORM
{
	protected $_db_group = 'unittest_orm';

	/**
	 * ORM caches the connection per model in a static, so pick up the
	 * connection of the current test instead.
	 */
	protected function _initialize()
	{
		$this->_db = Database::instance($this->_db_group);

		parent::_initialize();
	}
}

class Model_ORMTest_User extends ORM_SQLite_Example
{
	protected $_table_columns = [
		'id'       => ['type' => 'int'],
		'username' => ['type' => 'string'],
		'email'    => ['type' => 'string'],
	];

	protected $_has_many = [
		'posts' => ['model' => 'ORMTest_Post', 'foreign_key' => 'user_id'],
	];

	// No model: it comes from the alias
	protected $_has_one = [
		'ormtest_profile' => ['foreign_key' => 'user_id'],
	];

	public function rules()
	{
		return [
			'username' => [
				['not_empty'],
			],
		];
	}
}

class Model_ORMTest_Serialized_User extends Model_ORMTest_User
{
	public static $serialize_calls = 0;

	protected $_table_name = 'ormtest_users';

	public function serialize()
	{
		static::$serialize_calls++;

		return parent::serialize();
	}
}

class Model_ORMTest_Post extends ORM_SQLite_Example
{
	protected $_table_columns = [
		'id'      => ['type' => 'int'],
		'user_id' => ['type' => 'int'],
		'title'   => ['type' => 'string'],
	];

	protected $_belongs_to = [
		'author' => ['model' => 'ORMTest_User', 'foreign_key' => 'user_id'],
	];

	protected $_has_many = [
		'tags' => [
			'model'       => 'ORMTest_Tag',
			'through'     => 'ormtest_posts_tags',
			'foreign_key' => 'post_id',
			'far_key'     => 'tag_id',
		],
	];
}

class Model_ORMTest_Tag extends ORM_SQLite_Example
{
	protected $_table_columns = [
		'id'   => ['type' => 'int'],
		'name' => ['type' => 'string'],
	];

	// No model: it comes from the singular of the alias
	protected $_has_many = [
		'ormtest_posts' => [
			'through'     => 'ormtest_posts_tags',
			'foreign_key' => 'tag_id',
			'far_key'     => 'post_id',
		],
	];
}

/**
 * A profile per user, with serialized settings, timestamps, filters,
 * labels and a private column
 */
class Model_ORMTest_Profile extends ORM_SQLite_Example
{
	protected $_table_columns = [
		'id'       => ['type' => 'int'],
		'user_id'  => ['type' => 'int'],
		'bio'      => ['type' => 'string'],
		'settings' => ['type' => 'string'],
		'score'    => ['type' => 'float'],
		'created'  => ['type' => 'int'],
		'updated'  => ['type' => 'int'],
	];

	protected $_belongs_to = [
		'user' => ['model' => 'ORMTest_User'],
	];

	protected $_serialize_columns = ['settings'];

	protected $_created_column = ['column' => 'created', 'format' => TRUE];

	protected $_updated_column = ['column' => 'updated', 'format' => TRUE];

	protected $_private_columns = ['settings'];

	public function rules()
	{
		return [
			'bio' => [
				['max_length', [':value', 20]],
			],
		];
	}

	public function filters()
	{
		return [
			TRUE => [
				['trim'],
			],
			'bio' => [
				['Model_ORMTest_Profile::shout', [':value', ':field']],
				[function ($value) { return $value.'!'; }],
			],
		];
	}

	public function labels()
	{
		return ['bio' => 'Biography'];
	}

	/**
	 * A filter given as Class::method
	 */
	public static function shout($value, $field)
	{
		return ($field === 'bio') ? strtoupper($value) : $value;
	}
}

/**
 * Posts sorted by title, newest letters first
 */
class Model_ORMTest_Sorted_Post extends Model_ORMTest_Post
{
	protected $_table_name = 'ormtest_posts';

	protected $_sorting = ['title' => 'DESC'];
}

/**
 * Posts that always load their author
 */
class Model_ORMTest_Eager_Post extends Model_ORMTest_Post
{
	protected $_table_name = 'ormtest_posts';

	protected $_load_with = ['author'];
}

/**
 * Posts whose tags can be set as a list of ids
 */
class Model_ORMTest_Tagged_Post extends Model_ORMTest_Post
{
	protected $_table_name = 'ormtest_posts';

	protected $_has_many = [
		'tags' => [
			'model'       => 'ORMTest_Tag',
			'through'     => 'ormtest_posts_tags',
			'foreign_key' => 'post_id',
			'far_key'     => 'tag_id',
			'update'      => TRUE,
		],
	];
}

/**
 * Posts whose author model comes from the alias
 */
class Model_ORMTest_Owned_Post extends Model_ORMTest_Post
{
	protected $_table_name = 'ormtest_posts';

	protected $_belongs_to = [
		'ormtest_user' => ['foreign_key' => 'user_id'],
	];
}

/**
 * Posts that hand out the query builder of their pending conditions
 */
class Model_ORMTest_Built_Post extends Model_ORMTest_Post
{
	protected $_table_name = 'ormtest_posts';

	/**
	 * @param   integer  $type  Database::UPDATE or Database::DELETE
	 * @return  Database_Query_Builder
	 */
	public function builder($type)
	{
		return $this->_build($type)->_db_builder;
	}
}
