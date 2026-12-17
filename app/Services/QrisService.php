<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QrisService
{
    /**
     * Ubah payload QRIS statis menjadi QRIS Dinamis EMVCo dengan nominal checkout terkunci (Tag 01=12, Tag 54=nominal, CRC16 Tag 63).
     */
    public function generateDynamicPayload(float $amount, ?string $basePayload = null): string
    {
        $raw = trim((string) ($basePayload ?: config('services.qris.base_payload')));
        $entries = $this->parseTlvList($raw);

        $nominalInt = max(1, (int) round($amount));
        $nominalStr = (string) $nominalInt;

        $ordered = [];
        $insertedAmount = false;

        foreach ($entries as $entry) {
            $tagId = $entry['tag'];
            $value = $entry['value'];

            if ($tagId === '63' || $tagId === '54') {
                continue;
            }

            if ($tagId === '01') {
                $value = '12'; // 12 = Dynamic QRIS (nominal terkunci)
            }

            $ordered[] = ['tag' => $tagId, 'value' => $value];

            if ($tagId === '53') {
                $ordered[] = ['tag' => '54', 'value' => $nominalStr];
                $insertedAmount = true;
            }
        }

        if (!$insertedAmount) {
            $ordered[] = ['tag' => '54', 'value' => $nominalStr];
        }

        $body = '';
        foreach ($ordered as $entry) {
            $len = str_pad((string) strlen($entry['value']), 2, '0', STR_PAD_LEFT);
            $body .= $entry['tag'] . $len . $entry['value'];
        }

        $payloadToSign = $body . '6304';

        return $payloadToSign . $this->crc16CcittFalse($payloadToSign);
    }

    /**
     * Render string QRIS dinamis menjadi Data URI SVG tajam (tanpa bergantung pada ekstensi GD atau layanan eksternal).
     */
    public function generateQrDataUri(string $payload): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'quietzoneSize' => 2,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * Ambil ringkasan informasi merchant dari payload QRIS dasar.
     */
    public function getMerchantInfo(?string $basePayload = null): array
    {
        $raw = trim((string) ($basePayload ?: config('services.qris.base_payload')));
        $tags = $this->parseTlvMap($raw);

        $nmid = config('services.qris.nmid', 'ID1026495860391');
        if (!empty($tags['51'])) {
            $sub51 = $this->parseTlvMap($tags['51']);
            if (!empty($sub51['02'])) {
                $nmid = $sub51['02'];
            }
        }

        return [
            'merchant_name' => $tags['59'] ?? config('services.qris.merchant_name', 'SegaRia'),
            'merchant_city' => $tags['60'] ?? 'INDONESIA',
            'nmid' => $nmid,
        ];
    }

    /**
     * Parse top-level EMVCo TLV tags menjadi daftar berurutan [['tag' => '00', 'value' => '01'], ...].
     */
    public function parseTlvList(string $payload): array
    {
        $entries = [];
        $offset = 0;
        $total = strlen($payload);

        while ($offset + 4 <= $total) {
            $tagId = substr($payload, $offset, 2);
            $lenStr = substr($payload, $offset + 2, 2);
            if (!ctype_digit($lenStr)) {
                break;
            }
            $len = (int) $lenStr;
            if ($offset + 4 + $len > $total) {
                break;
            }
            $entries[] = [
                'tag' => $tagId,
                'value' => substr($payload, $offset + 4, $len),
            ];
            $offset += 4 + $len;
        }

        return $entries;
    }

    /**
     * Parse top-level EMVCo TLV tags ke peta associative (dengan kunci selalu dipad string 2 digit saat lookup).
     */
    public function parseTlvMap(string $payload): array
    {
        $map = [];
        foreach ($this->parseTlvList($payload) as $entry) {
            $map[(string) $entry['tag']] = $entry['value'];
        }

        return $map;
    }

    /**
     * Hitung CRC16-CCITT (False: polynomial 0x1021, initial value 0xFFFF) sesuai standar EMVCo QRIS.
     */
    public function crc16CcittFalse(string $input): string
    {
        $crc = 0xFFFF;
        $length = strlen($input);

        for ($c = 0; $c < $length; $c++) {
            $crc ^= ord($input[$c]) << 8;
            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
