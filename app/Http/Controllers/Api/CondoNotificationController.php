<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CondoNotification;
use App\Services\CondoNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CondoNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = $request->user()
            ->condoNotifications()
            ->latest()
            ->limit(50)
            ->get();

        return response()->json($items);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $notification = CondoNotification::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        return response()->json($notification);
    }

    public function markRead(Request $request, int $id): JsonResponse
    {
        $notification = CondoNotification::query()
            ->where('user_id', $request->user()->id)
            ->findOrFail($id);

        $notification->update(['read_at' => now()]);

        return response()->json($notification);
    }

    public function demo(Request $request, CondoNotificationService $service): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:mensaje,multa,asamblea,pago_atrasado'],
        ]);

        $titles = [
            'mensaje' => 'Nuevo mensaje en el chat',
            'multa' => 'Nueva multa registrada',
            'asamblea' => 'Convocatoria a asamblea',
            'pago_atrasado' => 'Pago de cuota atrasado',
        ];

        $notification = $service->notify(
            $request->user(),
            $data['type'],
            $titles[$data['type']],
            'Detalle de ejemplo para demostración.',
            null,
        );

        return response()->json($notification, 201);
    }
}
