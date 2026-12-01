<?php

namespace App\Notifications;

use App\Models\Schedule;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Collection;

class ScheduleDueReminder extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Schedule>  $dueTodaySchedules
     * @param  Collection<int, Schedule>  $overdueSchedules
     */
    public function __construct(
        public Collection $dueTodaySchedules,
        public Collection $overdueSchedules,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        $overdueCount = $this->overdueSchedules->count();
        $todayCount = $this->dueTodaySchedules->count();

        $mail = (new MailMessage)
            ->subject('Pengingat Jadwal Perawatan Lahan — Agrismart')
            ->greeting("Halo {$notifiable->name},")
            ->line("Berikut ringkasan agenda perawatan lahan Anda hari ini ({$todayCount} jatuh tempo hari ini, {$overdueCount} terlambat):");

        foreach ($this->overdueSchedules->take(5) as $schedule) {
            $mail->line('• [Terlambat '.$schedule->scheduled_date->isoFormat('D MMM Y').'] '.$schedule->activity_name);
        }

        foreach ($this->dueTodaySchedules->take(5) as $schedule) {
            $mail->line('• [Hari Ini] '.$schedule->activity_name);
        }

        return $mail
            ->action('Buka Jadwal Tanam', route('schedules.index'))
            ->line('Terima kasih telah menggunakan Agrismart.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'today_count' => $this->dueTodaySchedules->count(),
            'overdue_count' => $this->overdueSchedules->count(),
        ];
    }
}
