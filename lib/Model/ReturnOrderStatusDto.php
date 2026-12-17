<?php
/**
 * ReturnOrderStatusDto
 *
 * @category Class
 * @package  BeLenka\Ship8\Model
 */

namespace BeLenka\Ship8\Model;

/**
 * One return order from GET /api/app/returnOrder/getReturns.
 *
 * Narrower shape than ReturnOrderOutDto, which create() returns: no id, no
 * address, but the status and the line level return result.
 *
 * `status` is one of ReturnOrderStatusEnum. `lastStatusChangeDate` is
 * approximate: other updates of the return order also change it.
 * `trackingNo` is the Redo return ID for return orders that come from Redo.
 *
 * @method ?string getReturnOrderNo()
 * @method self setReturnOrderNo(?string $v)
 * @method ?string getSalesOrderNo()
 * @method self setSalesOrderNo(?string $v)
 * @method ?string getCustomerCode()
 * @method self setCustomerCode(?string $v)
 * @method ?\DateTimeInterface getCreatedDate()
 * @method self setCreatedDate(?\DateTimeInterface $v)
 * @method ?string getStatus()
 * @method self setStatus(?string $v)
 * @method ?\DateTimeInterface getLastStatusChangeDate()
 * @method self setLastStatusChangeDate(?\DateTimeInterface $v)
 * @method ?string getTrackingNo()
 * @method self setTrackingNo(?string $v)
 * @method ReturnOrderItemStatusDto[]|null getOrderItems()
 * @method self setOrderItems(?array $v)
 */
class ReturnOrderStatusDto extends AbstractModel
{
    /** @var string */
    protected static $openAPIModelName = 'ReturnOrders.API.ReturnOrderStatusDto';

    /** @var array<string, string> */
    protected static $openAPITypes = [
        'returnOrderNo' => 'string',
        'salesOrderNo' => 'string',
        'customerCode' => 'string',
        'createdDate' => '\\DateTime',
        'status' => 'string',
        'lastStatusChangeDate' => '\\DateTime',
        'trackingNo' => 'string',
        'orderItems' => '\\BeLenka\\Ship8\\Model\\ReturnOrderItemStatusDto[]',
    ];

    /** @var array<string, string|null> */
    protected static $openAPIFormats = [
        'createdDate' => 'date-time',
        'lastStatusChangeDate' => 'date-time',
    ];

    public static function openAPITypes(): array
    {
        return self::$openAPITypes;
    }

    public static function openAPIFormats(): array
    {
        return self::$openAPIFormats;
    }
}
