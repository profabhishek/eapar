<?php

namespace App\Http\Controllers\Super;

use App\Http\Controllers\Controller;
use App\Models\Apar;
use App\Models\AuditLog;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function index(Request $request): View
    {
        $f = $request->validate([
            'action' => ['nullable', 'string', 'max:60', 'regex:/^[a-z_.]+$/'],
            'user' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);
        $logs = AuditLog::with('user')
            ->when($f['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', addcslashes($a, '%_\\').'%'))
            ->when($f['user'] ?? null, fn ($q, $u) => $q->whereHas('user', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', '%'.addcslashes($u, '%_\\').'%')->orWhere('employee_code', $u))))
            ->when($f['from'] ?? null, fn ($q, $d) => $q->where('created_at', '>=', $d.' 00:00:00'))
            ->when($f['to'] ?? null, fn ($q, $d) => $q->where('created_at', '<=', $d.' 23:59:59'))
            ->orderByDesc('id')->paginate(100)->withQueryString();

        $actions = AuditLog::query()->distinct()->orderBy('action')->pluck('action');

        return view('super.audit', compact('logs', 'f', 'actions'));
    }

    /** Check whether a PDF someone holds is exactly the archived APAR (SHA-256 comparison). */
    public function verifyForm(): View
    {
        return view('super.verify');
    }

    public function verify(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'max:10240', 'mimes:pdf']]);
        $hash = hash_file('sha256', $request->file('file')->getRealPath());
        $apar = Apar::with(['employee', 'cycle'])->where('pdf_sha256', $hash)->first();
        Audit::log('pdf.verified', $apar ? "PDF verified as genuine: APAR of {$apar->employee->name} {$apar->cycle->name}" : 'PDF verification failed (no match)', $apar);

        return back()->with('verify', $apar
            ? ['ok' => true, 'text' => "Genuine. This is the archived APAR {$apar->cycle->name} of {$apar->employee->name} ({$apar->employee->employee_code}), finalised on ".$apar->finalised_at->format('d M Y H:i').'.']
            : ['ok' => false, 'text' => 'No match. This file is not an unaltered copy of any APAR PDF in the archive.']);
    }
}
