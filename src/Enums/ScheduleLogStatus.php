<?php

declare(strict_types=1);

namespace Belovai\ScheduleLog\Enums;

enum ScheduleLogStatus: string
{
    case Running = 'running';
    case Success = 'success';
    case Failed = 'failed';
    case Error = 'error';
}
