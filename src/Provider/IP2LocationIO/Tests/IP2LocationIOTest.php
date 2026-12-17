<?php

declare(strict_types=1);

/*
 * This file is part of the Geocoder package.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 * @license    MIT License
 */

namespace Geocoder\Provider\IP2LocationIO\Tests;

use Geocoder\IntegrationTest\BaseTestCase;
use Geocoder\Location;
use Geocoder\Provider\IP2LocationIO\IP2LocationIO;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;

class IP2LocationIOTest extends BaseTestCase
{
    protected function getCacheDir(): string
    {
        return __DIR__.'/.cached_responses';
    }

    public function testGetName(): void
    {
        $provider = new IP2LocationIO($this->getMockedHttpClient());
        $this->assertEquals('ip2location_io', $provider->getName());
    }

    public function testGeocodeWithRandomString(): void
    {
        $this->expectException(\Geocoder\Exception\UnsupportedOperation::class);
        $this->expectExceptionMessage('The IP2Location.io provider does not support street addresses, only IP addresses.');

        $provider = new IP2LocationIO($this->getMockedHttpClient());
        $provider->geocodeQuery(GeocodeQuery::create('foobar'));
    }

    public function testGeocodeWithAddress(): void
    {
        $this->expectException(\Geocoder\Exception\UnsupportedOperation::class);
        $this->expectExceptionMessage('The IP2Location.io provider does not support street addresses, only IP addresses.');

        $provider = new IP2LocationIO($this->getMockedHttpClient());
        $provider->geocodeQuery(GeocodeQuery::create('10 avenue Gambetta, Paris, France'));
    }

    /** @dataProvider provideLocalhostIps */
    public function testGeocodeWithLocalhost(string $localhostIp): void
    {
        $provider = new IP2LocationIO($this->getMockedHttpClient());
        $results = $provider->geocodeQuery(GeocodeQuery::create($localhostIp));

        $this->assertInstanceOf(\Geocoder\Model\AddressCollection::class, $results);
        $this->assertCount(1, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(\Geocoder\Model\Address::class, $result);
        $this->assertNull($result->getCoordinates());

        $this->assertNull($result->getPostalCode());
        $this->assertNull($result->getTimezone());
        $this->assertEmpty($result->getAdminLevels());

        $this->assertEquals('localhost', $result->getLocality());
        $this->assertEquals('localhost', $result->getCountry()->getName());
    }

    /**
     * @return iterable<string[]>
     */
    public function provideLocalhostIps(): iterable
    {
        yield ['127.0.0.1'];
        yield ['::1'];
    }

    public function testGeocodeWithRealIPv4GetsNullContent(): void
    {
        $this->expectException(\Geocoder\Exception\InvalidServerResponse::class);

        $provider = new IP2LocationIO($this->getMockedHttpClient());
        $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));
    }

    public function testGeocodeWithRealIPv4(): void
    {
        $provider = new IP2LocationIO($this->getHttpClient());
        $results = $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));

        $this->assertInstanceOf(\Geocoder\Model\AddressCollection::class, $results);
        $this->assertCount(1, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(\Geocoder\Model\Address::class, $result);
        $this->assertEqualsWithDelta(37.38605, $result->getCoordinates()->getLatitude(), 0.001);
        $this->assertEqualsWithDelta(-122.08385, $result->getCoordinates()->getLongitude(), 0.001);
        $this->assertEquals('94043', $result->getPostalCode());
        $this->assertEquals('Mountain View', $result->getLocality());
        $this->assertCount(1, $result->getAdminLevels());
        $this->assertEquals('California', $result->getAdminLevels()->get(1)->getName());
        $this->assertEquals('United States of America', $result->getCountry()->getName());
        $this->assertEquals('US', $result->getCountry()->getCode());
        $this->assertNull($result->getTimezone());
    }

    public function testGeocodeWithRealIPv6(): void
    {
        $provider = new IP2LocationIO($this->getHttpClient());
        $results = $provider->geocodeQuery(GeocodeQuery::create('2001:4860:4860::8888'));

        $this->assertInstanceOf(\Geocoder\Model\AddressCollection::class, $results);
        $this->assertCount(1, $results);

        /** @var Location $result */
        $result = $results->first();
        $this->assertInstanceOf(\Geocoder\Model\Address::class, $result);
        $this->assertEqualsWithDelta(37.38605, $result->getCoordinates()->getLatitude(), 0.001);
        $this->assertEqualsWithDelta(-122.08385, $result->getCoordinates()->getLongitude(), 0.001);
        $this->assertEquals('94040', $result->getPostalCode());
        $this->assertEquals('Mountain View', $result->getLocality());
        $this->assertEquals('United States of America', $result->getCountry()->getName());
        $this->assertEquals('US', $result->getCountry()->getCode());
    }

    public function testGeocodeWithPrivateIPv4(): void
    {
        $provider = new IP2LocationIO($this->getHttpClient());
        $results = $provider->geocodeQuery(GeocodeQuery::create('192.168.0.1'));

        $this->assertInstanceOf(\Geocoder\Model\AddressCollection::class, $results);
        $this->assertCount(0, $results);
    }

    public function testKeylessRequestSendsNoAuthorizationHeader(): void
    {
        $client = $this->getMockedHttpClientCallback(function ($request) {
            $this->assertEquals('https://api.ip2location.io/?ip=8.8.8.8', (string) $request->getUri());
            $this->assertFalse($request->hasHeader('Authorization'));

            return '{}';
        });

        $provider = new IP2LocationIO($client);
        $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));
    }

    public function testApiKeyIsSentAsBearerToken(): void
    {
        $client = $this->getMockedHttpClientCallback(function ($request) {
            $this->assertEquals('https://api.ip2location.io/?ip=8.8.8.8', (string) $request->getUri());
            $this->assertEquals('Bearer test-key', $request->getHeaderLine('Authorization'));

            return '{}';
        });

        $provider = new IP2LocationIO($client, 'test-key');
        $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));
    }

    public function testInvalidApiKey(): void
    {
        $this->expectException(\Geocoder\Exception\InvalidCredentials::class);
        $this->expectExceptionMessage('Invalid API key.');

        $client = $this->getMockedHttpClient('{"error":{"error_code":10000,"error_message":"Invalid API key."}}', 401);

        $provider = new IP2LocationIO($client, 'invalid-key');
        $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));
    }

    public function testInvalidIpAddress(): void
    {
        $this->expectException(\Geocoder\Exception\UnsupportedOperation::class);
        $this->expectExceptionMessage('Invalid IP address.');

        // filter_var() accepts this address, but the API rejects it with HTTP 400.
        $client = $this->getMockedHttpClient('{"error":{"error_code":10001,"error_message":"Invalid IP address."}}', 400);

        $provider = new IP2LocationIO($client);
        $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));
    }

    public function testServerError(): void
    {
        $this->expectException(\Geocoder\Exception\InvalidServerResponse::class);

        $provider = new IP2LocationIO($this->getMockedHttpClient('', 500));
        $provider->geocodeQuery(GeocodeQuery::create('8.8.8.8'));
    }

    public function testReverse(): void
    {
        $this->expectException(\Geocoder\Exception\UnsupportedOperation::class);
        $this->expectExceptionMessage('The IP2Location.io provider is not able to do reverse geocoding.');

        $provider = new IP2LocationIO($this->getMockedHttpClient());
        $provider->reverseQuery(ReverseQuery::fromCoordinates(0, 0));
    }
}
