<?php

namespace App\Services;

use Illuminate\Http\RedirectResponse;

trait SinkronOtomatis
{
    /** Jalankan sinkron DB → Spreadsheet setelah aksi admin, tanpa mengganggu aksi utama. */
    protected function sinkronKeSheet(EformSheetWriter $writer, string $pesanSukses): RedirectResponse
    {
        try {
            $writer->sinkron();
        } catch (\Throwable $e) {
            return back()
                ->with('sukses', $pesanSukses)
                ->with('error', 'Gagal sinkron otomatis ke spreadsheet: '.$e->getMessage());
        }

        return back()->with('sukses', $pesanSukses.' Data tersinkron ke spreadsheet.');
    }
}
