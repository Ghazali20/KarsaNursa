<?php

namespace App\Console\Commands;

use App\Services\TaskStartReminderService;
use Illuminate\Console\Command;

class SendTaskStartReminders extends Command
{
    protected $signature = 'tasks:send-start-reminders';

    protected $description = 'Kirim notifikasi pengingat hari-H pelaksanaan tugas kepada Worker yang diterima';

    public function handle(): int
    {
        $sent = TaskStartReminderService::sendDueReminders();

        $this->info("Berhasil mengirim {$sent} pengingat hari-H tugas.");

        return self::SUCCESS;
    }
}
