<?php

namespace App\Http\Controllers;

use App\Models\BacklogWave;
use App\Services\BacklogWave\BacklogWaveExportService;
use App\Services\BacklogWave\BacklogWaveImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\File;

class BacklogWaveController extends Controller
{
    public function __construct(
        private BacklogWaveImportService $importService,
        private BacklogWaveExportService $exportService,
    ) {}

    public function index(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        return view('administration.backlog-waves.index', [
            'rows' => $this->filteredQuery($request)->paginate(50)->withQueryString(),
            'filters' => $request->only('q', 'warehouse_id'),
            'warehouses' => $this->backlogQuery()->allocated()->distinct()->whereNotNull('warehouse_id')->orderBy('warehouse_id')->pluck('warehouse_id'),
            'allocatedCount' => $this->backlogQuery()->allocated()->count(),
            'statusCounts' => $this->backlogQuery()
                ->selectRaw('wave_status, COUNT(*) as total')
                ->whereNotNull('wave_status')
                ->groupBy('wave_status')
                ->orderBy('wave_status')
                ->pluck('total', 'wave_status'),
            'lastUpdatedAt' => BacklogWave::query()->max('updated_at'),
            'cutoffDate' => today(),
        ]);
    }

    public function import(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $request->validate([
            'file' => ['required', File::types(['xlsx', 'csv', 'txt'])->max('20mb')],
        ]);

        $result = $this->importService->import($request->file('file'));

        return redirect()
            ->route('administration.backlog-waves.index')
            ->with('success', "Wave import completed. {$result['created']} created, {$result['updated']} updated, {$result['allocated']} allocated, {$result['skipped']} skipped.");
    }

    public function export(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $path = $this->exportService->export($this->filteredQuery($request)->get());

        return response()->download(
            $path,
            'backlog-wave-order-'.now()->format('Ymd-His').'.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function print(Request $request)
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        return view('administration.backlog-waves.print', [
            'waves' => $this->filteredQuery($request)->get(),
            'filters' => $request->only('q', 'warehouse_id'),
            'printedAt' => now(),
        ]);
    }

    public function savePicker(Request $request, BacklogWave $backlogWave)
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $data = $request->validate([
            'picker_name' => ['nullable', 'string', 'max:255'],
        ]);

        $pickerName = trim((string) ($data['picker_name'] ?? ''));
        $backlogWave->update(['picker_name' => $pickerName === '' ? null : $pickerName]);

        return response()->json([
            'saved' => true,
            'picker_name' => $backlogWave->picker_name,
        ]);
    }

    public function clear()
    {
        if ($redirect = $this->ensureAdmin()) {
            return $redirect;
        }

        $deleted = BacklogWave::query()->delete();

        return redirect()
            ->route('administration.backlog-waves.index')
            ->with('success', "Backlog wave data cleared. {$deleted} row(s) removed.");
    }

    private function backlogQuery()
    {
        return BacklogWave::query()->whereDate('add_time', '<', today());
    }

    private function filteredQuery(Request $request)
    {
        $query = $this->backlogQuery()
            ->allocated()
            ->orderByRaw('CASE WHEN add_time IS NULL THEN 1 ELSE 0 END')
            ->orderBy('add_time')
            ->orderBy('id');

        if ($request->filled('q')) {
            $keyword = trim($request->string('q')->toString());
            $query->where('wave_no', 'like', '%'.$keyword.'%');
        }

        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->string('warehouse_id')->toString());
        }

        return $query;
    }

    private function ensureAdmin()
    {
        if (! Auth::check() || Auth::user()->role !== 'Administrator') {
            return redirect()->route('administration.login');
        }

        return null;
    }
}
