<?php
/**
 * ReturnOrderStatusEnum
 *
 * @category Class
 * @package  BeLenka\Ship8\Model
 */

declare(strict_types=1);

namespace BeLenka\Ship8\Model;

/**
 * Values of `ReturnOrderStatusDto::status` and
 * `ReturnOrderItemStatusDto::lineStatus` returned by
 * GET /api/app/returnOrder/getReturns.
 *
 * Source: the schema descriptions in resources/swagger.json
 * ("Pending / Initiated / Processing / Completed / Cancelled" for the return
 * order, "Open / Returned / Cancelled" for a line). Ship8 does not document
 * what each value means; the line quantities are filled once the return
 * order is Completed.
 *
 * Note: Ship8 spells the cancelled state with double-l (UK), as for orders.
 */
final class ReturnOrderStatusEnum
{
    public const PENDING    = 'Pending';
    public const INITIATED  = 'Initiated';
    public const PROCESSING = 'Processing';
    public const COMPLETED  = 'Completed';
    public const CANCELLED  = 'Cancelled';

    /** @var string[] */
    public const ALL = [
        self::PENDING,
        self::INITIATED,
        self::PROCESSING,
        self::COMPLETED,
        self::CANCELLED,
    ];

    /**
     * Statuses that do not transition further — once a return order reaches
     * one of these, polling can stop.
     *
     * @var string[]
     */
    public const FINAL_STATES = [
        self::COMPLETED,
        self::CANCELLED,
    ];

    public const LINE_OPEN      = 'Open';
    public const LINE_RETURNED  = 'Returned';
    public const LINE_CANCELLED = 'Cancelled';

    /** @var string[] */
    public const LINE_ALL = [
        self::LINE_OPEN,
        self::LINE_RETURNED,
        self::LINE_CANCELLED,
    ];

    public static function isFinal(?string $status): bool
    {
        return $status !== null && in_array($status, self::FINAL_STATES, true);
    }

    public static function isValid(?string $status): bool
    {
        return $status !== null && in_array($status, self::ALL, true);
    }

    public static function isValidLineStatus(?string $lineStatus): bool
    {
        return $lineStatus !== null && in_array($lineStatus, self::LINE_ALL, true);
    }
}
