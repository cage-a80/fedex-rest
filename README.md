# FedEx REST for Laravel

`cage-a80/fedex-rest` requests shipping rate quotes from the FedEx REST API. It handles OAuth authentication, caches access tokens using Laravel’s cache, and returns rate details by service.

## Requirements

- PHP 8.3 or newer within the PHP 8 series, with the cURL and JSON extensions
- Laravel 8 through 13, on a PHP version compatible with your application

## Installation

Install the `2.x` package with Composer. [Packagist](https://packagist.org/packages/cage-a80/fedex-rest)

```bash
composer require cage-a80/fedex-rest:^2.0
```

Laravel discovers the service provider and loads the package defaults. To customize them, publish `config/fedex-rest.php` into your application.

```bash
php artisan vendor:publish --provider='CageA80\FedEx\ServiceProvider' --tag=config
```

## Configure FedEx credentials

FedEx sandbox is the default. Use your FedEx test account number, API key, and secret in your Laravel application’s `.env` file.

```dotenv
FEDEX_ENVIRONMENT=SANDBOX
FEDEX_ACCOUNT_NUMBER_SANDBOX=your-test-account-number
FEDEX_KEY_SANDBOX=your-test-api-key
FEDEX_SECRET_SANDBOX=your-test-api-secret
```

For live quotes, set `FEDEX_ENVIRONMENT=PROD` and use the production credentials.

```dotenv
FEDEX_ENVIRONMENT=PROD
FEDEX_ACCOUNT_NUMBER=your-production-account-number
FEDEX_KEY=your-production-api-key
FEDEX_SECRET=your-production-api-secret
```

## Request a rate quote

Provide the origin, destination, and at least one package. Each address needs a postal code and country code. Package weight can be a number using the configured default units or an array with an explicit unit.

```php
use CageA80\FedEx\Facades\FedExFacade as FedEx;
use CageA80\FedEx\Support\DimensionUnit;
use CageA80\FedEx\Support\WeightUnit;

$quote = FedEx::shipment()
    ->from([
        'city' => 'New York',
        'stateOrProvinceCode' => 'NY',
        'postalCode' => '10001',
        'countryCode' => 'US',
    ])
    ->to([
        'city' => 'Beverly Hills',
        'stateOrProvinceCode' => 'CA',
        'postalCode' => '90210',
        'countryCode' => 'US',
    ])
    ->addPackage([
        'weight' => ['value' => 2.5, 'units' => WeightUnit::LB],
        'dimensions' => [
            'length' => 12,
            'width' => 8,
            'height' => 4,
            'units' => DimensionUnit::INCHES,
        ],
    ])
    ->getRates();

$rates = $quote->details();
```

Each rate includes the service name and code, rate type, charges, currency, and shipment details. `details()` returns the first priced rate for each service. Pass a FedEx rate type to select a specific price, such as `$quote->details('PAYOR_ACCOUNT_SHIPMENT')` when account rates are available.

Invalid addresses and package values raise `CageA80\FedEx\Exceptions\ValidationException`. FedEx HTTP errors and invalid authentication or rate responses are reported as `CageA80\FedEx\Exceptions\FedExException`.

### Useful settings

| Setting in `config/fedex-rest.php` | What it controls |
| --- | --- |
| `carrierCodes` | Which FedEx carriers to request rates from |
| `rateRequestType` | Which rate categories to request, such as list or account rates |
| `weightUnits` | Default weight units for packages without an explicit unit |
| `returnTransitTimes` | Request transit estimates with `FEDEX_TRANSIT_TIMES=true` |
| `ratesRaw` | Include the original FedEx service data in each rate |

## Testing

From the package checkout, install the development dependencies and run the suite. The tests use simulated FedEx responses and run without credentials.

```bash
composer install
composer test
```

## License

MIT
