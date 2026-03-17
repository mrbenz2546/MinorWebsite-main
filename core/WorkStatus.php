<?php
/**
 * WorkStatus — Constants for work table status values.
 * Priority — Constants + ORDER BY SQL for priority sorting.
 *
 * Use these instead of magic strings throughout the codebase.
 */

final class WorkStatus
{
    const PLANNED = 'planned';
    const ACTIVE  = 'active';
    const DONE    = 'done';

    /** All valid statuses — use for validation */
    const ALL = [self::PLANNED, self::ACTIVE, self::DONE];
}

final class Priority
{
    const CRITICAL = 'critical';
    const HIGH     = 'high';
    const NORMAL   = 'normal';
    const LOW      = 'low';

    /** All valid priorities — use for validation */
    const ALL = [self::CRITICAL, self::HIGH, self::NORMAL, self::LOW];

    /** Standard ORDER BY expression for priority sorting */
    const ORDER_SQL = "FIELD(priority,'critical','high','normal','low')";
}
