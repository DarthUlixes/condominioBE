<?php

namespace App\Services;

use App\Events\CondoNotificationCreated;
use App\Models\CondoNotification;
use App\Models\User;

class CondoNotificationService
{
    public function notify(User $user, string $type, string $title, ?string $body = null, ?string $link = null): CondoNotification
    {
        $notification = CondoNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'link' => $link,
        ]);

        if ($notification->link === null) {
            $notification->update([
                'link' => '/app/notifications/'.$notification->id,
            ]);
            $notification->refresh();
        }

        broadcast(new CondoNotificationCreated($notification));

        return $notification;
    }

    /**
     * @param  iterable<int, User>  $users
     * @return list<CondoNotification>
     */
    public function notifyMany(iterable $users, string $type, string $title, ?string $body = null, ?string $link = null): array
    {
        $created = [];
        foreach ($users as $user) {
            if (! $user instanceof User) {
                continue;
            }
            $created[] = $this->notify($user, $type, $title, $body, $link);
        }

        return $created;
    }
}
