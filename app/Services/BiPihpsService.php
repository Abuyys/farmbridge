<?php

namespace App\Services;

use App\Models\Commodity;
use App\Models\PriceReference;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class BiPihpsService
{
    public const SOURCE_LABEL = 'PIHPS Bank Indonesia (bi.go.id)';
    public const MARKET_LOCATION = 'Rata-rata Nasional (Pasar Tradisional)';

    /**
     * Pemetaan nama baris resmi BI PIHPS ke komoditas SegaRia.
     * Menjaga sinkronisasi langsung dengan komoditas bawaan & komoditas strategis PIHPS.
     */
    private const COMMODITY_CATALOG = [
        'Cabai Merah Keriting' => [
            'name' => 'Cabai Merah Keriting',
            'unit' => 'kg',
            'aliases' => ['Cabai Merah Keriting'],
        ],
        'Bawang Merah Ukuran Sedang' => [
            'name' => 'Bawang Merah Brebes',
            'unit' => 'kg',
            'aliases' => ['Bawang Merah Brebes', 'Bawang Merah Ukuran Sedang', 'Bawang Merah'],
        ],
        'Cabai Merah Besar' => [
            'name' => 'Cabai Merah Besar',
            'unit' => 'kg',
            'aliases' => ['Cabai Merah Besar'],
        ],
        'Cabai Rawit Merah' => [
            'name' => 'Cabai Rawit Merah',
            'unit' => 'kg',
            'aliases' => ['Cabai Rawit Merah'],
        ],
        'Cabai Rawit Hijau' => [
            'name' => 'Cabai Rawit Hijau',
            'unit' => 'kg',
            'aliases' => ['Cabai Rawit Hijau'],
        ],
        'Bawang Putih Ukuran Sedang' => [
            'name' => 'Bawang Putih',
            'unit' => 'kg',
            'aliases' => ['Bawang Putih', 'Bawang Putih Ukuran Sedang'],
        ],
        'Beras' => [
            'name' => 'Beras',
            'unit' => 'kg',
            'aliases' => ['Beras'],
        ],
        'Beras Kualitas Medium I' => [
            'name' => 'Beras Medium',
            'unit' => 'kg',
            'aliases' => ['Beras Medium', 'Beras Kualitas Medium I'],
        ],
        'Beras Kualitas Super I' => [
            'name' => 'Beras Super',
            'unit' => 'kg',
            'aliases' => ['Beras Super', 'Beras Kualitas Super I'],
        ],
    ];

    /**
     * Sinkronisasi otomatis apabila hari ini belum ada data live PIHPS BI dan cooldown cache sudah habis.
     */
    public function syncIfStale(): ?array
    {
        if (app()->runningUnitTests()) {
            return null;
        }

        $today = now()->toDateString();
        $cacheKey = 'bi_pihps_auto_sync_' . $today;

        if (Cache::has($cacheKey)) {
            return null;
        }

        $hasFreshBiToday = PriceReference::where('source', self::SOURCE_LABEL)
            ->whereDate('recorded_at', '>=', now()->subDays(1)->toDateString())
            ->whereDate('updated_at', $today)
            ->exists();

        if ($hasFreshBiToday) {
            Cache::put($cacheKey, true, now()->addMinutes(30));
            return null;
        }

        Cache::put($cacheKey, true, now()->addMinutes(15));

        return $this->syncFromBankIndonesia();
    }

    /**
     * Ambil harga pangan terbaru langsung dari API resmi PIHPS Bank Indonesia (bi.go.id/hargapangan).
     */
    public function syncFromBankIndonesia(): array
    {
        $endpoint = config('services.pihps.endpoint');
        $referer = config('services.pihps.referer');
        $timeout = (int) config('services.pihps.timeout', 10);

        $startDate = now()->subDays(6)->toDateString();
        $endDate = now()->toDateString();

        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36',
                    'X-Requested-With' => 'XMLHttpRequest',
                    'Referer' => $referer,
                    'Accept' => 'application/json, text/javascript, */*; q=0.01',
                ])
                ->get($endpoint, [
                    'price_type_id' => 1,
                    'comcat_id' => '',
                    'province_id' => '',
                    'regency_id' => '',
                    'market_id' => '',
                    'tipe_laporan' => 1,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                ]);

            if (!$response->successful()) {
                return [
                    'ok' => false,
                    'synced' => 0,
                    'message' => 'Situs PIHPS Bank Indonesia mengembalikan status HTTP ' . $response->status() . '.',
                ];
            }

            $json = $response->json();
            $rows = is_array($json) ? ($json['data'] ?? []) : [];

            if (empty($rows) || !is_array($rows)) {
                return [
                    'ok' => false,
                    'synced' => 0,
                    'message' => 'Data harga PIHPS Bank Indonesia belum tersedia atau format berubah.',
                ];
            }

            $rowsByName = [];
            foreach ($rows as $row) {
                $rowName = trim((string) ($row['name'] ?? ''));
                if ($rowName !== '') {
                    $rowsByName[Str::lower($rowName)] = $row;
                }
            }

            $synced = 0;
            $latestIsoDate = $endDate;

            foreach (self::COMMODITY_CATALOG as $biName => $meta) {
                $biRow = $rowsByName[Str::lower($biName)] ?? null;
                if (!$biRow) {
                    continue;
                }

                $parsed = $this->extractLatestPrice($biRow);
                if (!$parsed || $parsed['price'] <= 0) {
                    continue;
                }

                $commodity = $this->findOrCreateCommodity($meta['name'], $meta['unit'], $meta['aliases']);
                $latestIsoDate = $parsed['date'];

                PriceReference::updateOrCreate(
                    [
                        'commodity_id' => $commodity->id,
                        'recorded_at' => $parsed['date'],
                        'source' => self::SOURCE_LABEL,
                    ],
                    [
                        'price' => $parsed['price'],
                        'market_location' => self::MARKET_LOCATION,
                    ]
                );

                $synced++;
            }

            if ($synced === 0) {
                return [
                    'ok' => false,
                    'synced' => 0,
                    'message' => 'Tidak ada baris harga komoditas yang valid dari respon PIHPS Bank Indonesia.',
                ];
            }

            Cache::put('bi_pihps_last_sync', [
                'synced_at' => now()->toIso8601String(),
                'data_date' => $latestIsoDate,
                'count' => $synced,
            ], now()->addHours(6));

            return [
                'ok' => true,
                'synced' => $synced,
                'date' => $latestIsoDate,
                'source' => self::SOURCE_LABEL,
                'message' => "Berhasil menyinkronkan {$synced} harga komoditas langsung dari situs resmi PIHPS Bank Indonesia (data per " . Carbon::parse($latestIsoDate)->format('d M Y') . ').',
            ];
        } catch (Throwable $e) {
            return [
                'ok' => false,
                'synced' => 0,
                'message' => 'Gagal terhubung ke situs PIHPS Bank Indonesia: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Ekstrak nilai harga paling mutakhir beserta tanggal (YYYY-MM-DD) dari satu baris PIHPS BI.
     */
    private function extractLatestPrice(array $row): ?array
    {
        $bestDate = null;
        $bestPrice = null;

        foreach ($row as $key => $rawValue) {
            if (!preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', (string) $key, $matches)) {
                continue;
            }

            $digitsOnly = preg_replace('/[^0-9]/', '', (string) $rawValue);
            if ($digitsOnly === '') {
                continue;
            }

            $numericPrice = (int) $digitsOnly;
            if ($numericPrice <= 0) {
                continue;
            }

            $isoDate = "{$matches[3]}-{$matches[2]}-{$matches[1]}";
            if ($bestDate === null || strcmp($isoDate, $bestDate) >= 0) {
                $bestDate = $isoDate;
                $bestPrice = $numericPrice;
            }
        }

        if ($bestDate === null || $bestPrice === null) {
            return null;
        }

        return ['date' => $bestDate, 'price' => $bestPrice];
    }

    /**
     * Cocokkan komoditas yang sudah ada di DB berdasarkan nama/alias atau buat komoditas baru.
     */
    private function findOrCreateCommodity(string $canonicalName, string $unit, array $aliases): Commodity
    {
        $lowerAliases = array_values(array_unique(array_map(fn ($a) => Str::lower(trim($a)), $aliases)));

        $existing = Commodity::whereIn(\DB::raw('LOWER(name)'), $lowerAliases)->first();
        if ($existing) {
            return $existing;
        }

        $baseSlug = Str::slug($canonicalName) ?: 'komoditas';
        $slug = $baseSlug;
        $counter = 1;
        while (Commodity::where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $counter++;
        }

        return Commodity::create([
            'name' => $canonicalName,
            'slug' => $slug,
            'unit' => $unit,
            'description' => 'Komoditas pangan strategis tersinkron dengan PIHPS Bank Indonesia.',
            'is_active' => true,
        ]);
    }
}
