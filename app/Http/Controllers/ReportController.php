<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\NumberDispute;
use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportSubmittedNotification;
use App\Rules\PhoneNumber;
use App\Support\Phone;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function index()
    {
        return redirect()->route('dashboard');
    }

    public function history(Request $request)
    {
        $status = $request->query('status');

        if (! is_string($status) || ! array_key_exists($status, Report::STATUS_LABELS)) {
            $status = null;
        }

        $reports = Report::with('category')
            ->where('user_id', auth()->id())
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $counts = Report::where('user_id', auth()->id())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $disputeStatus = $request->query('dispute_status');

        if (! is_string($disputeStatus) || ! array_key_exists($disputeStatus, NumberDispute::STATUS_LABELS)) {
            $disputeStatus = null;
        }

        $disputes = NumberDispute::where('user_id', auth()->id())
            ->when($disputeStatus, fn ($query) => $query->where('status', $disputeStatus))
            ->latest()
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'dispute_page')
            ->withQueryString()
            ->fragment('riwayat-sanggahan');

        $disputeCounts = NumberDispute::where('user_id', auth()->id())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('reports.history', compact(
            'reports',
            'status',
            'counts',
            'disputes',
            'disputeStatus',
            'disputeCounts',
        ));
    }

    public function create()
    {
        $categories = Category::active()->orderBy('name')->get();

        return view('reports.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules(evidenceRequired: true), $this->messages());

        $path = $request->file('evidence_file')->store('evidences', 'local');

        $report = Report::create([
            'user_id'        => auth()->id(),
            'category_id'    => $validated['category_id'],
            'reported_type'  => 'phone',
            'reported_value' => Phone::normalize($validated['reported_value']),
            'chronology'     => $validated['chronology'],
            'evidence_file'  => $path,
            'status'         => 'pending',
        ]);

        $verifiers = User::whereHas('role', fn($q) => $q->where('name', 'Verifier'))->get();
        if ($verifiers->isNotEmpty()) {
            Notification::send($verifiers, new ReportSubmittedNotification($report, false));
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Laporan berhasil dikirim dan menunggu pemeriksaan.');
    }

    public function show(string $id)
    {
        $report = $this->ownedReport($id, ['category']);

        return view('reports.show', compact('report'));
    }

    public function evidence(string $id)
    {
        $report = $this->ownedReport($id);

        abort_unless(
            $report->evidence_file && Storage::disk('local')->exists($report->evidence_file),
            404,
            'File bukti tidak ditemukan.'
        );

        return Storage::disk('local')->response($report->evidence_file);
    }

    public function edit(string $id)
    {
        $report = $this->ownedReport($id, ['category']);

        $this->ensureRevisable($report);

        $categories = Category::active()
            ->orWhere('id', $report->category_id)
            ->orderBy('name')
            ->get();

        return view('reports.edit', compact('report', 'categories'));
    }

    public function update(Request $request, string $id)
    {
        $report = $this->ownedReport($id);

        $this->ensureRevisable($report);

        $validated = $request->validate($this->rules(evidenceRequired: false, currentCategoryId: $report->category_id), $this->messages());

        $oldFile = $report->evidence_file;
        $newFile = null;

        if ($request->hasFile('evidence_file')) {
            $newFile = $request->file('evidence_file')->store('evidences', 'local');
        }

        $report->update([
            'category_id'    => $validated['category_id'],
            'reported_value' => Phone::normalize($validated['reported_value']),
            'chronology'     => $validated['chronology'],
            'evidence_file'  => $newFile ?? $oldFile,
            'status'         => 'pending',
        ]);

        // File lama dihapus setelah data baru berhasil tersimpan
        if ($newFile && $oldFile) {
            Storage::disk('local')->delete($oldFile);
        }

        $verifiers = User::whereHas('role', fn($q) => $q->where('name', 'Verifier'))->get();
        if ($verifiers->isNotEmpty()) {
            Notification::send($verifiers, new ReportSubmittedNotification($report, true));
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Perbaikan laporan berhasil dikirim dan menunggu pemeriksaan ulang.');
    }

    private function ownedReport(string $id, array $with = []): Report
    {
        $report = Report::with($with)->findOrFail($id);

        abort_if($report->user_id !== auth()->id(), 403, 'Akses ditolak.');

        return $report;
    }

    private function ensureRevisable(Report $report): void
    {
        abort_if(
            $report->status !== 'need_revision',
            403,
            'Laporan ini tidak sedang diminta untuk direvisi.'
        );
    }

    private function rules(bool $evidenceRequired, ?int $currentCategoryId = null): array
    {
        $availableCategory = Rule::exists(Category::class, 'id')->where(function (Builder $query) use ($currentCategoryId) {
            $query->where('is_active', true);

            // Laporan yang direvisi boleh mempertahankan kategori lamanya.
            if ($currentCategoryId !== null) {
                $query->orWhere('id', $currentCategoryId);
            }
        });

        return [
            'reported_value' => ['required', 'string', 'max:30', new PhoneNumber],
            'category_id'    => ['bail', 'required', 'integer', $availableCategory],
            'chronology'     => 'required|string|max:5000',
            'evidence_file'  => ($evidenceRequired ? 'required' : 'nullable')
                                . '|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];
    }

    private function messages(): array
    {
        return [
            'reported_value.required' => 'Nomor telepon wajib diisi.',
            'reported_value.max'      => 'Nomor telepon terlalu panjang.',
            'category_id.required'    => 'Pilih kategori laporan.',
            'category_id.integer'     => 'Kategori yang dipilih tidak valid.',
            'category_id.exists'      => 'Kategori yang dipilih sudah tidak tersedia.',
            'chronology.required'     => 'Kronologi kejadian wajib diisi.',
            'chronology.max'          => 'Kronologi maksimal 5000 karakter.',
            'evidence_file.required'  => 'Bukti pendukung wajib diunggah.',
            'evidence_file.file'      => 'Bukti harus berupa file.',
            'evidence_file.uploaded'  => 'Bukti gagal diunggah. Pastikan ukuran maksimal 2 MB.',
            'evidence_file.mimes'     => 'Bukti harus berupa file JPG, PNG, atau PDF.',
            'evidence_file.max'       => 'Ukuran bukti maksimal 2 MB.',
        ];
    }
}