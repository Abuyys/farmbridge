<?php

namespace App\Console\Commands;

use App\Services\BiPihpsService;
use Illuminate\Console\Command;

class SyncBiPihpsPrices extends Command
{
    protected $signature = 'pihps:sync';

    protected $description = 'Sinkronkan referensi harga pangan langsung dari situs resmi PIHPS Bank Indonesia (bi.go.id)';

    public function handle(BiPihpsService $biPihpsService): int
    {
        $result = $biPihpsService->syncFromBankIndonesia();

        if (!($result['ok'] ?? false)) {
            $this->error($result['message'] ?? 'Sinkronisasi BI PIHPS gagal.');
            return self::FAILURE;
        }

        $this->info($result['message']);
        return self::SUCCESS;
    }
}
