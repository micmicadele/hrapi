<?php

namespace App\Console\Commands;

use App\Http\Controllers\Tasks\CalamityFundCtrl;
use Illuminate\Console\Command;

class ProcessCalamityFundEnrollmentApprovals extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cfd:process-overdue-enrollment-approvals';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Forward or approve overdue calamity fund enrollment approvals.';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $processed = app(CalamityFundCtrl::class)->processOverdueEnrollmentApprovals(true);

        $this->info(sprintf(
            'Processed calamity fund enrollment approvals. Forwarded: %d. Approved: %d.',
            $processed['forwarded'],
            $processed['approved']
        ));

        return self::SUCCESS;
    }
}
