<?php
/**
 * Tests ORM_Validation_Exception
 *
 * @package    Kohana/ORM
 * @group      kohana
 * @group      kohana.orm
 * @category   Test
 * @author     Koseven Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_ORM_Validation_ExceptionTest extends Unittest_TestCase
{
	/**
	 * Returns a validation in which an empty field failed not_empty
	 *
	 * @param   string  $field
	 * @return  Validation
	 */
	protected function _failed($field)
	{
		$validation = Validation::factory([$field => ''])->rule($field, 'not_empty');
		$validation->check();

		return $validation;
	}

	/**
	 * @test
	 */
	public function test_errors_of_added_objects()
	{
		$e = new ORM_Validation_Exception('user', $this->_failed('username'));
		$e->add_object('profile', $this->_failed('bio'))
			->add_object('posts', $this->_failed('title'), TRUE)
			->add_object('posts', $this->_failed('body'), TRUE)
			->add_object('tags', $this->_failed('name'), 'first');

		$this->assertSame('user', $e->alias());
		$this->assertSame([
			'username' => ['not_empty', ['']],
			'profile'  => ['bio' => ['not_empty', ['']]],
			'posts'    => [
				['title' => ['not_empty', ['']]],
				['body' => ['not_empty', ['']]],
			],
			'tags'     => ['first' => ['name' => ['not_empty', ['']]]],
		], $e->errors());
	}

	/**
	 * @test
	 */
	public function test_errors_of_merged_exceptions()
	{
		$e = new ORM_Validation_Exception('user', $this->_failed('username'));
		$e->merge(new ORM_Validation_Exception('profile', $this->_failed('bio')))
			->merge(new ORM_Validation_Exception('post', $this->_failed('title')), TRUE)
			->merge(new ORM_Validation_Exception('tag', $this->_failed('name')), 'first');

		$this->assertSame([
			'username' => ['not_empty', ['']],
			'profile'  => ['bio' => ['not_empty', ['']]],
			'post'     => [['title' => ['not_empty', ['']]]],
			'tag'      => ['first' => ['name' => ['not_empty', ['']]]],
		], $e->errors());
	}
}
