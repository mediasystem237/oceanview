<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;

/** Which part of the extranet a user opened, to the hour. Feeds the tutorial checklist. */
class ExtranetVisit extends Model
{
    use Prunable;

    public const KEEP_DAYS = 90;

    public $timestamps = false;

    public function prunable(): Builder
    {
        return static::where('visited_on', '<', today()->subDays(self::KEEP_DAYS)->toDateString());
    }
}
