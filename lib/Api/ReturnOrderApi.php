<?php
/**
 * ReturnOrderApi
 *
 * @category Class
 * @package  BeLenka\Ship8\Api
 */

namespace BeLenka\Ship8\Api;

use BeLenka\Ship8\ApiException;
use BeLenka\Ship8\Model\ReturnOrderCreationDto;
use BeLenka\Ship8\Model\ReturnOrderOutDto;
use BeLenka\Ship8\Model\ReturnOrderStatusDto;

/**
 * ReturnOrderApi exposes the /api/app/returnOrder endpoints — customer
 * return orders logged against a previously-shipped sales order.
 */
class ReturnOrderApi extends AbstractApi
{
    /**
     * POST /api/app/returnOrder/create
     *
     * @throws ApiException
     */
    public function create(ReturnOrderCreationDto $returnOrder): ReturnOrderOutDto
    {
        return $this->request(
            'POST',
            '/api/app/returnOrder/create',
            [],
            [],
            $returnOrder,
            '\\BeLenka\\Ship8\\Model\\ReturnOrderOutDto'
        );
    }

    /**
     * GET /api/app/returnOrder/getReturns
     *
     * Returns the customer's return orders matching the Return Order No.,
     * Sales Order No. or Tracking No. Filters left null are not sent. Line
     * quantities (qtyReturned and the sellable / damaged split) stay empty
     * until the return order is Completed, see ReturnOrderStatusEnum.
     *
     * Ship8 answers an unknown return order with a business error
     * ("... not exists."), so a miss throws ApiException, not an empty array.
     *
     * @return ReturnOrderStatusDto[]
     *
     * @throws ApiException also when no return order matches
     */
    public function getReturns(
        string $customerCode,
        ?string $returnOrderNo = null,
        ?string $salesOrderNo = null,
        ?string $trackingNo = null
    ): array {
        // Query keys are camelCase per resources/swagger.json.
        $returns = $this->request(
            'GET',
            '/api/app/returnOrder/getReturns',
            [
                'customerCode' => $customerCode,
                'returnOrderNo' => $returnOrderNo,
                'salesOrderNo' => $salesOrderNo,
                'trackingNo' => $trackingNo,
            ],
            [],
            null,
            '\\BeLenka\\Ship8\\Model\\ReturnOrderStatusDto[]'
        );

        return $returns ?? [];
    }
}
