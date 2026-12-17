<?php

declare(strict_types=1);

/*
 * This file is part of the Geocoder package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

namespace Geocoder\Provider\IP2LocationIO;

use Geocoder\Collection;
use Geocoder\Exception\InvalidCredentials;
use Geocoder\Exception\InvalidServerResponse;
use Geocoder\Exception\QuotaExceeded;
use Geocoder\Exception\UnsupportedOperation;
use Geocoder\Http\Provider\AbstractHttpProvider;
use Geocoder\Model\Address;
use Geocoder\Model\AddressCollection;
use Geocoder\Provider\Provider;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;
use Psr\Http\Client\ClientInterface;

final class IP2LocationIO extends AbstractHttpProvider implements Provider
{
    /**
     * @var string
     */
    public const ENDPOINT_URL = 'https://api.ip2location.io/?ip=%s';

    /**
     * @var string|null
     */
    private $apiKey;

    /**
     * @param ClientInterface $client an HTTP adapter
     * @param string|null     $apiKey an optional IP2Location.io API key; without one the API is queried keyless
     */
    public function __construct(ClientInterface $client, ?string $apiKey = null)
    {
        parent::__construct($client);

        $this->apiKey = (null !== $apiKey && '' !== $apiKey) ? $apiKey : null;
    }

    public function geocodeQuery(GeocodeQuery $query): Collection
    {
        $address = $query->getText();

        if (!filter_var($address, FILTER_VALIDATE_IP)) {
            throw new UnsupportedOperation('The IP2Location.io provider does not support street addresses, only IP addresses.');
        }

        if (in_array($address, ['127.0.0.1', '::1'], true)) {
            return new AddressCollection([$this->getLocationForLocalhost()]);
        }

        return $this->executeQuery(sprintf(self::ENDPOINT_URL, $address));
    }

    public function reverseQuery(ReverseQuery $query): Collection
    {
        throw new UnsupportedOperation('The IP2Location.io provider is not able to do reverse geocoding.');
    }

    public function getName(): string
    {
        return 'ip2location_io';
    }

    private function executeQuery(string $url): AddressCollection
    {
        $headers = [];
        if (null !== $this->apiKey) {
            $headers['Authorization'] = 'Bearer '.$this->apiKey;
        }

        // The response is read directly, instead of through getUrlContents(), so that the
        // error body returned with HTTP 400 and 401 can be inspected.
        $response = $this->getHttpClient()->sendRequest($this->createRequest('GET', $url, $headers));
        $statusCode = $response->getStatusCode();
        $content = (string) $response->getBody();
        $data = json_decode($content, true);

        if (\is_array($data) && isset($data['error'])) {
            $message = $data['error']['error_message'] ?? 'Unknown error.';

            if (401 === $statusCode || 403 === $statusCode || 10000 === ($data['error']['error_code'] ?? null)) {
                throw new InvalidCredentials($message);
            }

            if (429 === $statusCode) {
                throw new QuotaExceeded($message);
            }

            throw new UnsupportedOperation($message);
        }

        if (401 === $statusCode || 403 === $statusCode) {
            throw new InvalidCredentials();
        } elseif (429 === $statusCode) {
            throw new QuotaExceeded();
        } elseif ($statusCode >= 300) {
            throw InvalidServerResponse::create($url, $statusCode);
        }

        if ('' === $content) {
            throw InvalidServerResponse::emptyResponse($url);
        }

        if (empty($data) || !\is_array($data)) {
            return new AddressCollection([]);
        }

        // Private, reserved and otherwise unlocated addresses are returned with null fields.
        if (null === ($data['country_code'] ?? null)
            && null === ($data['country_name'] ?? null)
            && null === ($data['region_name'] ?? null)
            && null === ($data['city_name'] ?? null)
            && null === ($data['latitude'] ?? null)
            && null === ($data['longitude'] ?? null)) {
            return new AddressCollection([]);
        }

        return new AddressCollection([
            Address::createFromArray([
                'providedBy' => $this->getName(),
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
                'locality' => $data['city_name'] ?? null,
                'postalCode' => $data['zip_code'] ?? null,
                'adminLevels' => isset($data['region_name']) ? [['name' => $data['region_name'], 'level' => 1]] : [],
                'country' => $data['country_name'] ?? null,
                'countryCode' => $data['country_code'] ?? null,
            ]),
        ]);
    }
}
