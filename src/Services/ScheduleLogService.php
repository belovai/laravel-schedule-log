<?php

declare(strict_types=1);

namespace Belovai\ScheduleLog\Services;

use Belovai\ScheduleLog\Enums\ScheduleLogStatus;
use Belovai\ScheduleLog\Models\ScheduleLog;
use Illuminate\Console\Scheduling\Event;
use WeakMap;

class ScheduleLogService
{
    /** @var WeakMap<Event, array{id: int, started_at_ms: int}> */
    private WeakMap $pendingLogs;

    public function __construct()
    {
        $this->pendingLogs = new WeakMap();
    }

    public function recordStart(Event $task): void
    {
        $nowMs = (int)(microtime(true) * 1000);

        $log = ScheduleLog::query()->create([
            'mutex' => $task->mutexName(),
            'command' => $task->command ?? $task->getSummaryForDisplay(),
            'expression' => $task->getExpression(),
            'status' => ScheduleLogStatus::Running,
            'started_at' => now(),
            'started_at_ms' => $nowMs,
        ]);

        $this->pendingLogs[$task] = [
            'id' => $log->id,
            'started_at_ms' => $nowMs,
        ];
    }

    public function recordFinish(Event $task, float $runtime): void
    {
        $nowMs = (int)(microtime(true) * 1000);

        $resolved = $this->resolve($task);

        if ($resolved === null) {
            return;
        }

        ScheduleLog::query()->where('id', $resolved['id'])->update([
            'status' => !$task->exitCode ? ScheduleLogStatus::Success : ScheduleLogStatus::Failed,
            'exit_code' => $task->exitCode,
            'finished_at' => now(),
            'duration_ms' => $nowMs - $resolved['started_at_ms'],
            'output' => $this->captureOutput($task),
        ]);
    }

    public function recordFailure(Event $task, \Throwable $exception): void
    {
        $nowMs = (int)(microtime(true) * 1000);

        $resolved = $this->resolve($task);

        if ($resolved === null) {
            return;
        }

        ScheduleLog::query()->where('id', $resolved['id'])->update([
            'status' => ScheduleLogStatus::Error,
            'exit_code' => $task->exitCode,
            'finished_at' => now(),
            'duration_ms' => $nowMs - $resolved['started_at_ms'],
            'output' => $exception->getMessage(),
        ]);
    }

    /**
     * Resolve the pending log entry for the given task.
     *
     * Primary: WeakMap (same process, same object instance).
     * Fallback: DB lookup (background tasks, different process).
     *
     * @return array{id: int, started_at_ms: int}|null
     */
    private function resolve(Event $task): ?array
    {
        // Primary: in-memory lookup — O(1), guaranteed correct
        if (isset($this->pendingLogs[$task])) {
            $entry = $this->pendingLogs[$task];
            unset($this->pendingLogs[$task]);

            return $entry;
        }

        // Fallback: DB lookup — covers runInBackground (separate process)
        $log = ScheduleLog::query()
            ->where('mutex', $task->mutexName())
            ->where('status', ScheduleLogStatus::Running)
            ->latest('started_at_ms')
            ->first(['id', 'started_at_ms']);

        if ($log === null) {
            return null;
        }

        return [
            'id' => $log->id,
            'started_at_ms' => $log->started_at_ms,
        ];
    }

    private function captureOutput(Event $task): ?string
    {
        if ($task->output && $task->output !== '/dev/null' && is_file($task->output)) {
            $content = file_get_contents(
                filename: $task->output,
                length: 1_000_000, // 1MB
            );

            return $content !== false ? $content : null;
        }

        return null;
    }

}