# Demo: sharedReq

This is a demo of how a package is treated, that is a dev requirement of the project and is required by a non-dev dependency, too.

* `psr/http-factory` is listed in `require`. It requires `psr/http-message`.
* `psr/http-message` is also listed in `require-dev`.

Composer treats `psr/http-message` as a non-dev package: it is in `packages` of the [`composer.lock`](project/composer.lock), and `composer install --no-dev` installs it.

With `--omit=dev`, the expected result contains both packages, and `psr/http-factory` depends on `psr/http-message`.  
The _current_ result lacks `psr/http-message`, see [issue #701](https://github.com/CycloneDX/cyclonedx-php-composer/issues/701).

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

With `--omit=dev`:

* [`results/bom_omit-dev.1.1.xml`](results/bom_omit-dev.1.1.xml)
* [`results/bom_omit-dev.1.2.xml`](results/bom_omit-dev.1.2.xml)
* [`results/bom_omit-dev.1.3.xml`](results/bom_omit-dev.1.3.xml)
* [`results/bom_omit-dev.1.4.xml`](results/bom_omit-dev.1.4.xml)
* [`results/bom_omit-dev.1.5.xml`](results/bom_omit-dev.1.5.xml)
* [`results/bom_omit-dev.1.6.xml`](results/bom_omit-dev.1.6.xml)
* [`results/bom_omit-dev.1.7.xml`](results/bom_omit-dev.1.7.xml)
* [`results/bom_omit-dev.1.2.json`](results/bom_omit-dev.1.2.json)
* [`results/bom_omit-dev.1.3.json`](results/bom_omit-dev.1.3.json)
* [`results/bom_omit-dev.1.4.json`](results/bom_omit-dev.1.4.json)
* [`results/bom_omit-dev.1.5.json`](results/bom_omit-dev.1.5.json)
* [`results/bom_omit-dev.1.6.json`](results/bom_omit-dev.1.6.json)
* [`results/bom_omit-dev.1.7.json`](results/bom_omit-dev.1.7.json)

The results are generated and checked by the [integration tests](../../tests/Integration/CommandMakeSbomAsExpectedTest.php).  
To update them, run the tests with the environment variable `CDX_CP_TESTS_UPDATE_SNAPSHOTS=1`.
