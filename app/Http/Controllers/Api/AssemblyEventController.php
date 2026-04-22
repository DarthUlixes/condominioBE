<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssemblyEvent;
use App\Models\CondoNotification;
use App\Models\User;
use App\Services\CondoNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssemblyEventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = AssemblyEvent::query()
            ->with('creator:id,name')
            ->orderByDesc('starts_at')
            ->limit(100)
            ->get();

        return response()->json($events);
    }

    public function store(Request $request, CondoNotificationService $notifications): JsonResponse
    {
        abort_unless($request->user()->role === 'admin', 403, 'Solo un administrador puede crear eventos.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['required', 'date'],
        ]);

        $event = AssemblyEvent::query()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'starts_at' => $data['starts_at'],
            'created_by' => $request->user()->id,
        ]);

        $recipients = User::query()
            ->where('id', '!=', $request->user()->id)
            ->get();

        $notifications->notifyMany(
            $recipients,
            CondoNotification::TYPE_ASSEMBLY,
            'Convocatoria: '.$event->title,
            $event->description,
            '/app',
        );

        return response()->json($event->load('creator:id,name'), 201);
    }
}
