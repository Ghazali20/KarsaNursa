<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountVerificationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        public readonly string $status,
        public readonly ?string $reason = null,
    ) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $notifiable instanceof User ? $notifiable->name : 'Pengguna KarsaNursa';
        $role = $notifiable instanceof User ? $notifiable->role : 'worker';
        $roleLabel = $role === 'employer' ? 'Pemilik UMKM' : 'Pekerja';
        $dashboardPath = $role === 'employer' ? '/employer/dashboard' : '/worker/dashboard';

        if ($this->status === 'approved') {
            return (new MailMessage)
                ->subject('Selamat! Akun KarsaNursa Anda Telah Diverifikasi')
                ->greeting("Halo, {$name}!")
                ->line("Selamat, akun {$roleLabel} Anda di KarsaNursa telah selesai diperiksa dan resmi disetujui oleh Admin.")
                ->line('Anda kini dapat masuk dan menggunakan seluruh fitur platform KarsaNursa.')
                ->action('Buka Dashboard', url($dashboardPath))
                ->line('Terima kasih telah bergabung bersama KarsaNursa.');
        }

        $reasonText = $this->reason !== null && trim($this->reason) !== ''
            ? $this->reason
            : 'Dokumen identitas atau data pendaftaran belum memenuhi persyaratan verifikasi.';

        return (new MailMessage)
            ->subject('Pembaruan Status Verifikasi Akun KarsaNursa')
            ->greeting("Halo, {$name}.")
            ->line("Mohon maaf, pengajuan verifikasi akun {$roleLabel} Anda saat ini belum dapat disetujui (ditolak).")
            ->line("Alasan / Catatan Admin: {$reasonText}")
            ->line('Silakan periksa kembali kelengkapan dan kejelasan dokumen Anda, lalu ajukan ulang melalui halaman status verifikasi.')
            ->action('Periksa Status Verifikasi', url('/verification-pending'))
            ->line('Jika membutuhkan bantuan lebih lanjut, silakan hubungi tim dukungan KarsaNursa.');
    }
}
