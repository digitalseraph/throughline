<?php

namespace Tests\Feature\Jobs;

use App\Jobs\EmbedJob;
use App\Jobs\FetchJobSource;
use App\Models\CanonicalJob;
use App\Models\JobSource;
use App\Services\Jobs\DriverRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class FetchJobSourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_upserts_canonical_jobs_and_dispatches_embed(): void
    {
        Queue::fake();
        $fixture = file_get_contents(base_path('tests/Fixtures/drivers/greenhouse/stripe-happy.json'));
        Http::fake(['boards-api.greenhouse.io/*' => Http::response(json_decode($fixture, true))]);

        $source = JobSource::factory()->create(['source_type' => 'greenhouse', 'identifier' => 'stripe']);

        (new FetchJobSource($source->id))->handle(app(DriverRegistry::class));

        $this->assertGreaterThan(0, CanonicalJob::count());
        $source->refresh();
        $this->assertNotNull($source->last_fetched_at);
        $this->assertNull($source->last_error);
        Queue::assertPushed(EmbedJob::class);
    }

    public function test_upstream_failure_updates_last_error_and_tracks_consecutive(): void
    {
        Http::fake(['boards-api.greenhouse.io/*' => Http::response('Gone', 410)]);
        $source = JobSource::factory()->create([
            'source_type' => 'greenhouse',
            'identifier' => 'dead',
            'consecutive_failures' => 2,
        ]);

        (new FetchJobSource($source->id))->handle(app(DriverRegistry::class));

        $source->refresh();
        $this->assertNotNull($source->last_error);
        $this->assertSame(3, $source->consecutive_failures);
        $this->assertFalse($source->is_enabled, 'auto-pause after 3 consecutive failures');
    }

    public function test_only_one_fetch_per_source_is_queued_at_a_time(): void
    {
        Queue::fake();
        $source = JobSource::factory()->create();
        $other = JobSource::factory()->create();

        // The ingestion tick runs every minute; a fetch still queued or running
        // must not be dispatched again for the same source.
        FetchJobSource::dispatch($source->id);
        FetchJobSource::dispatch($source->id);
        FetchJobSource::dispatch($other->id);

        Queue::assertPushedTimes(FetchJobSource::class, 2);
        Queue::assertPushed(FetchJobSource::class, fn ($job) => $job->jobSourceId === $source->id);
        Queue::assertPushed(FetchJobSource::class, fn ($job) => $job->jobSourceId === $other->id);
    }

    public function test_unique_lock_is_released_after_a_fetch_runs(): void
    {
        // phpunit.xml uses the sync queue, so each dispatch runs to completion
        // and must release the lock for the next one.
        Http::fake(['boards-api.greenhouse.io/*' => Http::response(['jobs' => []])]);
        $source = JobSource::factory()->create(['source_type' => 'greenhouse', 'identifier' => 'stripe']);

        FetchJobSource::dispatch($source->id);
        FetchJobSource::dispatch($source->id);

        Http::assertSentCount(2);
    }

    public function test_existing_jobs_get_last_seen_refreshed_not_duplicated(): void
    {
        Queue::fake();
        $fixture = file_get_contents(base_path('tests/Fixtures/drivers/greenhouse/stripe-happy.json'));
        Http::fake(['boards-api.greenhouse.io/*' => Http::response(json_decode($fixture, true))]);

        $source = JobSource::factory()->create(['source_type' => 'greenhouse', 'identifier' => 'stripe']);

        (new FetchJobSource($source->id))->handle(app(DriverRegistry::class));
        $initialRowCount = CanonicalJob::count();
        $pushesAfterFirst = count(Queue::pushed(EmbedJob::class));

        (new FetchJobSource($source->id))->handle(app(DriverRegistry::class));

        $this->assertSame($initialRowCount, CanonicalJob::count(), 'idempotent upsert on (source, source_id)');
        $this->assertSame($pushesAfterFirst, count(Queue::pushed(EmbedJob::class)), 'EmbedJob not re-dispatched for unchanged rows');
    }
}
