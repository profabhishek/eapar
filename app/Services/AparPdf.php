<?php

namespace App\Services;

use App\Models\Apar;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * Builds the final APAR PDF and stores it on the private disk (never publicly reachable).
 * The SHA-256 of the file is kept in the database so any copy can later be verified.
 */
class AparPdf
{
    /** @return array{0:string,1:string} [path on local disk, sha256] */
    public function generate(Apar $apar): array
    {
        $apar->loadMissing(['cycle', 'employee', 'reportingOfficer.designation', 'reviewingOfficer.designation', 'representation']);

        $bytes = Pdf::loadView('pdf.apar', ['apar' => $apar])
            ->setPaper('a4')
            ->setOption(['isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false])
            ->output();

        $cycle = preg_replace('/[^A-Za-z0-9_-]/', '_', $apar->cycle->name);
        $code = preg_replace('/[^A-Za-z0-9_-]/', '_', $apar->employee->employee_code);
        $path = "apar-pdfs/{$cycle}/{$code}_{$apar->reference}.pdf";

        Storage::disk('local')->put($path, $bytes);

        return [$path, hash('sha256', $bytes)];
    }
}
