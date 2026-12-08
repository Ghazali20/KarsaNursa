<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskStartReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly int $taskId,
        public readonly int $applicationId,
        public readonly string $taskTitle,
        public readonly string $businessName,
        public readonly string $startsAtFormatted,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $workerName = property_exists($notifiable, 'name') && is_string($notifiable->name)
            ? $notifiable->name
            : 'Rekan Pekerja';

        return (new MailMessage)
            ->subject("Pengingat Hari-H Tugas: {$this->taskTitle}")
            ->greeting("Halo {$workerName},")
            ->line("Hari ini adalah jadwal pelaksanaan tugas \"{$this->taskTitle}\" bersama {$this->businessName}.")
            ->line("Jadwal mulai kerja: {$this->startsAtFormatted} WIB.")
            ->line('Anda sudah dapat melakukan Check-in (dibuka maksimal 30 menit sebelum jam mulai) di menu Tugas Aktif.')
            ->action('Buka Tugas Aktif', url('/worker/applications'))
            ->line('Selamat bekerja dan jaga kualitas hasil kerja Anda bersama KarsaNursa!');
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'task_reminder',
            'title' => 'Pengingat Jadwal Hari-H',
            'message' => "Hari ini jadwal tugas \"{$this->taskTitle}\" (#KN-{$this->applicationId}) dimulai pukul {$this->startsAtFormatted}. Anda dapat melakukan Check-in di Tugas Aktif.",
            'url' => '/worker/applications',
            'task_id' => $this->taskId,
            'application_id' => $this->applicationId,
        ];
    }
}
