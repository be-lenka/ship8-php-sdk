<?php

namespace BeLenka\Ship8\Test\Api;

use BeLenka\Ship8\Api\ReturnOrderApi;
use BeLenka\Ship8\ApiException;
use BeLenka\Ship8\Configuration;
use BeLenka\Ship8\Model\ReturnOrderCreationDto;
use BeLenka\Ship8\Model\ReturnOrderItemCreationDto;
use BeLenka\Ship8\Model\ReturnOrderItemOutDto;
use BeLenka\Ship8\Model\ReturnOrderItemStatusDto;
use BeLenka\Ship8\Model\ReturnOrderOutDto;
use BeLenka\Ship8\Model\ReturnOrderStatusDto;
use BeLenka\Ship8\Model\ReturnOrderStatusEnum;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

class ReturnOrderApiTest extends TestCase
{
    private function sampleReturn(): ReturnOrderCreationDto
    {
        return (new ReturnOrderCreationDto())
            ->setCustomerCode('ACME')
            ->setReturnOrderNo('RMA-001')
            ->setReturnDate(new \DateTime('2026-06-01T09:30:00+00:00'))
            ->setTrackingNo('1Z999AA10123456784')
            ->setOrderItems([
                (new ReturnOrderItemCreationDto())
                    ->setItemNo('SKU-1')
                    ->setItemUpc('0001234567890')
                    ->setItemQty(2),
            ]);
    }

    public function testCreateUnwrapsResultDtoAndDeserializesOutDto(): void
    {
        $payload = [
            'successful' => true,
            'code' => '0',
            'message' => 'OK',
            'data' => [
                'id' => '2a3b4c5d-1111-2222-3333-444455556666',
                'webhookReturnOrderID' => 'whk-123',
                'customerCode' => 'ACME',
                'manual' => 0,
                'returnOrderNo' => 'RMA-001',
                'returnDate' => '2026-06-01T09:30:00+00:00',
                'trackingNo' => '1Z999AA10123456784',
                'returnLocation' => 'DC1',
                'status' => 'Received',
                'feedStatus' => 1,
                'feedDate' => '2026-06-02T10:00:00+00:00',
                'orderItems' => [
                    [
                        'lineNo' => 1,
                        'itemNo' => 'SKU-1',
                        'itemUpc' => '0001234567890',
                        'itemDescription' => 'Widget',
                        'itemQty' => 2.0,
                        'returnReason' => 'Damaged',
                        'lineStatus' => 'Open',
                    ],
                ],
            ],
        ];

        $container = [];
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($container));
        $http = new Client(['handler' => $stack]);

        $config = (new Configuration())
            ->setHost('https://sandbox.ship8.com')
            ->setAccessToken('test-token');

        $out = (new ReturnOrderApi($http, $config))->create($this->sampleReturn());

        self::assertInstanceOf(ReturnOrderOutDto::class, $out);
        self::assertSame('RMA-001', $out->getReturnOrderNo());
        self::assertSame('whk-123', $out->getWebhookReturnOrderID());
        self::assertSame('Received', $out->getStatus());
        self::assertSame('DC1', $out->getReturnLocation());
        self::assertInstanceOf(\DateTimeInterface::class, $out->getFeedDate());

        self::assertNotNull($out->getOrderItems());
        self::assertCount(1, $out->getOrderItems());
        self::assertInstanceOf(ReturnOrderItemOutDto::class, $out->getOrderItems()[0]);
        self::assertSame('0001234567890', $out->getOrderItems()[0]->getItemUpc());
        self::assertSame(2.0, $out->getOrderItems()[0]->getItemQty());

        /** @var RequestInterface $req */
        $req = $container[0]['request'];
        self::assertSame('POST', $req->getMethod());
        self::assertSame(
            'https://sandbox.ship8.com/api/app/returnOrder/create',
            (string) $req->getUri()
        );
        self::assertSame('Bearer test-token', $req->getHeaderLine('Authorization'));
        self::assertSame('application/json', $req->getHeaderLine('Content-Type'));

