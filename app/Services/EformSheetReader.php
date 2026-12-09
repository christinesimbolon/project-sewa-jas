<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EformSheetReader
{
    /** Ambil data sewa dari Web App Apps Script yang dipakai e-form. */
    public function ambil(): array
    {
        if (app()->runningUnitTests()) {
            return ['rows' => collect(), 'cfg' => []];
        }

        $url = (string) config('sewajas.eform_api_url');
        if ($url === '') {
            throw new \RuntimeException('SEWAJAS_EFORM_API belum diisi di .env.');
        }

        $response = Http::timeout(60)
            ->withoutVerifying() // sertifikat CA lokal sering bermasalah di XAMPP Windows
            ->withOptions([
                'curl' => [CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4],
            ])
            ->acceptJson()
            ->asJson()
            ->post($url, [
                'action' => 'list',
                'pin' => (string) config('sewajas.eform_pin', '1234'),
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Web App e-form merespons HTTP '.$response->status());
        }

        $json = $response->json();
        if (! is_array($json)) {
            throw new \RuntimeException('Respons Web App bukan JSON.');
        }

        return [
            'rows' => collect(is_array($json['rows'] ?? null) ? $json['rows'] : []),
            'cfg' => is_array($json['cfg'] ?? null) ? $json['cfg'] : [],
        ];
    }
}
