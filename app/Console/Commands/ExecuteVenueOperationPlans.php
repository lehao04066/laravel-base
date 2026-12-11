<?php

namespace App\Console\Commands;

use App\Services\VenueOperationService;
use Illuminate\Console\Command;

class ExecuteVenueOperationPlans extends Command
{
    protected $signature = 'venues:execute-operation-plans';

    protected $description = 'Thực thi các kế hoạch ngưng hoặc xoá sân đến hạn';

    public function handle(VenueOperationService $operationService): int
    {
        $executed = $operationService->executeDuePlans();
        $this->info("Đã thực thi {$executed} kế hoạch vận hành sân.");

        return self::SUCCESS;
    }
}
