<?php

declare(strict_types=1);

namespace Belovai\ScheduleLog;

use Belovai\ScheduleLog\Services\ScheduleLogService;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

final class ScheduleLogServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ScheduleLogService::class);
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        $this->registerListeners();
    }

    private function registerListeners(): void
    {
        $service = fn () => $this->app->make(ScheduleLogService::class);

        Event::listen(ScheduledTaskStarting::class, function (ScheduledTaskStarting $event) use ($service) {
            $service()->recordStart($event->task);
        });

        Event::listen(ScheduledTaskFinished::class, function (ScheduledTaskFinished $event) use ($service) {
            $service()->recordFinish($event->task, $event->runtime);
        });

        Event::listen(ScheduledTaskFailed::class, function (ScheduledTaskFailed $event) use ($service) {
            $service()->recordFailure($event->task, $event->exception);
        });
    }
}