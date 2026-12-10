<?php

namespace App\Console\Commands;

use App\Services\ElectionLifecycleService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('elections:finalize-expired')]
#[Description('Close elections at their scheduled end time and publish reconciled results')]
class FinalizeExpiredElections extends Command
{
    public function handle(ElectionLifecycleService $lifecycle, \App\Services\InAppNotificationService $notifications): int
    {
        $counts = $lifecycle->finalizeExpired($notifications);

        $this->info("Closed {$counts['closed']} expired election(s); published {$counts['published']} result set(s).");

        if ($counts['needs_review'] > 0) {
            $this->warn("{$counts['needs_review']} election(s) were closed but need administrator reconciliation before results can be published.");
        }

        return self::SUCCESS;
    }
}
