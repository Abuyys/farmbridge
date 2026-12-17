<?php

namespace App\Console\Commands;

use App\Services\BiPihpsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SyncBiPihpsPrices extends Command
{
    protected $signature = 'pihps:sync
                            {--push : Kirim hasil tarikan PIHPS dari laptop ke server target (memakai PIHPS_PUSH_URL di .env atau --url)}
                            {--url= : URL dasar website server target, misal https://segaria.domcloud.dev}
                            {--token= : Token sinkronisasi (default memakai PIHPS_SYNC_TOKEN di .env)}
                            {--remote-only : Hanya kirim ke server target tanpa memperbarui database lokal}';

    protected $description = 'Sinkronkan referensi harga pangan langsung dari situs resmi PIHPS Bank Indonesia (bi.go.id) dan opsional push ke server remote';

    public function handle(BiPihpsService $biPihpsService): int
    {
        $fetched = $biPihpsService->fetchFromBankIndonesia();
        if (!($fetched['ok'] ?? false)) {
            $this->error($fetched['message'] ?? 'Sinkronisasi BI PIHPS gagal.');
            return self::FAILURE;
        }

        $items = $fetched['items'];

        if (!$this->option('remote-only')) {
            $localResult = $biPihpsService->applyPriceItems($items);
            if (!($localResult['ok'] ?? false)) {
                $this->error($localResult['message'] ?? 'Gagal menyimpan harga PIHPS ke database lokal.');
                return self::FAILURE;
            }
            $this->info('[Lokal] ' . $localResult['message']);
        }

        $shouldPush = $this->option('push') || !empty($this->option('url'));
        if ($shouldPush) {
            $targetUrl = rtrim((string) ($this->option('url') ?: config('services.pihps.push_url')), '/');
            $token = (string) ($this->option('token') ?: config('services.pihps.sync_token'));

            if ($targetUrl === '') {
                $this->error('URL target belum diisi. Tambahkan PIHPS_PUSH_URL di .env atau jalankan dengan --url=https://domain-anda');
                return self::FAILURE;
            }

            if ($token === '') {
                $this->error('Token sinkronisasi belum diisi. Tambahkan PIHPS_SYNC_TOKEN di .env atau jalankan dengan --token=...');
                return self::FAILURE;
            }

            $endpoint = $targetUrl . '/api/pihps/push';
            $payloadItems = array_map(fn (array $item) => [
                'name' => $item['name'],
                'unit' => $item['unit'],
                'price' => $item['price'],
                'date' => $item['date'],
            ], $items);

            $response = Http::timeout(20)
                ->acceptJson()
                ->withHeaders(['X-Pihps-Token' => $token])
                ->post($endpoint, ['items' => $payloadItems]);

            if (!$response->successful()) {
                $msg = $response->json('message') ?: ('HTTP ' . $response->status());
                $this->error("[Server] Gagal mengirim ke {$endpoint}: {$msg}");
                return self::FAILURE;
            }

            $this->info('[Server] ' . ($response->json('message') ?: 'Berhasil memperbarui harga PIHPS di server target.'));
        }

        return self::SUCCESS;
    }
}
