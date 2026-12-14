<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\EntryStatus;
use App\Models\Entry;
use Illuminate\Console\Command;

class PublishScheduledEntries extends Command
{
    protected $signature = 'cms:publish-scheduled';

    protected $description = 'Publish scheduled entries whose scheduled time has passed';

    public function handle(): int
    {
        $count = Entry::query()
            ->where('status', EntryStatus::Scheduled)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', now())
            ->update([
                'status' => EntryStatus::Published,
                'published_at' => now(),
                'scheduled_at' => null,
            ]);

        $this->info("Published {$count} scheduled entries.");

        return self::SUCCESS;
    }
}
