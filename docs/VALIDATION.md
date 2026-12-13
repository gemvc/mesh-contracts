# Validation

PHP 8.2 and PHP 8.5 both run in `.github/workflows/ci.yml` (`composer validate --strict`, PHPUnit, PHPStan level 9). The workflow result for a commit is the PHP 8.2 evidence. A green local run on a newer PHP is not that evidence.

The package requires `php: >=8.2` and uses only syntax that exists in 8.2. It does not use PHP 8.3 typed class constants, `json_validate`, or the `Override` attribute.

Release 0.4.0 (`fe96a95a1e084b2d9dd23bd2e22d145a5ba15a68`): GitHub Actions run [49114453784](https://github.com/gemvc/mesh-contracts/actions/runs/49114453784) passed PHP 8.2 and PHP 8.5. Local PHP 8.5.6 at publication: 65 tests, 173 assertions, PHPStan level 9, no errors.

Production Composer dependencies: PHP only. `phpunit` and `phpstan` are `require-dev`.

The wire format is not production-qualified until two implementations interoperate.
