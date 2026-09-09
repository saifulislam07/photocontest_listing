<?php

namespace Tests\Feature\Telemetry;

use App\Jobs\WriteTelemetryRows;
use App\Models\ApiLog;
use App\Models\Contest;
use App\Models\ContestViewLog;
use App\Models\LinkViewLog;
use App\Support\TelemetryBuffer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/**
 * The write-path work from plan 9.1: sampling, buffering and retention.
 */
class TelemetryTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requests_are_logged_when_fully_sampled(): void
    {
        config(['telemetry.api_log.sample_rate' => 1.0]);

        $this->getJson('/api/v1/app-config')->assertOk();

        $this->assertDatabaseHas('api_logs', [
            'method' => 'GET',
            'path' => 'api/v1/app-config',
            'status_code' => 200,
        ]);
    }

    public function test_successful_requests_are_skipped_when_the_sample_rate_is_zero(): void
    {
        config(['telemetry.api_log.sample_rate' => 0.0]);

        $this->getJson('/api/v1/app-config')->assertOk();

        $this->assertSame(0, ApiLog::count());
    }

    public function test_errors_are_always_logged_regardless_of_sampling(): void
    {
        // The whole point of sampling: throw away the boring 200s, keep every
        // failure, because those are the rows anyone actually reads.
        config(['telemetry.api_log.sample_rate' => 0.0]);

        $this->getJson('/api/v1/contests/no-such-contest')->assertNotFound();

        $this->assertDatabaseHas('api_logs', ['status_code' => 404]);
    }

    public function test_logging_can_be_switched_off_entirely(): void
    {
        config(['telemetry.api_log.enabled' => false]);

        $this->getJson('/api/v1/contests/no-such-contest')->assertNotFound();

        $this->assertSame(0, ApiLog::count());
    }

    public function test_the_queue_driver_defers_the_write_instead_of_doing_it_inline(): void
    {
        config(['telemetry.buffer.driver' => 'queue']);
        Queue::fake();

        TelemetryBuffer::for('api_logs')->push([
            'method' => 'GET',
            'path' => 'api/v1/home',
            'status_code' => 200,
        ]);

        Queue::assertPushed(WriteTelemetryRows::class);
        $this->assertSame(0, ApiLog::count());
    }

    public function test_bulk_insert_stamps_timestamps_on_every_row(): void
    {
        $contest = Contest::factory()->published()->create();

        WriteTelemetryRows::insert('contest_view_logs', [
            ['contest_id' => $contest->id, 'user_id' => null, 'ip_address' => '10.0.0.1'],
            ['contest_id' => $contest->id, 'user_id' => null, 'ip_address' => '10.0.0.2'],
        ]);

        $this->assertSame(2, ContestViewLog::count());
        $this->assertNotNull(ContestViewLog::first()->created_at);
    }

    public function test_bulk_insert_of_nothing_is_a_no_op(): void
    {
        WriteTelemetryRows::insert('contest_view_logs', []);

        $this->assertSame(0, ContestViewLog::count());
    }

    public function test_a_broken_buffer_never_breaks_the_request(): void
    {
        // Telemetry is not worth a 500. An unknown table is the simplest way to
        // make the write fail.
        config(['telemetry.buffer.driver' => 'sync']);

        TelemetryBuffer::for('table_that_does_not_exist')->push(['a' => 1]);

        $this->assertTrue(true);
    }

    public function test_prune_deletes_only_rows_past_their_retention_window(): void
    {
        config([
            'telemetry.retention.api_logs_days' => 7,
            'telemetry.retention.contest_view_logs_days' => 90,
            'telemetry.retention.link_view_logs_days' => 180,
        ]);

        $contest = Contest::factory()->published()->create();

        ApiLog::create(['method' => 'GET', 'path' => 'old', 'created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)]);
        ApiLog::create(['method' => 'GET', 'path' => 'fresh', 'created_at' => now(), 'updated_at' => now()]);

        ContestViewLog::create(['contest_id' => $contest->id, 'created_at' => now()->subDays(120), 'updated_at' => now()->subDays(120)]);
        ContestViewLog::create(['contest_id' => $contest->id, 'created_at' => now(), 'updated_at' => now()]);

        LinkViewLog::create(['contest_id' => $contest->id, 'viewed_on' => today()->subDays(200)]);
        LinkViewLog::create(['contest_id' => $contest->id, 'viewed_on' => today()]);

        $this->artisan('telemetry:prune')->assertSuccessful();

        $this->assertSame(1, ApiLog::count());
        $this->assertSame('fresh', ApiLog::first()->path);
        $this->assertSame(1, ContestViewLog::count());
        $this->assertSame(1, LinkViewLog::count());
    }

    public function test_prune_dry_run_deletes_nothing(): void
    {
        ApiLog::create(['method' => 'GET', 'path' => 'old', 'created_at' => now()->subDays(30), 'updated_at' => now()->subDays(30)]);

        $this->artisan('telemetry:prune --dry-run')->assertSuccessful();

        $this->assertSame(1, ApiLog::count());
    }

    public function test_flush_is_a_no_op_when_the_buffer_is_not_redis_backed(): void
    {
        config(['telemetry.buffer.driver' => 'sync']);

        $this->artisan('telemetry:flush')->assertSuccessful();
    }
}
