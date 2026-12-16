# InternetData Geocoder provider

This is the InternetData provider from the PHP Geocoder. This is a **READ ONLY** repository. See the
[main repo](https://github.com/geocoder-php/Geocoder) for information and documentation.

It geolocates IPv4 and IPv6 addresses. With no key, every address gets its country and timezone. A key on a
paid plan adds the city, region, postal code and coordinates: get a free key, with no card, at
[internetdata.io](https://internetdata.io/), and see [pricing](https://internetdata.io/pricing) for the rest.

### Install

```bash
composer require geocoder-php/internetdata-provider
```

### Usage

```php
$httpClient = new \Http\Discovery\Psr18Client();

// Country and timezone, with no key
$provider = new \Geocoder\Provider\InternetData\InternetData($httpClient);

// City, region, postal code and coordinates too, with a key on a paid plan
$provider = new \Geocoder\Provider\InternetData\InternetData($httpClient, 'your-api-key');

$result = $provider->geocodeQuery(\Geocoder\Query\GeocodeQuery::create('8.8.8.8'));
```

### Contribute

Contributions are very welcome! Send a pull request to the [main repository](https://github.com/geocoder-php/Geocoder) or
report any issues you find on the [issue tracker](https://github.com/geocoder-php/Geocoder/issues).
