# Mock objects

Sometimes when writing tests you need to test something that depends on an object being in a certain state.

Say for example you're testing a model - you want to make sure that the model is running the correct query, but you don't want it to run on a real database server.  You can create a mock database connection which responds in the way the model expects, but doesn't actually connect to a physical database.

PHPUnit has a built in mock object creator which can generate mocks for classes (inc. abstract ones) and interfaces on the fly.
It creates a class that extends the one you want to mock.  You can also tell PHPUnit to override certain methods to return set values / assert that they're called in a specific way.

The examples below use PHPUnit 9.6, which the unittest module runs on. The [PHPUnit Manual](https://docs.phpunit.de/en/9.6/test-doubles.html) covers test doubles in full.

## Creating an instance of a mock class

You create mocks from within testcases using `createMock()`:

	$mock = $this->createMock(ORM::class);

`$mock` now contains a mock of ORM and can be handled as though it were a vanilla instance of `ORM`.  Every method of the mock returns an empty value of its return type until you tell it otherwise, and the original constructor is not called.

To mock only some methods and keep the rest of the class working, use the mock builder:

	$mock = $this->getMockBuilder(ORM::class)
		->onlyMethods(['check'])
		->getMock();

`$mock` now contains a mock of ORM where only the check() method is mocked.

The mock builder has more options, for example:

`setConstructorArgs(array $args)`
: The arguments to pass to the original constructor

`disableOriginalConstructor()`
: Don't call the original constructor

`setMockClassName($name)`
: The name that will be given to the mock class

## Mocking methods

Assuming we've created a mock object like so:

	$mock = $this->getMockBuilder(ORM::class)
		->onlyMethods(['check'])
		->getMock();

We now need to tell PHPUnit how to mock the check method when it's called.

### How many times should it be called?

You start off by telling PHPUnit how many times the method should be called by calling expects() on the mock object:

	$mock->expects($matcher);

`expects()` takes one argument, an invocation matcher, which you create with these methods of the test case:

`$this->any()`
: The method can be called any number of times

`$this->never()`
: The method must never be called

`$this->once()`
: The method must be called exactly once

`$this->atLeastOnce()`
: The method must be called at least once

`$this->exactly($count)`
: The method must be called exactly `$count` times

`$this->atLeast($count)`
: The method must be called at least `$count` times

`$this->atMost($count)`
: The method must be called at most `$count` times

If you only want to set what a method returns, without checking how often it's called, leave out `expects()` and start with `method()`.

### What is the method we're mocking?

You tell PHPUnit which method these rules apply to by calling `method()` on the object returned from `expects()`:

	$mock->expects($this->once())
		->method('check');

### What parameters should our mock method expect?

Use `with()` to only allow specific parameters.  The order in which you define them is the order in which the method must receive them:

	$mock->expects($this->once())
		->method('check')
		->with($param1, $param2);

`withAnyParameters()` accepts any parameters, which is also what happens when you don't call `with()` at all.

A value passed to `with()` is compared with `equalTo()`.  To compare in other ways, pass a constraint instead:

	->with($this->isInstanceOf(Validation::class), $this->greaterThan(0));

Some of the constraints PHPUnit provides:

`$this->anything()`
: Accepts any value

`$this->equalTo($value)`
: The parameter equals `$value` (what a plain value passed to `with()` means)

`$this->identicalTo($value)`
: The parameter is identical (`===`) to `$value`

`$this->isInstanceOf($className)`
: The parameter is an instance of `$className`

`$this->isType($type)`
: The parameter is of type `$type`, one of the core PHP types such as `'string'` or `'array'`

`$this->greaterThan($value)` and `$this->lessThan($value)`
: The parameter is greater or less than `$value`

`$this->arrayHasKey($key)`
: The parameter is an array with the key `$key`

`$this->stringContains($string)`, `$this->stringStartsWith($prefix)` and `$this->stringEndsWith($suffix)`
: The parameter is a string that contains, starts with or ends with the given string

`$this->matchesRegularExpression($pattern)`
: The parameter matches the PCRE pattern `$pattern`

`$this->fileExists()`
: The parameter is the path of an existing file

`$this->callback($callback)`
: The callback receives the parameter and returns whether it is accepted

### What should the method return?

This is the final stage of mocking a method:

`willReturn($value)`
: Returns `$value`.  Pass more values to return them on consecutive calls

`willReturnArgument($index)`
: Returns the argument at `$index` that was passed to the method

`willReturnCallback($callback)`
: Returns what `$callback` returns when called with the method's arguments

`willReturnMap($map)`
: Returns the value from the row of `$map` whose first values match the arguments

`willThrowException($exception)`
: Throws `$exception`

Putting it all together:

	$mock->expects($this->once())
		->method('check')
		->with()
		->willReturn(TRUE);

And we're done!

If you now call `$mock->check()` the value TRUE will be returned.  If the test ends without the method having been called as expected, the test fails.
