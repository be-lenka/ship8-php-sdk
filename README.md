# Ship8 — PHP SDK

[![License: MIT](https://img.shields.io/badge/License-MIT-blue.svg)](https://opensource.org/licenses/MIT)
[![PHP](https://img.shields.io/badge/PHP-7.4%20%7C%208.x-777BB4.svg)](https://www.php.net/)
[![CI](https://github.com/be-lenka/ship8-php-sdk/actions/workflows/ci.yml/badge.svg)](https://github.com/be-lenka/ship8-php-sdk/actions/workflows/ci.yml)
[![Code Style: PSR-12](https://img.shields.io/badge/Code%20Style-PSR--12-brightgreen.svg)](https://www.php-fig.org/psr/psr-12/)

PHP client for the [Ship8](https://ship8.com) fulfillment / 3PL platform.
Provides typed models, JWT authentication and Guzzle-based transport so you
can integrate orders, shipments, inbound POs, receiving, releases, returns,
products, inventory, invoices and freight quotes from any PHP application.

> **Status:** v0.3 — endpoints and models match the published Ship8 OpenAPI
> spec (see `resources/swagger.json`). Authenticated against the sandbox
> environment.

## Installation & Usage

### Requirements

- PHP 7.4 or later (CI runs against 7.4, 8.0, 8.1, 8.2 and 8.3)
- Composer 2.x
- ext-curl, ext-json, ext-mbstring
- Guzzle 6.2+ or 7.x (pulled in transitively via Composer)

### Composer

```json
{
  "repositories": [
    {
      "type": "vcs",
      "url": "https://github.com/be-lenka/ship8-php-sdk.git"
    }
  ],
  "require": {
    "be-lenka/ship8-php-sdk": "*@dev"
  }
}
```

Then run `composer install`.

## Hosts

Ship8 paths begin with `/api/app/...` so the host has no version prefix.

| Environment                              | URL                          |
|------------------------------------------|------------------------------|
| `Configuration::ENV_PRODUCTION`          | `https://portal.ship8.com`   |
| `Configuration::ENV_SANDBOX` *(default)* | `https://sandbox.ship8.com`  |

Select the target environment with `Configuration::setEnvironment()`:

```php
$config = new Configuration();
$config->setEnvironment(Configuration::ENV_SANDBOX);
// $config->getHost() === 'https://sandbox.ship8.com'
```

`setHost()` remains as an escape hatch for proxies, local mocks, or temporary
overrides; it accepts any URL and bypasses the environment table.

## Authentication

Ship8 uses a simplified JWT flow. Exchange your account email + password for
an access token via `POST /api/app/account/requestToken`, then attach
`Authorization: Bearer <token>` to every business call. The `Auth` helper
encapsulates this and stores the resolved token on `Configuration` so any
`Api` instance built from the same `Configuration` picks it up automatically.

```php
<?php
require_once __DIR__ . '/vendor/autoload.php';

use BeLenka\Ship8\Auth;
use BeLenka\Ship8\Configuration;
use BeLenka\Ship8\Api\OrderApi;
use BeLenka\Ship8\Model\OrderCreationDto;
use BeLenka\Ship8\Model\OrderItemCreationDto;

// 1. Configure the client.
$config = Configuration::getDefaultConfiguration()
    ->setEnvironment(Configuration::ENV_SANDBOX);

// 2. Authenticate. Credentials should come from your app config — never
// hard-code them.
$auth = new Auth($email, $password, $config);
$auth->authenticate();

// 3. Call the API.
$orderApi = new OrderApi(null, $config);

$order = (new OrderCreationDto())
    ->setCustomerCode('ACME')
    ->setCustomerOrderNo('SO-001')
    ->setCustomerOrderDate(new \DateTime())
    ->setCarrierSCACCode('FDEG')
    ->setCrossDocking(false)
    ->setShipToLevel(OrderCreationDto::SHIP_TO_LEVEL_CUSTOMER)
    ->setShipToCustomerName('Alice Foo')
    ->setShipToAddressLine1('1 Main St')
    ->setShipToCity('Austin')
    ->setShipToState('TX')
    ->setShipToZipCode('78701')
    ->setShipToCountry('US')
    ->setOrderItems([
        (new OrderItemCreationDto())->setItemNo('SKU-1')->setItemQty(5),
    ]);

try {
    $out = $orderApi->create($order);
    printf("Created %s — status %s\n", $out->getOrderNo(), $out->getStatus());
} catch (\BeLenka\Ship8\ApiException $e) {
    fwrite(STDERR, sprintf("Ship8 error [%d]: %s\n", $e->getCode(), $e->getMessage()));
}
```

When the access token expires you can rotate it without re-prompting for the
password:

```php
$auth->refresh(); // uses the access + refresh tokens captured during authenticate()
```

## Creating a return order

Return orders mirror the order-create flow. Each line requires **both**
`itemNo` and `itemUpc`:

```php
use BeLenka\Ship8\Api\ReturnOrderApi;
use BeLenka\Ship8\Model\ReturnOrderCreationDto;
use BeLenka\Ship8\Model\ReturnOrderItemCreationDto;

$returnApi = new ReturnOrderApi(null, $config);

$return = (new ReturnOrderCreationDto())
    ->setCustomerCode('ACME')
    ->setReturnOrderNo('RMA-001')
    ->setReturnDate(new \DateTime())
    ->setTrackingNo('1Z999AA10123456784')
    ->setOrderItems([
        (new ReturnOrderItemCreationDto())
            ->setItemNo('SKU-1')
            ->setItemUpc('0001234567890')
            ->setItemQty(2),
    ]);

try {
    $out = $returnApi->create($return);
    printf("Return %s — status %s\n", $out->getReturnOrderNo(), $out->getStatus());
} catch (\BeLenka\Ship8\ApiException $e) {
    fwrite(STDERR, sprintf("Ship8 error [%d]: %s\n", $e->getCode(), $e->getMessage()));
}
```

## Checking return order status

`ReturnOrderApi::getReturns()` returns the matching return orders as
`ReturnOrderStatusDto[]`. When nothing matches, Ship8 answers with a business
error ("... not exists."), so the call throws `ApiException` instead of
returning an empty array. Filter by
Return Order No., Sales Order No. or Tracking No.; filters left null are not
sent. The line quantities (`qtyReturned` and the sellable / damaged split)
stay null until the return order is `Completed`:

```php
use BeLenka\Ship8\Api\ReturnOrderApi;
use BeLenka\Ship8\Model\ReturnOrderStatusEnum;

$returnApi = new ReturnOrderApi(null, $config);

foreach ($returnApi->getReturns('ACME', 'RMA-001') as $return) {
    printf("Return %s — %s\n", $return->getReturnOrderNo(), $return->getStatus());
    if ($return->getStatus() !== ReturnOrderStatusEnum::COMPLETED) {
        continue;
    }
    foreach ($return->getOrderItems() ?? [] as $line) {
        printf(
            "  %s: returned %s of %s (excellent %s, medium %s, damaged %s)\n",
            $line->getItemNo(),
            $line->getQtyReturned(),
            $line->getItemQty(),
            $line->getSellableExcellentQty(),
            $line->getSellableMediumQty(),
            $line->getNonSellableDamagedQty()
        );
    }
}
```

`ReturnOrderStatusEnum` holds the return statuses (`Pending`, `Initiated`,
`Processing`, `Completed`, `Cancelled`) and the line statuses (`Open`,
`Returned`, `Cancelled`).

## Checking receiving progress

`ReceivingApi::getStatus()` returns a `ReceivingStatusDto` — the receiving
order header plus per-line expected/received quantities. This is a narrower
shape than the `ReceivingOutDto` that `create()` returns.

Two things to know before reading the numbers:

- **`getItems()` can be `null`**, not `[]`, when the payload omits the key.
  Always read it as `getItems() ?? []`.
- **`varianceQty = expectedQty - receivedQty`.** A **positive** variance means
  the line was **short received**; a **negative** variance means it was **over
  received**. Zero means it reconciled exactly.

```php
use BeLenka\Ship8\Api\ReceivingApi;

$receivingApi = new ReceivingApi(null, $config);

try {
    $status = $receivingApi->getStatus('ACME', 'RO-1001');

    printf("%s — %s\n", $status->getReceivingOrder(), $status->getReceivingStatus());

    foreach ($status->getItems() ?? [] as $item) {
        $variance = $item->getVarianceQty() ?? 0.0;

        if ($variance > 0) {
            $note = sprintf('SHORT by %.2f', $variance);
        } elseif ($variance < 0) {
            $note = sprintf('OVER by %.2f', abs($variance));
        } else {
            $note = 'OK';
        }

        printf(
            "  %-12s UPC %-14s expected %6.2f  received %6.2f  %s\n",
            $item->getItemNo(),
            $item->getItemUPC(),
            $item->getExpectedQty() ?? 0.0,
            $item->getReceivedQty() ?? 0.0,
            $note
        );
    }
} catch (\BeLenka\Ship8\ApiException $e) {
    fwrite(STDERR, sprintf("Ship8 error [%d]: %s\n", $e->getCode(), $e->getMessage()));
}
```

`receivingStatus` is one of `Pending` / `Open` / `Receiving` / `Received` /
`Cancelled`, and each line's `itemStatus` is one of `Open` / `Received` /
`Cancelled`. Both are free-form strings upstream, so the SDK does not model
them as enums.

## Querying inventory

`ProductApi::getInventory()` takes two optional filters. With no arguments it
returns the full snapshot exactly as before; passing a SKU and/or UPC lets
Ship8 narrow the result server side instead of you pulling the whole catalogue
to inspect one item:

```php
use BeLenka\Ship8\Api\ProductApi;

$productApi = new ProductApi(null, $config);

$all      = $productApi->getInventory();                          // full snapshot
$oneSku   = $productApi->getInventory('SKU-1');                   // ?ItemNo=SKU-1
$oneUpc   = $productApi->getInventory(null, '0123456789012');     // ?UPC=0123456789012
$narrowed = $productApi->getInventory('SKU-1', '0123456789012');  // both

foreach ($oneSku->getInventoryDetails() ?? [] as $row) {
    printf("%s: %d on hand, %d available\n",
        $row->getItemNo(), $row->getOnHandQty(), $row->getTotalAvailableQty());
}
```

Pass `null` to omit a filter. An empty string is **not** the same as `null` —
it is sent as `ItemNo=`, which Ship8 may read as "match nothing".

## Response envelope

Ship8 wraps every response in a `ResultDto` envelope:

```json
{ "successful": true, "code": "0", "message": "OK", "data": { ... } }
```

`AbstractApi` unwraps this transparently: SDK callers receive the inner `data`
deserialized into the appropriate model. When `successful` is `false`, an
`ApiException` is raised carrying the server's `code` and `message`.

`getCode()` is the HTTP status. The Ship8 business code and message are on
`getErrorCode()` / `getErrorMessage()`, read from either error shape (the 4xx
`{"error": {...}}` body or the `successful: false` envelope). Ship8's "already
exists" rejection (`500001`) is raised as `AlreadyExistsException`, a subclass
of `ApiException`, so it can be caught by type:

```php
try {
    $api->upsert($payload);                     // items with changeType=New
} catch (\BeLenka\Ship8\AlreadyExistsException $e) {
    // the SKU is already at Ship8 — resend as changeType=Change
}
```

## Accessing model properties (do not use `method_exists`)

Model getters and setters are dispatched through `AbstractModel::__call()` —
they are not declared as concrete methods. PHP's `method_exists()` only sees
explicitly declared methods, so a guard like:

```php
// BUG: always false → silently empty result
if (method_exists($inv, 'getInventoryDetails')) {
    $rows = $inv->getInventoryDetails();
}
```

will **never** enter the `if`. Use one of the supported patterns instead:

```php
// 1) Direct call — every API method declares its return type, just trust it
$rows = $api->getInventory()->getInventoryDetails() ?? [];

// 2) instanceof check (defensive against null / exception paths)
$inv = $api->getInventory();
if ($inv instanceof \BeLenka\Ship8\Model\InventoryDto) {
    $rows = $inv->getInventoryDetails() ?? [];
}

// 3) hasProperty() helper (when the model class is not known statically)
if ($model && $model->hasProperty('inventoryDetails')) {
    $rows = $model->getInventoryDetails() ?? [];
}

// 4) is_callable also works (sees magic methods)
if (is_callable([$inv, 'getInventoryDetails'])) {
    $rows = $inv->getInventoryDetails() ?? [];
}
```

## API endpoints

| Class                       | Method                       | HTTP                                                              |
|-----------------------------|------------------------------|-------------------------------------------------------------------|
| `AccountApi`                | `requestToken`               | `POST /api/app/account/requestToken`                              |
| `AccountApi`                | `refreshToken`               | `POST /api/app/account/refreshToken`                              |
| `OrderApi`                  | `create`                     | `POST /api/app/order/create`                                      |
| `OrderApi`                  | `get`                        | `GET  /api/app/order/get`                                         |
| `ShipmentApi`               | `get`                        | `GET  /api/app/shipment/get`                                      |
| `ProductApi`                | `upsert`                     | `POST /api/app/product/upsert`                                    |
| `ProductApi`                | `getInventory`               | `GET  /api/app/product/getInventory`                              |
| `InboundPOApi`              | `create`                     | `POST /api/app/inboundPO/create`                                  |
| `InboundPOApi`              | `createEECBondedDC`          | `POST /api/app/inboundPO/createEECBondedDC`                       |
| `ReceivingApi`              | `create`                     | `POST /api/app/receiving/create`                                  |
| `ReceivingApi`              | `getStatus`                  | `GET  /api/app/receiving/get`                                     |
| `ReleaseSOApi`              | `create`                     | `POST /api/app/releaseSO/create`                                  |
| `ReturnOrderApi`            | `create`                     | `POST /api/app/returnOrder/create`                                |
| `ReturnOrderApi`            | `getReturns`                 | `GET  /api/app/returnOrder/getReturns`                            |
| `InvoiceApi`                | `list`                       | `GET  /api/app/invoice/list`                                      |
| `CompanyApi`                | `getBondedDCCompany`         | `GET  /api/app/company/getBondedDCCompany`                        |
| `CustomerFreightQuoteApi`   | `getEstimatedShippingCost`   | `POST /api/app/customerFreightQuote/getEstimatedShippingCost`     |

## Architecture

```
lib/
├── Configuration.php       host, credentials, debug, user-agent
├── Auth.php                Ship8 JWT (requestToken / refreshToken)
├── ApiException.php        thrown for non-2xx / business-level errors
├── HeaderSelector.php      Accept / Content-Type negotiation
├── ObjectSerializer.php    model <-> JSON mapping, query helpers
├── Api/
│   ├── AbstractApi.php     transport + ResultDto unwrap
│   ├── AccountApi.php
│   ├── OrderApi.php
│   ├── ShipmentApi.php
│   ├── ProductApi.php
│   ├── InboundPOApi.php
│   ├── ReceivingApi.php
│   ├── ReleaseSOApi.php
│   ├── ReturnOrderApi.php
│   ├── InvoiceApi.php
│   ├── CompanyApi.php
│   └── CustomerFreightQuoteApi.php
└── Model/
    ├── ModelInterface.php
    ├── AbstractModel.php   shared property bag + ArrayAccess + JSON
    │                       (auto getXxx/setXxx via __call against $openAPITypes)
    └── *Dto.php            one-to-one with swagger schemas
```

Each operation is a thin wrapper on top of `AbstractApi::request()`; adding a
new endpoint is a one-method change.

## Tests

```bash
composer install
./vendor/bin/phpunit
```

## API Coverage

The SDK provides complete implementation coverage of the Ship8 OpenAPI specification. The swagger definition is sourced from https://portal.ship8.com/swagger/Public/swagger.json and stored locally in `resources/swagger.json` for reference.

### Coverage Summary

| Metric | Coverage |
|--------|----------|
| API Endpoints | 17/17 (100%) |
| Request/Response Models | 31/31 (100%) |
| Total Implemented Models | 49 |

### Implemented Resources

- **Account** (2 endpoints) — JWT token request & refresh
- **Company** (1 endpoint) — Bonded DC company info
- **Order** (2 endpoints) — Create & retrieve orders
- **Shipment** (1 endpoint) — Retrieve shipment details
- **Product** (2 endpoints) — Upsert products & query inventory (optionally filtered by SKU/UPC)
- **InboundPO** (2 endpoints) — Create inbound POs (standard & EEC bonded DC)
- **Receiving** (2 endpoints) — Create receiving orders & query receiving status
- **ReleaseSO** (1 endpoint) — Create release SO
- **Return** (2 endpoints) — Create return orders & query return status
- **Invoice** (1 endpoint) — List invoices
- **CustomerFreightQuote** (1 endpoint) — Estimate shipping costs

All request/response data transfer objects are typed and match the Ship8 API specification.

## License

MIT — see `composer.json`.
