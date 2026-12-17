# IP2Location.io Geocoder provider

This is the IP2Location.io provider from the PHP Geocoder. This is a **READ ONLY** repository. See the
[main repo](https://github.com/geocoder-php/Geocoder) for information and documentation. 

### Install

```bash
composer require geocoder-php/ip2location-io-provider
```

The IP2Location provider uses the older IP2Location web service at `api.ip2location.com`, which needs a paid web service key. The IP2Location.io provider uses the IP2Location.io API at `api.ip2location.io`, which works without a key for up to 1,000 lookups a day, and a free API key raises that to 50,000 lookups a month. The IP2Location Binary provider reads a local IP2Location BIN database file instead of calling a web service.

### Contribute

Contributions are very welcome! Send a pull request to the [main repository](https://github.com/geocoder-php/Geocoder) or 
report any issues you find on the [issue tracker](https://github.com/geocoder-php/Geocoder/issues).
