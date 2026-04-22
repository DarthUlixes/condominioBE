<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CondoNotification;
use App\Models\Department;
use App\Models\MaintenanceCharge;
use App\Services\CondoNotificationService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MaintenanceChargeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede ver cuotas.');

        return response()->json(
            MaintenanceCharge::query()
                ->with('department:id,code,name,is_delinquent')
                ->orderByDesc('period')
                ->limit(40)
                ->get()
        );
    }

    public function store(Request $request, CondoNotificationService $notifications): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede registrar cuotas.');

        $data = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'period' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $period = Carbon::parse($data['period'])->startOfMonth();

        try {
            $charge = MaintenanceCharge::query()->create([
                'department_id' => $data['department_id'],
                'period' => $period,
                'amount' => $data['amount'],
                'paid_at' => isset($data['paid_at']) ? Carbon::parse($data['paid_at']) : null,
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->getCode() === '23000' || str_contains(strtolower($e->getMessage()), 'unique')) {
                throw ValidationException::withMessages([
                    'period' => ['Ya existe una cuota para ese departamento y mes.'],
                ]);
            }
            throw $e;
        }

        $this->refreshDepartmentDelinquency((int) $data['department_id']);

        $charge->refresh();

        $notifiedCount = 0;
        if ($charge->shouldNotifyDepartment()) {
            $department = Department::query()->with('users')->findOrFail($data['department_id']);
            if ($department->users->isEmpty()) {
                // Sin residentes ligados a ese departamento no hay a quién notificar.
            } else {
                $notifications->notifyMany(
                    $department->users,
                    CondoNotification::TYPE_OVERDUE,
                    $charge->overdueNotificationTitle(),
                    'Periodo '.$charge->period->format('Y-m').': pendiente de pago.',
                    null,
                );
                $notifiedCount = $department->users->count();
            }
        }

        return response()->json(array_merge(
            $charge->load('department:id,code,name,is_delinquent')->toArray(),
            ['notified_users' => $notifiedCount],
        ), 201);
    }

    public function update(Request $request, MaintenanceCharge $charge): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede actualizar cuotas.');

        $data = $request->validate([
            'department_id' => ['sometimes', 'integer', 'exists:departments,id'],
            'period' => ['sometimes', 'date'],
            'amount' => ['sometimes', 'numeric', 'min:0'],
            'paid_at' => ['sometimes', 'nullable', 'date'],
        ]);

        $prevDeptId = (int) $charge->department_id;

        $newDeptId = array_key_exists('department_id', $data) ? (int) $data['department_id'] : (int) $charge->department_id;
        $newPeriod = array_key_exists('period', $data)
            ? Carbon::parse($data['period'])->startOfMonth()
            : $charge->period->copy()->startOfMonth();

        $duplicate = MaintenanceCharge::query()
            ->where('department_id', $newDeptId)
            ->whereDate('period', $newPeriod->toDateString())
            ->whereKeyNot($charge->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'period' => ['Ya existe una cuota para ese departamento y mes.'],
            ]);
        }

        if (array_key_exists('department_id', $data)) {
            $charge->department_id = $data['department_id'];
        }
        if (array_key_exists('period', $data)) {
            $charge->period = $newPeriod;
        }
        if (array_key_exists('amount', $data)) {
            $charge->amount = $data['amount'];
        }
        if (array_key_exists('paid_at', $data)) {
            $charge->paid_at = $data['paid_at'] !== null ? Carbon::parse($data['paid_at']) : null;
        }

        $charge->save();

        $this->refreshDepartmentDelinquency($prevDeptId);
        $this->refreshDepartmentDelinquency((int) $charge->department_id);

        return response()->json($charge->fresh()->load('department:id,code,name,is_delinquent'));
    }

    public function destroy(Request $request, MaintenanceCharge $charge): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede eliminar cuotas.');

        $deptId = (int) $charge->department_id;
        $charge->delete();
        $this->refreshDepartmentDelinquency($deptId);

        return response()->json(null, 204);
    }

    private function refreshDepartmentDelinquency(int $departmentId): void
    {
        $overdueExists = MaintenanceCharge::query()
            ->where('department_id', $departmentId)
            ->whereNull('paid_at')
            ->whereDate('period', '<', now()->startOfMonth()->toDateString())
            ->exists();

        Department::query()->whereKey($departmentId)->update(['is_delinquent' => $overdueExists]);
    }
}
