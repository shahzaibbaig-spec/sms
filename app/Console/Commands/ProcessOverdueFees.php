<?php

namespace App\Console\Commands;

use App\Support\OverdueFeeProcessor;
use Illuminate\Console\Command;

class ProcessOverdueFees extends Command
{
    protected $signature = 'fees:process-overdue';

    protected $description = 'Mark overdue fee invoices and notify accounts users';

    public function handle(OverdueFeeProcessor $processor): int
    {
        $processed = $processor->process();

        $this->info(sprintf('Processed %d overdue invoice(s).', $processed->count()));

        return self::SUCCESS;
    }
}
