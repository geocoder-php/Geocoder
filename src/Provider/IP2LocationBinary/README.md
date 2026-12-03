# IP2Location Binary Geocoder provider
[![Build Status](https://travis-ci.org/geocoder-php/ip2location-binary-provider.svg?branch=master)](http://travis-ci.org/geocoder-php/ip2location-binary-provider)
[![Latest Stable Version](https://poser.pugx.org/geocoder-php/ip2location-binary-provider/v/stable)](https://packagist.org/packages/geocoder-php/ip2location-binary-provider)
[![Total Downloads](https://poser.pugx.org/geocoder-php/ip2location-binary-provider/downloads)](https://packagist.org/packages/geocoder-php/ip2location-binary-provider)
[![Monthly Downloads](https://poser.pugx.org/geocoder-php/ip2location-binary-provider/d/monthly.png)](https://packagist.org/packages/geocoder-php/ip2location-binary-provider)
[![Code Coverage](https://img.shields.io/scrutinizer/coverage/g/geocoder-php/ip2location-binary-provider.svg?style=flat-square)](https://scrutinizer-ci.com/g/geocoder-php/ip2location-binary-provider)
[![Quality Score](https://img.shields.io/scrutinizer/g/geocoder-php/ip2location-binary-provider.svg?style=flat-square)](https://scrutinizer-ci.com/g/geocoder-php/ip2location-binary-provider)
[![Software License](https://img.shields.io/badge/license-MIT-brightgreen.svg?style=flat-square)](LICENSE)

This is the IP2Location Binary provider from the PHP Geocoder. This is a **READ ONLY** repository. See the
[main repo](https://github.com/geocoder-php/Geocoder) for information and documentation. 

### Install

```bash
composer require geocoder-php/ip2location-binary-provider
```

### Note

This provider requires a BIN database file. You can download the free database from [IP2Location LITE](https://www.ip2location.com/register?id=lite) (sign up for a free download token) or the commercial database from [IP2Location](https://www.ip2location.com/). The LITE databases are licensed under CC BY-SA 4.0, and attribution to IP2Location is required.

For testing, download the `IP2LOCATION-LITE-DB9.IPV6.BIN` database from your [IP2Location LITE](https://www.ip2location.com/register?id=lite) account, decompress and upload the .BIN file into `.\Tests\fixtures`.

### Contribute

Contributions are very welcome! Send a pull request to the [main repository](https://github.com/geocoder-php/Geocoder) or 
report any issues you find on the [issue tracker](https://github.com/geocoder-php/Geocoder/issues).
