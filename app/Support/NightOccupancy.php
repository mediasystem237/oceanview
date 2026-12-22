<?php

namespace App\Support;

use App\Models\BookingRequest;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * The single rule for "is this night sold?", shared by the extranet grid,
 * its totals and the public availability API.
 *
 * A stay from the 19th to the 22nd occupies the nights of the 19th, 20th and 21st:
 * the departure day is free again. Pending requests never take a night.
 */
final class NightOccupancy
{
    public static function covers(CarbonInterface $from, CarbonInterface $to, CarbonInterface $night): bool
    {
        return $night->greaterThanOrEqualTo($from->copy()->startOfDay()) && $night->lessThan($to->copy()->startOfDay());
    }

    /** First confirmed / in-house / checked-out stay covering the night. */
    public static function stayOn(CarbonInterface $night, Collection $bookings): ?BookingRequest
    {
        return $bookings->first(fn (BookingRequest $b) => in_array($b->status, BookingRequest::OCCUPIED_STATUSES, true)
            && self::covers($b->check_in, $b->check_out, $night));
    }

    public static function blockOn(CarbonInterface $night, Collection $blocks): mixed
    {
        return $blocks->first(fn ($block) => self::covers($block->start_date, $block->end_date, $night));
    }

    /** Sold or blocked: the night cannot be offered to anyone else. */
    public static function isTaken(CarbonInterface $night, Collection $bookings, Collection $blocks): bool
    {
        return self::stayOn($night, $bookings) !== null || self::blockOn($night, $blocks) !== null;
    }

    public static function pendingCount(CarbonInterface $night, Collection $bookings): int
    {
        return $bookings->filter(fn (BookingRequest $b) => $b->status === BookingRequest::STATUS_PENDING
            && self::covers($b->check_in, $b->check_out, $night))->count();
    }
}
