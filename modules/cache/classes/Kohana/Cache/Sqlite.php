<?php
/**
 * Kohana Cache Sqlite Driver
 *
 * Requires SQLite3 and PDO
 *
 * A database that cannot be opened, read or written does not stop the
 * application: the failure is logged, reads return the default and writes
 * return FALSE.
 *
 * @package    Kohana/Cache
 * @category   Base
 * @author     Kohana Team
 * @copyright  (c) Kohana Team
 * @license    https://github.com/maksimovic/koseven/blob/master/LICENSE.md
 */
class Kohana_Cache_Sqlite extends Cache implements Cache_Tagging, Cache_GarbageCollect {

	/**
	 * Database resource, NULL when the database could not be opened
	 *
	 * @var  PDO|NULL
	 */
	protected $_db;

	/**
	 * Sets up the PDO SQLite table and
	 * initialises the PDO connection
	 *
	 * @param  array  $config  configuration
	 * @throws  Cache_Exception
	 */
	protected function __construct(array $config)
	{
		parent::__construct($config);

		$database = Arr::get($this->_config, 'database', NULL);

		if ($database === NULL)
		{
			throw new Cache_Exception('Database path not available in Kohana Cache configuration');
		}

		try
		{
			// Load new Sqlite DB
			$db = new PDO('sqlite:'.$database, NULL, NULL, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

			// Test for existing DB
			$result = $db->query("SELECT * FROM sqlite_master WHERE name = 'caches' AND type = 'table'")->fetchAll();

			// If there is no table, create a new one
			if (0 == count($result))
			{
				$database_schema = Arr::get($this->_config, 'schema', NULL);

				if ($database_schema === NULL)
				{
					throw new Cache_Exception('Database schema not found in Kohana Cache configuration');
				}

				// Create the caches table
				$db->query($database_schema);
			}

			$this->_db = $db;
		}
		catch (PDOException $e)
		{
			Kohana_Exception::log($e, Log::ERROR);
		}
	}

	/**
	 * Retrieve a value based on an id
	 *
	 * @param   string  $id       id
	 * @param   string  $default  default [Optional] Default value to return if id not found
	 * @return  mixed
	 */
	public function get($id, $default = NULL)
	{
		// Try and load the cache based on id
		$rows = $this->_query('SELECT id, expiration, cache FROM caches WHERE id = :id LIMIT 0, 1', [':id' => $this->_sanitize_id($id)]);

		if ( ! $rows)
		{
			return $default;
		}

		$result = $rows[0];

		// If the cache has expired
		if ($result->expiration != 0 and $result->expiration <= time())
		{
			// Delete it and return default value
			$this->delete($id);
			return $default;
		}
		// Otherwise return cached object
		else
		{
			// Disable notices and warnings (PHP 8.3+) for unserializing
			$ER = error_reporting(~(E_NOTICE | E_WARNING));

			// Return the valid cache data
			$data = unserialize($result->cache);

			// Turn notices back on
			error_reporting($ER);

			// Return the resulting data
			return $data;
		}
	}

	/**
	 * Set a value based on an id. Optionally add tags.
	 *
	 * @param   string   $id        id
	 * @param   mixed    $data      data
	 * @param   integer  $lifetime  lifetime [Optional]
	 * @return  boolean
	 */
	public function set($id, $data, $lifetime = NULL)
	{
		return (bool) $this->set_with_tags($id, $data, $lifetime);
	}

	/**
	 * Delete a cache entry based on id
	 *
	 * @param   string  $id  id
	 * @return  boolean
	 */
	public function delete($id)
	{
		return (bool) $this->_query('DELETE FROM caches WHERE id = :id', [':id' => $this->_sanitize_id($id)]);
	}

	/**
	 * Delete all cache entries
	 *
	 * @return  boolean
	 */
	public function delete_all()
	{
		return (bool) $this->_query('DELETE FROM caches');
	}

	/**
	 * Set a value based on an id. Optionally add tags.
	 *
	 * @param   string   $id        id
	 * @param   mixed    $data      data
	 * @param   integer  $lifetime  lifetime [Optional]
	 * @param   array    $tags      tags [Optional]
	 * @return  boolean
	 */
	public function set_with_tags($id, $data, $lifetime = NULL, ?array $tags = NULL)
	{
		// Serialize the data
		$data = serialize($data);

		// Normalise tags
		$tags = (NULL === $tags) ? NULL : ('<'.implode('>,<', $tags).'>');

		// Setup lifetime
		if ($lifetime === NULL)
		{
			$lifetime = (0 === Arr::get($this->_config, 'default_expire', NULL)) ? 0 : (Arr::get($this->_config, 'default_expire', Cache::DEFAULT_EXPIRE) + time());
		}
		else
		{
			$lifetime = (0 === $lifetime) ? 0 : ($lifetime + time());
		}

		$sql = $this->exists($id) ? 'UPDATE caches SET expiration = :expiration, cache = :cache, tags = :tags WHERE id = :id' : 'INSERT INTO caches (id, cache, expiration, tags) VALUES (:id, :cache, :expiration, :tags)';

		return (bool) $this->_query($sql, [':id' => $this->_sanitize_id($id), ':cache' => $data, ':expiration' => $lifetime, ':tags' => $tags]);
	}

	/**
	 * Delete cache entries based on a tag
	 *
	 * @param   string  $tag  tag
	 * @return  boolean
	 */
	public function delete_tag($tag)
	{
		return (bool) $this->_query('DELETE FROM caches WHERE tags LIKE :tag', [':tag' => "%<{$tag}>%"]);
	}

	/**
	 * Find cache entries based on a tag
	 *
	 * @param   string  $tag  tag
	 * @return  array
	 */
	public function find($tag)
	{
		$rows = $this->_query('SELECT id, cache FROM caches WHERE tags LIKE :tag', [':tag' => "%<{$tag}>%"]);

		$result = [];

		foreach ($rows ?: [] as $row)
		{
			// Disable notices and warnings (PHP 8.3+) for unserializing
			$ER = error_reporting(~(E_NOTICE | E_WARNING));

			$result[$row->id] = unserialize($row->cache);

			// Turn notices back on
			error_reporting($ER);
		}

		return $result;
	}

	/**
	 * Garbage collection method that cleans any expired
	 * cache entries from the cache.
	 *
	 * @return  void
	 */
	public function garbage_collect()
	{
		$this->_query('DELETE FROM caches WHERE expiration < :expiration', [':expiration' => time()]);
	}

	/**
	 * Tests whether an id exists or not
	 *
	 * @param   string  $id  id
	 * @return  boolean
	 */
	protected function exists($id)
	{
		return (bool) $this->_query('SELECT id FROM caches WHERE id = :id', [':id' => $this->_sanitize_id($id)]);
	}

	/**
	 * Runs a statement. A statement that selects returns its rows as
	 * objects, any other the number of rows it changed. A statement that
	 * fails is logged and returns FALSE.
	 *
	 * @param   string  $sql
	 * @param   array   $parameters
	 * @return  array|integer|FALSE
	 */
	protected function _query($sql, array $parameters = [])
	{
		if ($this->_db === NULL)
		{
			return FALSE;
		}

		try
		{
			$statement = $this->_db->prepare($sql);
			$statement->execute($parameters);

			return $statement->columnCount() ? $statement->fetchAll(PDO::FETCH_OBJ) : $statement->rowCount();
		}
		catch (PDOException $e)
		{
			Kohana_Exception::log($e, Log::ERROR);

			return FALSE;
		}
	}
}
