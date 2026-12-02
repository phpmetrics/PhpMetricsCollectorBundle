# PhpMetricsCollectorBundle

Integrates [PhpMetrics](http://www.phpmetrics.org) in Symfony debug toolbar.

![License](https://poser.pugx.org/halleck45/phpmetrics/license.svg)
[![CI](https://github.com/phpmetrics/PhpMetricsCollectorBundle/actions/workflows/ci.yml/badge.svg)](https://github.com/phpmetrics/PhpMetricsCollectorBundle/actions/workflows/ci.yml)

## Overview 

![Overview of PhpMetricsCollectorBundle](doc/images/overview.png)

# Support
* PHP >= 8.1
* Symfony 6.4, 7.x and 8.x
* For older versions of Symfony, use older versions of this bundle (see below).

# Installation

Install it via composer

**Symfony 6.4, 7 & 8:**

    composer require --dev phpmetrics/symfony-bundle

Then enable the bundle for the `dev` environment in `config/bundles.php`:

```php
Hal\Bundle\PhpMetricsCollector\PhpMetricsCollectorBundle::class => ['dev' => true],
```

**Symfony 4 & 5:**

    composer require --dev phpmetrics/symfony-bundle:^0.2

**Symfony 2 & 3:**

    composer require --dev halleck45/phpmetrics-collector-bundle:0.0.2
    
# Contribute

Please run unit tests:

    make install
    make qa

# Authors

+ Jean-François LÉPINE <[www.lepine.pro](http://www.lepine.pro)>
+ Eric COURTIAL

# License

See the LICENSE file.
