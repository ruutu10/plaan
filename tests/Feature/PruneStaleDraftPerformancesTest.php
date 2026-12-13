<?php

namespace Tests\Feature;

use App\Enums\PerformanceStatus;
use App\Models\Format;
use App\Models\Performance;
use Carbon\CarbonImmutable;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PruneStaleDraftPerformancesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        CarbonImmutable::setTestNow('2026-09-01 12:00:00');
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    /**
     * A performance of the given standing dated the given number of days ago —
     * negative for a night still to come.
     */
    private function performance(PerformanceStatus $status, int $daysAgo): Performance
    {
        return Performance::factory()
            ->for(Format::factory())
            ->create([
                'status' => $status,
                'date' => now()->subDays($daysAgo),
            ]);
    }

    public function test_it_soft_deletes_a_draft_more_than_a_week_past_its_date(): void
    {
        $stale = $this->performance(PerformanceStatus::Draft, daysAgo: 8);

        $this->artisan('performances:prune-drafts')->assertSuccessful();

        $this->assertSoftDeleted($stale);
    }

    public function test_it_leaves_a_draft_less_than_a_week_past_its_date(): void
    {
        $recent = $this->performance(PerformanceStatus::Draft, daysAgo: 6);

        $this->artisan('performances:prune-drafts')->assertSuccessful();

        $this->assertNotSoftDeleted($recent);
    }

    public function test_it_leaves_a_draft_still_to_come(): void
    {
        $upcoming = $this->performance(PerformanceStatus::Draft, daysAgo: -14);

        $this->artisan('performances:prune-drafts')->assertSuccessful();

        $this->assertNotSoftDeleted($upcoming);
    }

    public function test_it_leaves_confirmed_performances_alone_however_old(): void
    {
        $upcoming = $this->performance(PerformanceStatus::Upcoming, daysAgo: 30);
        $archived = $this->performance(PerformanceStatus::Archived, daysAgo: 30);

        $this->artisan('performances:prune-drafts')->assertSuccessful();

        $this->assertNotSoftDeleted($upcoming);
        $this->assertNotSoftDeleted($archived);
    }

    public function test_it_leaves_the_stand_in_performance_alone(): void
    {
        $placeholder = Performance::placeholder();
        $placeholder->update(['status' => PerformanceStatus::Draft, 'date' => now()->subYears(1)]);

        $this->artisan('performances:prune-drafts')->assertSuccessful();

        $this->assertNotSoftDeleted($placeholder);
    }

    public function test_the_age_is_configurable(): void
    {
        $recent = $this->performance(PerformanceStatus::Draft, daysAgo: 3);

        $this->artisan('performances:prune-drafts', ['--days' => 2])->assertSuccessful();

        $this->assertSoftDeleted($recent);
    }

    public function test_a_dry_run_names_the_draft_without_deleting_it(): void
    {
        $stale = $this->performance(PerformanceStatus::Draft, daysAgo: 8);

        $this->artisan('performances:prune-drafts', ['--dry-run' => true])
            ->expectsOutputToContain($stale->displayName())
            ->assertSuccessful();

        $this->assertNotSoftDeleted($stale);
    }

    public function test_the_command_is_scheduled_to_run_daily(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain('performances:prune-drafts')
            ->assertSuccessful();

        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => str_contains((string) $event->command, 'performances:prune-drafts'));

        $this->assertNotNull($event);
        $this->assertSame('0 0 * * *', $event->expression);
    }
}
