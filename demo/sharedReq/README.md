# Demo: sharedReq

This is a demo of how a package is treated, that is a dev requirement of the project and is required by a non-dev dependency, too.

* `psr/http-factory` is listed in `require`. It requires `psr/http-message`.
* `psr/http-message` is also listed in `require-dev`.

Composer treats `psr/http-message` as a non-dev package: it is in `packages` of the [`composer.lock`](project/composer.lock), and `composer install --no-dev` installs it.

The results are generated with `--omit=dev`.

* Current results: only `psr/http-factory` is a component, `psr/http-message` is missing.
* Expected results: both packages are components, and `psr/http-factory` depends on `psr/http-message`.

The files below show the _current_ results, see [issue #701](https://github.com/CycloneDX/cyclonedx-php-composer/issues/701).

## Reproducible results

* [`results/bom.1.1.xml`](results/bom.1.1.xml)
* [`results/bom.1.2.xml`](results/bom.1.2.xml)
* [`results/bom.1.3.xml`](results/bom.1.3.xml)
* [`results/bom.1.4.xml`](results/bom.1.4.xml)
* [`results/bom.1.5.xml`](results/bom.1.5.xml)
* [`results/bom.1.6.xml`](results/bom.1.6.xml)
* [`results/bom.1.7.xml`](results/bom.1.7.xml)
* [`results/bom.1.2.json`](results/bom.1.2.json)
* [`results/bom.1.3.json`](results/bom.1.3.json)
* [`results/bom.1.4.json`](results/bom.1.4.json)
* [`results/bom.1.5.json`](results/bom.1.5.json)
* [`results/bom.1.6.json`](results/bom.1.6.json)
* [`results/bom.1.7.json`](results/bom.1.7.json)

The results are generated and checked by the [integration tests](../../tests/Integration/CommandMakeSbomAsExpectedTest.php).  
To update them, run the tests with the environment variable `CDX_CP_TESTS_UPDATE_SNAPSHOTS=1`.
