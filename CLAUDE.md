# php-value-equality

The equality of PHP values by their type and data, `Equality::equal($a, $b)`; the key that agrees with it, `Key::of($value)`; and the assertion that tests with it, `EqualityAssertion::assertEqual($expected, $actual)`. A value says it is one by implementing [php-result-object](https://github.com/ianflanagan1/php-result-object)'s `Value`.

## Checks

Every linter, analyzer and unit test runs from the git pre-commit hook,
`.githooks/pre-commit`, which `task setup` turns on. It runs `task
pre-commit`, the fast local gate, which adds what the fixers changed to the
commit. That task refuses to run while the working tree has unstaged changes
or untracked files, so commit with `git add -A && git commit -m "…"`, and
stage everything before running it by hand. No Claude
Code hook checks this project.

Run each as `devbox run -- task <name>`:

| Task | Runs |
|---|---|
| `fix` | Every fixer, fixes applied: `composer install`, Rector (the PHP-version set and name-all-arguments) and Pint. Fails only when a tool errors, never on a finding it can't fix |
| `fix:check` | The same without fixing: Rector `--dry-run` and Pint `--test`; fails if either would change a file |
| `lint` | The project's own rules: `composer validate`, the pinned PHP, `php-ianf-strict-baseline verify`, no comment that turns a check off, no tool settings of the project's own, and `coupled` |
| `analyze` | PHPStan (level 10, with php-ianf-strict-baseline's rules), deptrac and `composer audit` |
| `test:unit` | PHPUnit, every test not in the `integration` group |
| `test:all` (alias `test`) | PHPUnit, every test |
| `test:mutation` | Infection over `src/`, at 100% MSI and 100% covered MSI |
| `pre-commit` | Refuses unless everything is staged, then `fix`, `lint`, `analyze`, `test:unit`, in that order, then `git add -A`; the hook and `task agent:land` run it |
| `check` | `fix:check`, `lint`, `analyze`, `test:all`, `test:mutation`; for CI, and changes nothing |

## Tools

The tools, tasks and settings come from php-preset-ianf-strict-2
(`~/projects/php/presets/php-preset-ianf-strict-2`): `composer.json` requires it in
`require-dev`, `devbox.json` includes its `plugin.json`, and each task in
`Taskfile.yml` runs the preset's task of the same name from its
`Taskfile.project.yml`. The architecture, PHPStan and Pint rules are
php-ianf-strict-baseline's, which the preset requires; its README sets out the
roles and the rules. Change a check there, not here: the project has no
`phpstan.neon`, `deptrac.yaml`, `pint.json` or `phpunit.xml`, and `lint` refuses
them. The tools keep their caches in `cache/`, which `.gitignore` ignores;
`php-ianf-strict-baseline verify` fails without the line.

The preset isn't published yet, so `composer.json` names its checkout through
`$HOME` in a path repository, which Composer expands, and Composer links it
into `vendor/`: a change to the preset takes effect here at once.
`composer.lock` records the expanded path.

The libraries it requires aren't published yet either, so `composer.json` names
each one's checkout under `$HOME/projects/php/` in a path repository too, the
libraries they require among them, since Composer reads path repositories only
from the root package.

## Layout

- `src/Core/`: `Equality`, `Key` and `KeyError`, derivation and value code
- `src/Testing/`: `EqualityAssertion`, test code that a project's tests load. It may use PHPUnit, which is in `require-dev` only
- `tests/`: one test file for each of `Equality`, `Key` and `EqualityAssertion`, and in `tests/Fixtures/` the value objects and enums they compare

The package is a library that every other PHP project requires, so nothing in `src/` may need a `require-dev` package but `src/Testing/`, and a change to what `Equality::equal()` finds equal changes every project.

## Decisions made

- The shared equality function is a static method of a final class, `Core\Equality::equal()`, as the shared collection operations will be, since Composer autoloads classes and not functions.
- A value says it is one by implementing `Core\Value`, which declares nothing. `Equality::equal()` and the assertion take a `Value`, an enum case, an array, a scalar or `null`. Inside an array or a value, an object that is no `Value` equals only the same instance.
- The shared equality assertion is a plain function, `Testing\EqualityAssertion::assertEqual()`, that throws PHPUnit's `ExpectationFailedException` with both values. It is no PHPUnit constraint, since php-ianf-strict-baseline lets a class extend only what it allows. It takes no message.
- This project's tests compare with `EqualityAssertion::assertEqual()`, never `assertEquals()`, or `assertSame()` on an object or an array that holds one.
- The shared key function is `Core\Key::of()`, which returns a string that two values share exactly when `Equality::equal()` finds them equal. `KeyTest`'s tests named `test_it_agrees_that_…` hold it to that against each pair of the `EqualityTest` test of the same name: add a pair to one file and add it to the other, as the COUPLED markers of the group `equality-pairs` in both mark, and `coupled-registry.toml` describes. A change to what `equal()` reads changes `Key` in the same step.
- `Key::of()` returns a `Failure` holding a `KeyError` and never throws, for a value that holds an object that is no value (`NotAValue`) or `NAN` (`NotANumber`), since the core throws nothing. Each array has one form of key, integer keys in order and then string keys, because `equal()` finds a list equal to the map with its positions as keys.
- Every function that can fail, private helpers among them, returns a php-result-object's `ResultUnion<T, E>`, `Success::of($value)` or `Failure::of($error)`, and is marked `#[NoDiscard]`; none returns `T|SomeError`. A caller tells the two apart with `Results::isSuccess()`, never `instanceof Success`, which drops the type arguments, and passes a `Failure` on as it is. An error type implements `ResultErrorInterface`, which extends `Value`: an enum implements it, and a sealed union's interface extends it. Tests assert a failure with `EqualityAssertion::assertEqual(Failure::of(...), ...)`, and unwrap a success by failing the test when `Results::isSuccess()` is false.

Parallel agent sessions each work in a slot of the agent worktree pool
(`task agent:start`; see `~/projects/go/agent-worktrees/README.md`), configured by
`.config/agent-worktrees.toml`. A slot is at `~/agent-worktrees/php/php-value-equality/slot-NN`,
so a path to anything outside the repository must not be relative:
`devbox.json` and `composer.json` both name the preset through `$HOME`, as `composer.json` does the libraries it requires, and each slot installs its own `vendor/` from `composer.lock`.

@~/projects/go/agent-worktrees/AGENT.md

## Depends on a repository being phased out

php-ianf-strict-baseline is being phased out, replaced by the PHP preset. This project still depends on it through the preset: `lint` runs `php-ianf-strict-baseline verify`, PHPStan runs its rules, and `composer.json` lists its GitHub repository, which Composer needs to install it. When its rules move into the preset or a package of their own, drop the repository entry here and follow the preset's new release.
