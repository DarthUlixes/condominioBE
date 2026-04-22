<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CondoNotification;
use App\Models\Department;
use App\Models\DepartmentFine;
use App\Services\CondoNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DepartmentFineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede ver multas.');

        return response()->json(
            DepartmentFine::query()
                ->with('department:id,code,name')
                ->orderByDesc('id')
                ->limit(80)
                ->get()
        );
    }

    public function store(Request $request, CondoNotificationService $notifications): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede registrar multas.');

        $data = $request->validate([
            'department_id' => ['required', 'integer', 'exists:departments,id'],
            'reason' => ['required', 'string', 'max:2000'],
            'amount' => ['nullable', 'numeric', 'min:0'],
        ]);

        $fine = DepartmentFine::query()->create([
            'department_id' => $data['department_id'],
            'reason' => $data['reason'],
            'amount' => $data['amount'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $department = Department::query()->with('users')->findOrFail($data['department_id']);

        $body = $data['reason'];
        if (isset($data['amount'])) {
            $body = 'Monto: '.$data['amount'].'. '.$body;
        }

        $notifications->notifyMany(
            $department->users,
            CondoNotification::TYPE_FINE,
            'Nueva multa — depto '.$department->code,
            $body,
            null,
        );

        return response()->json($fine->load('department:id,code,name'), 201);
    }

    public function update(Request $request, DepartmentFine $fine): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede editar multas.');

        $data = $request->validate([
            'department_id' => ['sometimes', 'integer', 'exists:departments,id'],
            'reason' => ['sometimes', 'string', 'max:2000'],
            'amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ]);

        if (array_key_exists('department_id', $data)) {
            $fine->department_id = $data['department_id'];
        }
        if (array_key_exists('reason', $data)) {
            $fine->reason = $data['reason'];
        }
        if (array_key_exists('amount', $data)) {
            $fine->amount = $data['amount'];
        }
        $fine->save();

        return response()->json($fine->fresh()->load('department:id,code,name'));
    }

    public function destroy(Request $request, DepartmentFine $fine): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede eliminar multas.');

        $fine->delete();

        return response()->json(null, 204);
    }
}
