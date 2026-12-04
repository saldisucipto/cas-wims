<?php

namespace App\Http\Controllers;

use App\Models\DailyWorker;
use App\Models\RfDevice;
use App\Models\WmsAccount;
use App\Models\WorkingSession;
use App\Services\PackingProductivity\WorkerProductivityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RfController extends Controller
{
    private const DEVICE_SESSION_KEY = 'rf.device_code';

    public function __construct(private WorkerProductivityService $workerProductivity) {}

    public function registration(Request $request)
    {
        $device = $this->resolveAssignedDevice($request);

        return view('rf.registration', [
            'employees' => DailyWorker::query()
                ->where('is_active', true)
                ->whereDoesntHave('workingSessions', function ($query) {
                    $query->where('status', 'Working');
                })
                ->orderBy('name')
                ->get(['name', 'employee_code', 'function', 'position']),
            'devices' => RfDevice::query()
                ->where('status', 'Available')
                ->orderBy('code')
                ->pluck('code')
                ->all(),
            'assignedDevice' => $device,
            'assignedDeviceStatus' => $this->describeDeviceStatus($device),
        ]);
    }

    public function assignDevice(Request $request)
    {
        $validated = $request->validate([
            'rf_code' => ['required', 'string', 'max:255'],
        ]);

        $device = $this->resolveDevice($this->normalizeDeviceCode($validated['rf_code']));

        if (! $device) {
            return redirect()->route('rf.registration')
                ->with('error', 'Kode RF Handheld tidak terdaftar pada sistem.');
        }

        if ($device->status !== 'Available') {
            return redirect()->route('rf.registration')
                ->with('error', 'RF Handheld '.$device->code.' sedang tidak tersedia ('.$device->status.').');
        }

        $request->session()->put(self::DEVICE_SESSION_KEY, $device->code);

        return redirect()->route('rf.registration')
            ->with('success', 'Perangkat '.$device->code.' berhasil dikenali pada handheld ini.');
    }

    public function dashboard(Request $request)
    {
        $worker = $this->resolveWorker($request->query('name'));

        if (! $worker) {
            return redirect()->route('rf.registration')->with('error', 'Please select a valid employee first.');
        }

        $device = $this->resolveAssignedDevice($request);

        if (! $device) {
            return redirect()->route('rf.registration')->with('error', 'Perangkat RF Handheld belum dikenali pada handheld ini.');
        }

        if ($request->boolean('finish')) {
            try {
                $this->finishRfSession($worker);

                return redirect()->route('rf.registration')->with('success', 'RF session finished and resources released.');
            } catch (RuntimeException $exception) {
                return redirect()->route('rf.registration')->with('error', $exception->getMessage());
            }
        }

        try {
            $session = $this->resolveOrCreateRfSession($worker, $device);
        } catch (RuntimeException $exception) {
            return redirect()->route('rf.registration')->with('error', $exception->getMessage());
        }

        return view('rf.dashboard', [
            'employeeName' => $worker->name,
            'employeeFunction' => $worker->function,
            'employeePosition' => $worker->position,
            'deviceName' => $device->code,
            'wmsUsername' => $session->wmsAccount?->username ?? '-',
            'wmsPassword' => $session->wmsAccount?->password ?? '-',
            'sessionStartedAt' => $session->started_at?->toIso8601String(),
            'productivity' => $this->workerProductivity->forSession($session, 'picker'),
        ]);
    }

    private function resolveAssignedDevice(Request $request): ?RfDevice
    {
        $deviceCode = $request->session()->get(self::DEVICE_SESSION_KEY);

        if (! is_string($deviceCode) || $deviceCode === '') {
            return null;
        }

        return $this->resolveDevice($deviceCode);
    }

    private function describeDeviceStatus(?RfDevice $device): string
    {
        if (! $device) {
            return 'unassigned';
        }

        return $device->status === 'Available' ? 'available' : 'unavailable';
    }

    private function normalizeDeviceCode(?string $deviceCode): string
    {
        $deviceCode = strtoupper(trim((string) $deviceCode));

        if (preg_match('/^RF[\s\-_]*(\d+)$/', $deviceCode, $matches) === 1) {
            $number = $matches[1];

            return 'RF-'.(strlen($number) > 1 && $number[0] === '0' ? $number : ltrim($number, '0'));
        }

        return $deviceCode;
    }

    private function resolveWorker(?string $workerName): ?DailyWorker
    {
        if (! $workerName) {
            return null;
        }

        return DailyWorker::query()
            ->where('is_active', true)
            ->where('name', $workerName)
            ->first();
    }

    private function resolveDevice(?string $deviceCode): ?RfDevice
    {
        if (! $deviceCode) {
            return null;
        }

        return RfDevice::query()->where('code', $deviceCode)->first();
    }

    private function resolveOrCreateRfSession(DailyWorker $worker, ?RfDevice $device): WorkingSession
    {
        if (! $device) {
            throw new RuntimeException('Please select a valid RF Device first.');
        }

        return DB::transaction(function () use ($worker, $device) {
            $existingSession = WorkingSession::query()
                ->with(['wmsAccount', 'rfDevice'])
                ->where('daily_worker_id', $worker->id)
                ->where('session_type', 'rf')
                ->where('status', 'Working')
                ->latest('started_at')
                ->first();

            if ($existingSession) {
                return $existingSession;
            }

            $workerHasActiveSession = WorkingSession::query()
                ->lockForUpdate()
                ->where('daily_worker_id', $worker->id)
                ->where('status', 'Working')
                ->exists();

            if ($workerHasActiveSession) {
                throw new RuntimeException('Karyawan masih memiliki sesi kerja yang aktif. Silakan selesaikan sesi sebelumnya terlebih dahulu.');
            }

            $lockedDevice = RfDevice::query()->lockForUpdate()->find($device->id);

            if (! $lockedDevice) {
                throw new RuntimeException('Selected RF Device was not found.');
            }

            if ($lockedDevice->status !== 'Available') {
                throw new RuntimeException('This RF Device is currently being used by another employee.');
            }

            $deviceUsed = WorkingSession::query()
                ->lockForUpdate()
                ->where('rf_device_id', $lockedDevice->id)
                ->where('status', 'Working')
                ->exists();

            if ($deviceUsed) {
                throw new RuntimeException('This RF Device is currently being used by another employee.');
            }

            $wmsAccount = null;

            $dedicatedWmsAccount = WmsAccount::query()
                ->lockForUpdate()
                ->where('daily_worker_id', $worker->id)
                ->where('status', '!=', 'Disabled')
                ->orderBy('id')
                ->first();

            if ($dedicatedWmsAccount) {
                $wmsUsed = WorkingSession::query()
                    ->lockForUpdate()
                    ->where('wms_account_id', $dedicatedWmsAccount->id)
                    ->where('status', 'Working')
                    ->where('daily_worker_id', '!=', $worker->id)
                    ->exists();

                if ($wmsUsed) {
                    throw new RuntimeException('Dedicated WMS Account untuk worker ini sedang digunakan oleh sesi lain.');
                }

                $wmsAccount = $dedicatedWmsAccount;
            }

            if (! $wmsAccount && $lockedDevice->wms_account_id) {
                $wmsAccount = WmsAccount::query()->lockForUpdate()->find($lockedDevice->wms_account_id);

                if (! $wmsAccount || $wmsAccount->status !== 'Available') {
                    throw new RuntimeException('Assigned WMS Account for this RF Device is not available.');
                }

                $wmsUsed = WorkingSession::query()
                    ->lockForUpdate()
                    ->where('wms_account_id', $wmsAccount->id)
                    ->where('status', 'Working')
                    ->exists();

                if ($wmsUsed) {
                    throw new RuntimeException('This WMS Account is currently assigned to another employee.');
                }
            }

            if (! $wmsAccount) {
                $wmsAccount = WmsAccount::query()
                    ->lockForUpdate()
                    ->where('status', 'Available')
                    ->whereDoesntHave('workingSessions', function ($query) {
                        $query->where('status', 'Working');
                    })
                    ->orderBy('id')
                    ->first();

                if (! $wmsAccount) {
                    throw new RuntimeException('No available WMS Account found for this session.');
                }
            }

            $session = WorkingSession::query()->create([
                'daily_worker_id' => $worker->id,
                'packing_station_id' => null,
                'rf_device_id' => $lockedDevice->id,
                'wms_account_id' => $wmsAccount->id,
                'session_type' => 'rf',
                'status' => 'Working',
                'started_at' => now(),
            ]);

            $lockedDevice->update(['status' => 'In Use']);
            $wmsAccount->update(['status' => 'Assigned']);

            return $session->load('wmsAccount');
        });
    }

    private function finishRfSession(DailyWorker $worker): void
    {
        DB::transaction(function () use ($worker) {
            $session = WorkingSession::query()
                ->lockForUpdate()
                ->where('daily_worker_id', $worker->id)
                ->where('session_type', 'rf')
                ->where('status', 'Working')
                ->latest('started_at')
                ->first();

            if (! $session) {
                throw new RuntimeException('No active RF session found.');
            }

            $session->update([
                'status' => 'Finished',
                'ended_at' => now(),
            ]);

            if ($session->rf_device_id) {
                $device = RfDevice::query()->lockForUpdate()->find($session->rf_device_id);

                if ($device) {
                    $device->update(['status' => 'Available']);
                }
            }

            if ($session->wms_account_id) {
                $wmsAccount = WmsAccount::query()->lockForUpdate()->find($session->wms_account_id);

                if ($wmsAccount) {
                    if ($wmsAccount->daily_worker_id) {
                        $wmsAccount->update(['status' => 'Assigned']);
                    } else {
                        $wmsAccount->update(['status' => 'Available']);
                    }
                }
            }
        });
    }
}
