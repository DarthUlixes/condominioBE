<?php

use Illuminate\Support\Facades\Broadcast;

// Canal de chat (entre departamentos)
Broadcast::channel('condominio-chat', function ($user) {
    return $user != null;
});

// Canal de encuestas en vivo
Broadcast::channel('live-polls', function ($user) {
    return $user != null;
});

// Debe coincidir con PrivateChannel('user.{id}') en CondoNotificationCreated
Broadcast::channel('user.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});
