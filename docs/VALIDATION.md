# Validation

Local run on PHP 8.5.6. This machine has no PHP 8.2 binary. PHP 8.2 and PHP 8.5 both run in `.github/workflows/ci.yml` (`composer validate --strict`, PHPUnit, PHPStan level 9). The workflow result for a commit is the PHP 8.2 evidence. A green local run is not that evidence.

The package requires `php: >=8.2` and uses only syntax that exists in 8.2: enums, readonly classes, native attributes, and union types. It does not use PHP 8.3 typed class constants, `json_validate`, or the `Override` attribute.

- `composer validate --strict`: valid.
- PHPUnit 10.5.67 on PHP 8.5.6: 46 tests, 86 assertions, OK.
- PHPStan 2.4.0, level 9, paths `src` and `tests`: no errors on the same tree.

Production Composer dependencies: PHP only. `phpunit` and `phpstan` are `require-dev`.

Version 0.2.0 is a local candidate. It is not tagged. PHP 8.2 for this commit was not run on GitHub Actions, because the commit has not been pushed. The workflow in `.github/workflows/ci.yml` remains the 8.2 check for a later push. The wire format is not production-qualified until two implementations interoperate.
