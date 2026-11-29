<?php

namespace App\Console\Commands;

use App\Services\RecurringRunner;
use Illuminate\Console\Command;

class RunRecurring extends Command
{
    protected $signature = 'recurring:run';

    protected $description = 'Buat transaksi dari jadwal berulang yang sudah jatuh tempo';

    public function handle(RecurringRunner $runner): int
    {
        $count = $runner->run();
        $this->info("{$count} transaksi berulang dibuat.");

        return self::SUCCESS;
    }
}
