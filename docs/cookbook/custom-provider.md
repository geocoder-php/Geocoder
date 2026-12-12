# Creating a custom provider

A provider is a class that implements `Geocoder\Provider\Provider`. It has
three methods: `geocodeQuery()`, `reverseQuery()` and `getName()`. Providers
must be stateless and immutable: everything needed to answer a query comes
from the query object and from the provider's constructor arguments.

Most providers talk to an HTTP API. For those, extend
`Geocoder\Http\Provider\AbstractHttpProvider` (from the
`geocoder-php/common-http` package) instead of implementing the interface
from scratch. It takes a PSR-18 HTTP client in its constructor and provides
`getUrlContents()` and `createRequest()` helpers. `getUrlContents()` already
maps HTTP status codes to Geocoder exceptions: 401/403 become
`InvalidCredentials`, 429 becomes `QuotaExceeded`, and other error statuses
and empty bodies become `InvalidServerResponse`.

The example below is a complete provider for a fictional JSON API. Replace
the URL and the response mapping with your API's.

```php
<?php

declare(strict_types=1);

namespace App\Geocoder;

use Geocoder\Collection;
use Geocoder\Exception\InvalidServerResponse;
use Geocoder\Exception\UnsupportedOperation;
use Geocoder\Http\Provider\AbstractHttpProvider;
use Geocoder\Model\AddressBuilder;
use Geocoder\Model\AddressCollection;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;
use Psr\Http\Client\ClientInterface;

final class MyProvider extends AbstractHttpProvider
{
    public function __construct(ClientInterface $client, private readonly string $apiKey)
    {
        parent::__construct($client);
    }

    public function geocodeQuery(GeocodeQuery $query): Collection
    {
        $url = 'https://api.example.com/geocode?' . http_build_query([
            'q' => $query->getText(),
            'limit' => $query->getLimit(),
            'locale' => $query->getLocale(),
            'key' => $this->apiKey,
        ]);

        return $this->executeQuery($url);
    }

    public function reverseQuery(ReverseQuery $query): Collection
    {
        $coordinates = $query->getCoordinates();

        $url = 'https://api.example.com/reverse?' . http_build_query([
            'lat' => $coordinates->getLatitude(),
            'lon' => $coordinates->getLongitude(),
            'limit' => $query->getLimit(),
            'locale' => $query->getLocale(),
            'key' => $this->apiKey,
        ]);

        return $this->executeQuery($url);
    }

    public function getName(): string
    {
        return 'my_provider';
    }

    private function executeQuery(string $url): Collection
    {
        $content = $this->getUrlContents($url);

        $data = json_decode($content, true);
        if (!is_array($data) || !isset($data['results']) || !is_array($data['results'])) {
            throw InvalidServerResponse::create($url);
        }

        $results = [];
        foreach ($data['results'] as $result) {
            $builder = new AddressBuilder($this->getName());
            $builder->setCoordinates($result['lat'] ?? null, $result['lon'] ?? null);
            $builder->setStreetNumber($result['street_number'] ?? null);
            $builder->setStreetName($result['street'] ?? null);
            $builder->setLocality($result['city'] ?? null);
            $builder->setPostalCode($result['postcode'] ?? null);
            $builder->setCountry($result['country'] ?? null);
            $builder->setCountryCode($result['country_code'] ?? null);

            $results[] = $builder->build();
        }

        return new AddressCollection($results);
    }
}
```

Notes on the example:

* Return an empty `AddressCollection` when the API finds nothing. Only throw
  for errors, using the exceptions in `Geocoder\Exception` so callers can
  catch `Geocoder\Exception\Exception`.
* If your API does not support one of the two operations, throw
  `UnsupportedOperation` from that method instead of returning results:

  ```php
  public function reverseQuery(ReverseQuery $query): Collection
  {
      throw new UnsupportedOperation('The MyProvider provider does not support reverse geocoding.');
  }
  ```

* `AddressBuilder` also has `setBounds()`, `setSubLocality()`,
  `addAdminLevel()` and `setTimezone()` for APIs that return those fields.
  Pass `null` for fields your API does not provide.
* Respect `$query->getLimit()` and `$query->getLocale()` when your API
  supports them, and read provider-specific options with
  `$query->getData('name')` if you need them.

Use the provider like any other, for example through `StatefulGeocoder`:

```php
use Geocoder\Query\GeocodeQuery;
use Geocoder\StatefulGeocoder;

$provider = new MyProvider($httpClient, 'your-api-key');
$geocoder = new StatefulGeocoder($provider, 'en');

$result = $geocoder->geocodeQuery(GeocodeQuery::create('Buckingham Palace, London'));
```

If you publish your provider as a package, require `geocoder-php/common-http`
(or `geocoder-php/common` if it does not use HTTP) and add
`"geocoder-php/provider-implementation": "1.0"` to the `provide` section of
your `composer.json`, so it shows up with the other providers on Packagist.
