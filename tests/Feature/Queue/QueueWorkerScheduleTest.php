<?php

namespace Tests\Feature\Queue;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use RuntimeException;
use Tests\AuditTestCase;
use Tests\Fixtures\Queue\FailingQueueProbeJob;
use Tests\Fixtures\Queue\QueueProbeJob;

class QueueWorkerScheduleTest extends AuditTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'database']);
        QueueProbeJob::$handled = 0;
    }

    public function test_scheduler_runs_a_bounded_database_worker_every_minute(): void
    {
        $worker = $this->scheduledWorker();

        $this->assertSame('* * * * *', $worker->expression);
        $this->assertTrue($worker->withoutOverlapping);
        $this->assertStringContainsString('queue:work database', $worker->command);
        $this->assertStringContainsString('--stop-when-empty', $worker->command);
        $this->assertSame(3, $this->workerOption($worker, 'tries'));
    }

    public function test_worker_limits_fit_inside_retry_after_and_the_overlap_lock(): void
    {
        $worker = $this->scheduledWorker();
        $timeout = $this->workerOption($worker, 'timeout');
        $maxTime = $this->workerOption($worker, 'max-time');

        $this->assertLessThan(60, $maxTime);
        $this->assertLessThan(config('queue.connections.database.retry_after'), $timeout);
        $this->assertLessThan($worker->expiresAt * 60, $maxTime + $timeout);
    }

    public function test_job_dispatched_inside_a_transaction_is_queued_only_after_commit(): void
    {
        DB::transaction(function () {
            QueueProbeJob::dispatch();

            $this->assertSame(0, DB::table('jobs')->count());
        });

        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_job_dispatched_inside_a_rolled_back_transaction_is_discarded(): void
    {
        try {
            DB::transaction(function () {
                QueueProbeJob::dispatch();

                throw new RuntimeException('rollback');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_sync_connection_also_waits_for_commit(): void
    {
        config(['queue.default' => 'sync']);

        DB::transaction(function () {
            QueueProbeJob::dispatch();

            $this->assertSame(0, QueueProbeJob::$handled);
        });

        $this->assertSame(1, QueueProbeJob::$handled);
    }

    public function test_worker_drains_the_queue_and_records_exhausted_jobs_as_failed(): void
    {
        Exceptions::fake();

        QueueProbeJob::dispatch();
        FailingQueueProbeJob::dispatch();

        Artisan::call('queue:work', [
            'connection' => 'database',
            '--stop-when-empty' => true,
            '--tries' => 3,
        ]);

        $this->assertSame(1, QueueProbeJob::$handled);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->assertSame(1, DB::table('failed_jobs')->count());
        $this->assertStringContainsString('FailingQueueProbeJob', DB::table('failed_jobs')->value('payload'));
        Exceptions::assertReported(RuntimeException::class);
    }

    private function scheduledWorker(): Event
    {
        $workers = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains((string) $event->command, 'queue:work'));

        $this->assertCount(1, $workers, 'Exactly one scheduled queue worker is expected.');

        return $workers->first();
    }

    private function workerOption(Event $worker, string $name): int
    {
        $this->assertMatchesRegularExpression("/--{$name}=(\\d+)/", $worker->command);
        preg_match("/--{$name}=(\\d+)/", $worker->command, $matches);

        return (int) $matches[1];
    }
}
