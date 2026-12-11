# Validation

Run on PHP 8.5.6. A PHP 8.2 binary is not installed on this machine, and Docker is not available, so 8.2 was not executed.

The package requires `php: >=8.2` and uses only syntax that exists in 8.2: enums, readonly classes, native attributes, and union types. It does not use PHP 8.3 typed class constants, `json_validate`, or the `Override` attribute. `php -l` succeeded on every file under `src/` and `tests/`.

- `composer validate --strict`: valid.
- PHPUnit 10.5.67: 29 tests, 51 assertions, OK.
- PHPStan 2.4.0, level 9, paths `src` and `tests`: no errors.

Production Composer dependencies: PHP only. `phpunit` and `phpstan` are `require-dev`.
