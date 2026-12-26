# php-value-equality

The equality of PHP values by their type and data, `Equality::equal($a, $b)`; the key that agrees with it, `Key::of($value)`; and the assertion that tests with it, `EqualityAssertion::assertEqual($expected, $actual)`. A value says it is one by implementing [php-result-object](https://github.com/ianflanagan1/php-result-object)'s `Value`.

| Class | What it is | Where |
|---|---|---|
| `Core\Equality` | The shared equality function, `Equality::equal($a, $b)`. Derivation code, so code of every role may call it | `src/Core/` |
| `Core\Key` | The shared key function, `Key::of($value)`: a string two values have in common exactly when they are equal, or a `Failure` holding a `KeyError`. Derivation code | `src/Core/` |
| `Testing\EqualityAssertion` | The shared equality assertion, `EqualityAssertion::assertEqual($expected, $actual)`. Test code, for a project's tests | `src/Testing/` |

## Equality

Two values are equal when they have the same type and hold the same data. PHP has no operator that says so for two objects: `===` asks whether they are one instance, and `==` converts what their properties hold, so it finds `'1e3'` equal to `'1000'`. `Equality::equal()` is the one comparison of two objects, or of two arrays that hold objects:

```php
use IanFlanagan\PhpValueEquality\Core\Equality;

Equality::equal(Money::of(500, Currency::Eur), Money::of(500, Currency::Eur)); // true
Equality::equal(Money::of(500, Currency::Eur), Price::of(500, Currency::Eur)); // false: another class
Equality::equal(['x' => 1, 'y' => 2], ['y' => 2, 'x' => 1]);                   // true: a map's keys have no order
Equality::equal(['new', 'sale'], ['sale', 'new']);                             // false: a list's elements do
Equality::equal(1, 1.0);                                                       // false: another type
```

- Two arrays are equal when they have the same keys and the values under each key are equal.
- Two values, which implement `Value`, are equal when they have the same class and their public properties are equal.
- Any other two are equal when `===` says so: `0.0` equals `-0.0`, `NAN` equals nothing, itself included, and an enum case equals itself.

Equality is defined on values alone: scalars, strings, enum cases, value objects, and lists and maps of them. Every value object, sealed union and error type says it is one by implementing `Value`, a sealed union through its interface:

```php
use IanFlanagan\PhpResultObject\Core\Value;

final readonly class Money implements Value { /* ... */ }

/** @phpstan-sealed Circle|Square */
interface Shape extends Value {}
```

`equal()` takes a `Value`, an enum case, an array, a scalar or `null`, and nothing else, so passing it a `DateTimeImmutable` or a class that isn't marked is a PHPStan error, and a `TypeError` when the program runs. Its types don't reach inside an array or a value, which may still hold an object that is no value, such as a `DateTimeImmutable`, an `ArrayObject` or a function. Such an object keeps its data where no property shows it, so it equals only the same instance: two of them are never found equal for want of anything to compare.

It reads a value's properties with `get_object_vars()`, from outside the class, and never through reflection, so it sees only public properties. A private or protected property is left out without an error, which is why every property of a value is public.

## Keys

A PHP array finds a value only under an integer or a string, so nothing in PHP finds a value object by its fields. `Key::of()` gives a value its key: a string that two values have in common exactly when `Equality::equal()` finds them equal. The collection types below are built on it, and the tests hold the two functions to agreeing, pair by pair.

```php
use IanFlanagan\PhpValueEquality\Core\Key;

Key::of(Money::of(500, Currency::Eur)) === Key::of(Money::of(500, Currency::Eur)); // true
Key::of(1) === Key::of('1');                                                       // false: another type
Key::of(['x' => 1, 'y' => 2]) === Key::of(['y' => 2, 'x' => 1]);                   // true: a map's keys have no order
```

A key says its value's type and then its data, each part with its length or an end mark, so no two values that differ run together to one text. Every key starts with a letter, so PHP never turns one into an integer when it is an array's key, as it does `'42'`. It reads what `equal()` reads, a value's public properties, and never through reflection. An array has one form of key, with its integer keys in order and then its string keys, since `equal()` finds a list equal to the map with its positions as keys.

Some values have no key, and `Key::of()` returns a `Failure` holding a `KeyError` in place of one. It never throws:

- `KeyError::NotAValue`: the value holds, at some depth, an object that is no value and no enum case, such as a `DateTimeImmutable` or a function, or a resource. `equal()` compares one by instance, which no string can say.
- `KeyError::NotANumber`: the value holds `NAN`, which equals nothing, itself included. `INF` and `-INF` have keys.

It takes what `equal()` takes. No type declares a key or a hash of its own.

## The assertion

A test compares two values with `EqualityAssertion::assertEqual()`, so that it means the same thing by equal as the code it tests. PHPUnit's `assertEquals()` finds `1` equal to `1.0` and to `'1'`, and `null` equal to `false`; `assertSame()` finds two instances with the same values different, and two maps with their keys in another order.

```php
use IanFlanagan\PhpValueEquality\Testing\EqualityAssertion;

EqualityAssertion::assertEqual(Money::of(500, Currency::Eur), $total);
```

It takes what `Equality::equal()` takes, and passes when that finds the two equal. Otherwise it fails with `Failed asserting that two values are equal.` and PHPUnit's diff of the two, each printed as PHPUnit prints a value. The diff also marks lines that don't make the two unequal: the first line of each object, since PHPUnit prints an object's ID (`Money Object #482`), and a map whose keys are in another order.

The assertion needs PHPUnit 12, from 12.5, in the project's own `require-dev`. This package doesn't require it, so that a project's production install doesn't get PHPUnit; it only refuses to install beside another version.

## Development

The tools, their settings and the tasks come from php-preset-ianf-strict-2, which `composer.json` requires; PHP and Composer come from the project's devbox. Until the preset is published, `composer.json` names its local checkout, `$HOME/projects/php/presets/php-preset-ianf-strict-2`, in a path repository.

Run `devbox run -- task setup` once after cloning: it installs the dependencies and turns on the git pre-commit hook in `.githooks/`. Before each commit the hook runs `task pre-commit`, which applies Rector and Pint, then runs `composer validate`, `php-ianf-strict-baseline verify`, PHPStan, deptrac, `composer audit` and the unit tests, and adds the fixers' changes to the commit. Stage everything first (`git add -A`): the hook refuses a commit that leaves changes unstaged or files untracked. `devbox run -- task check` is CI's version: it changes nothing, fails where a fixer would change a file, and runs the integration and mutation tests too. `devbox run -- task --list` lists the rest.

To run parallel Claude Code sessions, each in its own worktree, start each with `task agent:start` from the repository root. That needs the agent-worktrees repository checked out at `~/projects/go/agent-worktrees`; the other tasks work without it.
