<?php

namespace App\Console\Commands;

use App\Services\Tasks\EvaluationPostingService;
use Illuminate\Console\Command;

class PostDueEvaluations extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'evaluations:post-due {--year=} {--today=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Post due employee evaluation forms.';

    /**
     * Execute the console command.
     */
    public function handle(EvaluationPostingService $evaluationPostingService): int
    {
        $year = $this->option('year');
        $result = $evaluationPostingService->postDueEvaluations(
            filled($year) ? (int) $year : null,
            $this->option('today') ?: null
        );

        $this->info(sprintf(
            'Posted due evaluations. Updated: %d.',
            $result['updated']
        ));

        return self::SUCCESS;
    }
}
