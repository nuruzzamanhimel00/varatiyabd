<?php

namespace App\Console\Commands;

use App\Models\EmailLog;
use App\Support\ActivityLogger;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('email-logs:prune {--days=90 : Keep this many days of email log}')]
#[Description('Delete email log rows older than the retention period (default 90 days)')]
class PruneEmailLogs extends Command
{
    public function handle(): int
    {
        $days = $this->option('days');

        if (! is_numeric($days) || (int) $days < 1) {
            $this->error('The retention period must be at least 1 day.');

            return self::INVALID;
        }

        $deleted = EmailLog::query()
            ->where('created_at', '<', now()->subDays((int) $days))
            ->delete();

        if ($deleted > 0) {
            ActivityLogger::log(null, 'email_logs.pruned', null, ['deleted' => $deleted, 'days' => (int) $days]);
        }

        $this->info("Pruned {$deleted} email log row(s) older than {$days} day(s).");

        return self::SUCCESS;
    }
}
