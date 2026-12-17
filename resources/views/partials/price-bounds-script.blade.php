@php
    $priceBoundsMap = collect($latestCommodityPrices ?? [])->mapWithKeys(function ($info) {
        $price = (float) ($info['price'] ?? 0);
        return [
            strtolower(trim((string) ($info['name'] ?? ''))) => [
                'name' => $info['name'] ?? '',
                'unit' => $info['unit'] ?? 'kg',
                'price' => $price,
                'min' => (int) ($info['min_price'] ?? round($price * 0.90)),
                'max' => (int) ($info['max_price'] ?? round($price * 1.10)),
            ],
        ];
    });
@endphp
<script>
    window.__SEGARIA_PRICE_BOUNDS__ = @json($priceBoundsMap);
    window.segaRiaGetPriceBounds = function (commodityName) {
        if (!commodityName) return null;
        const key = String(commodityName).trim().toLowerCase();
        return (window.__SEGARIA_PRICE_BOUNDS__ && window.__SEGARIA_PRICE_BOUNDS__[key]) || null;
    };
    window.segaRiaFormatRp = function (val) {
        return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
    };
</script>
