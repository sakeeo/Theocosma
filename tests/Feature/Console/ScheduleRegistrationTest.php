<?php

namespace Tests\Feature\Console;

use App\Jobs\GenerateSitemapJob;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Tests\TestCase;

class ScheduleRegistrationTest extends TestCase
{
    public function test_daily_backup_and_sitemap_schedules_are_registered(): void
    {
        $events = collect(app(Schedule::class)->events());

        $hasBackupClean = $events->contains(
            static fn (Event $event): bool => str_contains((string) $event->command, 'backup:clean')
        );
        $hasBackupRun = $events->contains(
            static fn (Event $event): bool => str_contains((string) $event->command, 'backup:run')
        );
        $hasSitemapJob = $events->contains(
            static fn (Event $event): bool => str_contains((string) $event->description, GenerateSitemapJob::class)
        );

        $this->assertTrue($hasBackupClean, 'Expected backup:clean to be scheduled.');
        $this->assertTrue($hasBackupRun, 'Expected backup:run to be scheduled.');
        $this->assertTrue($hasSitemapJob, 'Expected GenerateSitemapJob to be scheduled.');
    }
}
