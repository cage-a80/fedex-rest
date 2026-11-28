<?php

namespace CageA80\FedEx\Tests;

use CageA80\FedEx\AuthCacheProvider;
use CageA80\FedEx\AuthProvider;
use CageA80\FedEx\Events\HttpClientError;
use CageA80\FedEx\Events\ReceiveHttpRequest;
use CageA80\FedEx\Exceptions\FedExException;
use CageA80\FedEx\Exceptions\ValidationException;
use CageA80\FedEx\Facades\FedExFacade;
use CageA80\FedEx\ServiceProvider;
use CageA80\FedEx\Shipment;
use CageA80\FedEx\Support\Endpoint;
use CageA80\FedEx\Support\WeightUnit;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Orchestra\Testbench\TestCase;

final class FedExTest extends TestCase
{
    private array $transactions = [];

    protected function getPackageProviders($app): array
    {
        return [ServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'array']);
    }

    public function testFacadeAuthenticatesAndReturnsRatesUsingTheConfiguredShipment(): void
    {
        self::assertSame(AuthCacheProvider::class, config('fedex-rest.authProvider'));
        $this->configureClient(
            $this->jsonResponse(['access_token' => 'mock-token', 'expires_in' => 3600]),
            $this->rateResponse(),
            $this->rateResponse(),
        );
        config(['fedex-rest.returnTransitTimes' => true]);

        $shipment = $this->makeShipment();
        $details = $shipment->getRates()->details('PAYOR_ACCOUNT_SHIPMENT');
        self::assertCount(1, $details);
        self::assertSame('FEDEX_GROUND', $details[0]['serviceType']);
        self::assertSame(['base' => 10, 'surcharge' => 4, 'discounts' => 2, 'total' => 12, 'currency' => 'USD'], $details[0]['charges']);
        self::assertSame($details, $shipment->getRates()->details());

        self::assertCount(3, $this->transactions);
        $authRequest = $this->transactions[0]['request'];
        self::assertSame('/' . Endpoint::AUTH, $authRequest->getUri()->getPath());
        parse_str((string) $authRequest->getBody(), $authPayload);
        self::assertSame(['grant_type' => 'client_credentials', 'client_id' => 'fake-key', 'client_secret' => 'fake-secret'], $authPayload);

        $rateRequest = $this->transactions[1]['request'];
        self::assertSame('/' . Endpoint::RATES, $rateRequest->getUri()->getPath());
        self::assertSame('Bearer mock-token', $rateRequest->getHeaderLine('Authorization'));
        $payload = json_decode((string) $rateRequest->getBody(), true);
        self::assertSame(['value' => '123456789'], $payload['accountNumber']);
        self::assertSame(['value' => 2.5, 'units' => WeightUnit::LB], $payload['requestedShipment']['requestedPackageLineItems'][0]['weight']);
        self::assertTrue($payload['rateRequestControlParameters']['returnTransitTimes']);
        self::assertSame('Bearer mock-token', $this->transactions[2]['request']->getHeaderLine('Authorization'));
    }

    public function testUnauthorizedRateRequestRefreshesTheTokenBeforeRetrying(): void
    {
        Event::fake([HttpClientError::class]);
        $this->configureClient(
            $this->jsonResponse(['access_token' => 'first-token', 'expires_in' => 3600]),
            $this->jsonResponse(['errors' => [['message' => 'Token rejected']]], 401),
            $this->jsonResponse(['access_token' => 'second-token', 'expires_in' => 3600]),
            $this->rateResponse(),
        );

        self::assertCount(1, $this->makeShipment()->getRates()->details());
        self::assertCount(4, $this->transactions);
        self::assertSame('Bearer first-token', $this->transactions[1]['request']->getHeaderLine('Authorization'));
        self::assertSame('Bearer second-token', $this->transactions[3]['request']->getHeaderLine('Authorization'));
        Event::assertDispatched(HttpClientError::class, fn (HttpClientError $event) => $event->code === 401);
    }

    public function testInMemoryAuthenticationRefreshesExpiredTokensAndReusesValidTokens(): void
    {
        $provider = new AuthProvider($this->fakeClientConfig(
            $this->jsonResponse(['access_token' => 'expired-token', 'expires_in' => 0]),
            $this->jsonResponse(['access_token' => 'fresh-token', 'expires_in' => 3600]),
        ));

        self::assertSame('expired-token', $provider->getToken());
        self::assertSame('fresh-token', $provider->getToken());
        self::assertSame('fresh-token', $provider->getToken());
        self::assertCount(2, $this->transactions);
    }

    public function testCacheProviderReturnsTokensWithoutACacheableLifetime(): void
    {
        $provider = new AuthCacheProvider($this->fakeClientConfig(
            $this->jsonResponse(['access_token' => 'unspecified-expiry']),
            $this->jsonResponse(['access_token' => 'short-expiry', 'expires_in' => 5]),
        ));

        self::assertSame('unspecified-expiry', $provider->getToken());
        self::assertSame('short-expiry', $provider->getToken());
        self::assertFalse(Cache::has(AuthCacheProvider::CACHE_KEY));
    }

    public function testAuthenticationResponseRequiresAToken(): void
    {
        $provider = new AuthProvider($this->fakeClientConfig($this->jsonResponse(['expires_in' => 3600])));

        $this->expectException(FedExException::class);
        $this->expectExceptionMessage('FedEx returned an authentication response without an access token.');
        $provider->getToken();
    }

    public function testUnexpectedRatesResponseRaisesAFedExException(): void
    {
        Event::fake([ReceiveHttpRequest::class]);
        $this->configureClient(new Response(200, ['Content-Type' => 'text/html'], '<p>Unexpected response</p>'));
        config(['fedex-rest.token' => 'mock-token', 'fedex-rest.log' => true]);

        try {
            $this->makeShipment()->getRates();
            self::fail('Expected an invalid rates response exception.');
        } catch (FedExException $exception) {
            self::assertSame('FedEx returned an invalid rates response.', $exception->getMessage());
        }

        Event::assertDispatched(ReceiveHttpRequest::class, fn (ReceiveHttpRequest $event) => $event->response === null);
    }

    public function testShipmentRejectsWeightAboveTheConfiguredLimit(): void
    {
        $shipment = new Shipment(['maxPackageWeight' => 25]);
        $shipment->addPackage(['weight' => 25.00000000001]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Package weight should be less or equal than 25');
        $shipment->addPackage(['weight' => 25.01]);
    }

    private function configureClient(Response ...$responses): void
    {
        foreach ($this->fakeClientConfig(...$responses) as $name => $value) {
            config(['fedex-rest.' . $name => $value]);
        }
    }

    private function fakeClientConfig(Response ...$responses): array
    {
        $handler = HandlerStack::create(new MockHandler($responses));
        $handler->push(Middleware::history($this->transactions));

        return [
            'key' => 'fake-key',
            'secret' => 'fake-secret',
            'accountNumber' => '123456789',
            'providerConfig' => ['handler' => $handler, 'base_uri' => 'https://fedex.example.test'],
        ];
    }

    private function makeShipment(): Shipment
    {
        return FedExFacade::shipment()
            ->from(['postalCode' => '10001', 'countryCode' => 'US'])
            ->to(['postalCode' => '90210', 'countryCode' => 'US'])
            ->addPackage(['weight' => 2.5]);
    }

    private function jsonResponse(array $body, int $status = 200): Response
    {
        return new Response($status, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($body, JSON_THROW_ON_ERROR));
    }

    private function rateResponse(): Response
    {
        return $this->jsonResponse(['output' => ['rateReplyDetails' => [
            [
                'serviceType' => 'FEDEX_GROUND',
                'serviceName' => 'FedEx Ground',
                'ratedShipmentDetails' => [[
                    'rateType' => 'PAYOR_ACCOUNT_SHIPMENT',
                    'totalBaseCharge' => 10,
                    'totalDiscounts' => 2,
                    'totalNetCharge' => 12,
                    'currency' => 'USD',
                    'shipmentRateDetail' => ['totalSurcharges' => 4],
                ]],
            ],
            ['serviceType' => 'FEDEX_2_DAY'],
        ]]]);
    }
}
