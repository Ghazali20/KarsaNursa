<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;
use Throwable;

class PlatformNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $type,
        public readonly string $title,
        public readonly string $message,
        public readonly string $url,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, string> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
        ];
    }

    public static function sendToUser(
        ?User $user,
        string $type,
        string $title,
        string $message,
        string $url,
    ): void {
        if (! $user instanceof User) {
            return;
        }

        try {
            $user->notify(new self($type, $title, $message, $url));
        } catch (Throwable) {
            // Jangan mengganggu alur utama jika penyimpanan notifikasi gagal.
        }
    }

    public static function sendToAdmins(
        string $type,
        string $title,
        string $message,
        string $url,
    ): void {
        try {
            $admins = User::query()
                ->where('role', 'admin')
                ->get();

            foreach ($admins as $admin) {
                $admin->notify(new self($type, $title, $message, $url));
            }
        } catch (Throwable) {
            // Jangan mengganggu alur utama jika penyimpanan notifikasi gagal.
        }
    }
}
