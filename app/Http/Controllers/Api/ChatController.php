<?php

namespace App\Http\Controllers\Api;

use App\Events\MessageSent;
use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\CondoNotification;
use App\Models\User;
use App\Services\CondoNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $messages = ChatMessage::query()
            ->with(['user:id,name', 'department:id,code,name'])
            ->latest()
            ->limit(100)
            ->get()
            ->reverse()
            ->values();

        return response()->json($messages);
    }

    public function store(Request $request, CondoNotificationService $notifications): JsonResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $user = $request->user();
        $department = $user->department;
        if (! $department) {
            return response()->json(['message' => 'Usuario sin departamento asignado.'], 422);
        }

        $message = ChatMessage::query()->create([
            'user_id' => $user->id,
            'department_id' => $department->id,
            'body' => $data['body'],
        ]);

        $message->load(['user:id,name', 'department:id,code,name']);

        broadcast(new MessageSent(
            id: $message->id,
            body: $message->body,
            departmentCode: $message->department->code,
            departmentName: $message->department->name,
            userName: $message->user->name,
        ));

        $recipients = User::query()
            ->where('id', '!=', $user->id)
            ->whereNotNull('department_id')
            ->where('department_id', '!=', $department->id)
            ->get();

        if ($recipients->isNotEmpty()) {
            $snippet = mb_substr($data['body'], 0, 160);
            $notifications->notifyMany(
                $recipients,
                CondoNotification::TYPE_MESSAGE,
                'Nuevo mensaje en el chat',
                "{$user->name} (depto {$department->code}): {$snippet}",
                '/app',
            );
        }

        return response()->json($message, 201);
    }
}
