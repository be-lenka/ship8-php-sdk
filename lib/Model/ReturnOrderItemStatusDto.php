<?php
/**
 * ReturnOrderItemStatusDto
 *
 * @category Class
 * @package  BeLenka\Ship8\Model
 */

namespace BeLenka\Ship8\Model;

/**
 * Line of ReturnOrderStatusDto (GET /api/app/returnOrder/getReturns).
 *
 * `itemQty` is the quantity to return. `qtyReturned` and the condition split
 * (sellableExcellentQty, sellableMediumQty, nonSellableDamagedQty) stay null
 * until the return order is Completed. `lineStatus` is one of
 * ReturnOrderStatusEnum::LINE_*.
 *
 * @method ?string getItemNo()
 * @method self setItemNo(?string $v)
 * @method ?string getItemUpc()
 * @method self setItemUpc(?string $v)
 * @method ?float getItemQty()
 * @method self setItemQty(?float $v)
 * @method ?float getQtyReturned()
 * @method self setQtyReturned(?float $v)
 * @method ?float getSellableExcellentQty()
 * @method self setSellableExcellentQty(?float $v)
 * @method ?float getSellableMediumQty()
 * @method self setSellableMediumQty(?float $v)
 * @method ?float getNonSellableDamagedQty()
 * @method self setNonSellableDamagedQty(?float $v)
 * @method ?string getLineStatus()
 * @method self setLineStatus(?string $v)
 */
class ReturnOrderItemStatusDto extends AbstractModel
{
    /** @var string */
    protected static $openAPIModelName = 'ReturnOrders.API.ReturnOrderItemStatusDto';

    /** @var array<string, string> */
    protected static $openAPITypes = [
        'itemNo' => 'string',
        'itemUpc' => 'string',
        'itemQty' => 'float',
        'qtyReturned' => 'float',
        'sellableExcellentQty' => 'float',
        'sellableMediumQty' => 'float',
        'nonSellableDamagedQty' => 'float',
        'lineStatus' => 'string',
    ];

    /** @var array<string, string|null> */
    protected static $openAPIFormats = [
        'itemQty' => 'double',
        'qtyReturned' => 'double',
        'sellableExcellentQty' => 'double',
        'sellableMediumQty' => 'double',
        'nonSellableDamagedQty' => 'double',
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
