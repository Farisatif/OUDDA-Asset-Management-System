<?php

namespace App\Services;

use App\Models\SystemNotification;
use App\Models\User;

class NotificationService
{
    public function send(User $recipient, string $title, string $message, string $type, array $data = []): SystemNotification
    {
        return SystemNotification::create([
            'user_id' => $recipient->id,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'data' => $data === [] ? null : $data,
        ]);
    }

    public function sendToUsers(iterable $users, string $title, string $message, string $type, array $data = []): void
    {
        foreach ($users as $user) {
            if ($user instanceof User) {
                $this->send($user, $title, $message, $type, $data);
            }
        }
    }
}