        $body = json_decode((string) $req->getBody(), true);
        self::assertSame('ACME', $body['customerCode']);
        self::assertSame('RMA-001', $body['returnOrderNo']);
        self::assertSame('1Z999AA10123456784', $body['trackingNo']);
        self::assertSame('2026-06-01T09:30:00+00:00', $body['returnDate']);
        self::assertSame(
            [['itemNo' => 'SKU-1', 'itemUpc' => '0001234567890', 'itemQty' => 2]],
            $body['orderItems']
        );
        // optional null fields are dropped from the wire
        self::assertArrayNotHasKey('salesOrderNo', $body);
        self::assertArrayNotHasKey('returnLoc', $body);
    }

    public function testSuccessfulFalseRaisesApiException(): void
    {
        $payload = [
            'successful' => false,
            'code' => 'RETURN_INVALID',
            'message' => 'Return order number already exists',
        ];
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);
        $http = new Client(['handler' => HandlerStack::create($mock)]);

        $config = (new Configuration())->setHost('https://sandbox.ship8.com')->setAccessToken('jwt');

        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('/RETURN_INVALID/');
        (new ReturnOrderApi($http, $config))->create($this->sampleReturn());
    }

    /** @var array<int, array<string, mixed>> request history of apiReturning() */
    private $history = [];

    /**
     * @param mixed $payload
     */
    private function apiReturning($payload): ReturnOrderApi
    {
        $this->history = [];
        $mock = new MockHandler([
            new Response(200, ['Content-Type' => 'application/json'], json_encode($payload)),
        ]);
        $stack = HandlerStack::create($mock);
        $stack->push(Middleware::history($this->history));
        $http = new Client(['handler' => $stack]);

        $config = (new Configuration())
            ->setHost('https://sandbox.ship8.com')
            ->setAccessToken('test-token');

        return new ReturnOrderApi($http, $config);
    }

    public function testGetReturnsUnwrapsResultDtoAndDeserializesStatusDtos(): void
    {
        $payload = [
            'successful' => true,
            'code' => '0',
            'message' => 'OK',
            'data' => [
                [
                    'returnOrderNo' => 'RMA-001',
                    'salesOrderNo' => 'SO-100',
                    'customerCode' => 'ACME',
                    'createdDate' => '2026-06-01T09:30:00+00:00',
                    'status' => 'Completed',
                    'lastStatusChangeDate' => '2026-06-05T14:00:00+00:00',
                    'trackingNo' => '1Z999AA10123456784',
                    'orderItems' => [
                        [
                            'itemNo' => 'SKU-1',
                            'itemUpc' => '0001234567890',
                            'itemQty' => 2,
                            'qtyReturned' => 2,
                            'sellableExcellentQty' => 1,
                            'sellableMediumQty' => 0,
                            'nonSellableDamagedQty' => 1,
                            'lineStatus' => 'Returned',
                        ],
                    ],
                ],
                [
                    'returnOrderNo' => 'RMA-002',
                    'status' => 'Pending',
                    'orderItems' => [
                        [
                            'itemNo' => 'SKU-2',
                            'itemUpc' => '0001234567891',
                            'itemQty' => 1,
                            'qtyReturned' => null,
                            'lineStatus' => 'Open',
                        ],
                    ],
                ],
            ],
        ];

        $out = $this->apiReturning($payload)->getReturns('ACME', 'RMA-001');

        self::assertCount(2, $out);
        self::assertInstanceOf(ReturnOrderStatusDto::class, $out[0]);
        self::assertSame('RMA-001', $out[0]->getReturnOrderNo());
        self::assertSame(ReturnOrderStatusEnum::COMPLETED, $out[0]->getStatus());
        self::assertTrue(ReturnOrderStatusEnum::isFinal($out[0]->getStatus()));
        self::assertSame('2026-06-05 14:00', $out[0]->getLastStatusChangeDate()->format('Y-m-d H:i'));

        $line = $out[0]->getOrderItems()[0];
        self::assertInstanceOf(ReturnOrderItemStatusDto::class, $line);
        self::assertSame(ReturnOrderStatusEnum::LINE_RETURNED, $line->getLineStatus());
        // wire values are JSON ints, not floats
        self::assertSame(2.0, $line->getItemQty());
        self::assertSame(2.0, $line->getQtyReturned());
        self::assertSame(1.0, $line->getSellableExcellentQty());
        self::assertSame(0.0, $line->getSellableMediumQty());
        self::assertSame(1.0, $line->getNonSellableDamagedQty());

        // quantities stay empty until the return order is Completed
        $pendingLine = $out[1]->getOrderItems()[0];
        self::assertFalse(ReturnOrderStatusEnum::isFinal($out[1]->getStatus()));
        self::assertNull($pendingLine->getQtyReturned());
        self::assertNull($pendingLine->getSellableExcellentQty());

        /** @var RequestInterface $req */
        $req = $this->history[0]['request'];
        self::assertSame('GET', $req->getMethod());
        // unset filters are not sent
        self::assertSame(
            'https://sandbox.ship8.com/api/app/returnOrder/getReturns?customerCode=ACME&returnOrderNo=RMA-001',
            (string) $req->getUri()
        );
        self::assertSame('Bearer test-token', $req->getHeaderLine('Authorization'));
        self::assertSame('', (string) $req->getBody());
    }

    public function testGetReturnsSendsAllFilters(): void
    {
        $this->apiReturning(['successful' => true, 'data' => []])
            ->getReturns('ACME', 'RMA-001', 'SO-100', '1Z 999');

        /** @var RequestInterface $req */
        $req = $this->history[0]['request'];
        self::assertSame(
            'customerCode=ACME&returnOrderNo=RMA-001&salesOrderNo=SO-100&trackingNo=1Z%20999',
            $req->getUri()->getQuery()
        );
    }

    /**
     * @dataProvider emptyReturnsProvider
     *
     * @param array<string, mixed> $payload
     */
    public function testGetReturnsWithoutMatchReturnsEmptyArray(array $payload): void
    {
        self::assertSame([], $this->apiReturning($payload)->getReturns('ACME', 'RMA-404'));
    }

    /**
     * @return array<string, array{0: array<string, mixed>}>
     */
    public function emptyReturnsProvider(): array
    {
        return [
            'empty list' => [['successful' => true, 'code' => '0', 'data' => []]],
            'null data' => [['successful' => true, 'code' => '0', 'data' => null]],
            'data absent' => [['successful' => true, 'code' => '0']],
        ];
    }
}
