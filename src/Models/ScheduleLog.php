<?php

declare(strict_types=1);

namespace Belovai\ScheduleLog\Models;

use Belovai\ScheduleLog\Enums\ScheduleLogStatus;
use Illuminate\Database\Eloquent\Model;

class ScheduleLog extends Model
{
    public $guarded = [];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
            'status' => ScheduleLogStatus::class,
        ];
    }
}
