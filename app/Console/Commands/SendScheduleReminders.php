<?php

namespace App\Console\Commands;

use App\Models\Schedule;
use App\Models\User;
use App\Notifications\ScheduleDueReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendScheduleReminders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'agrismart:send-schedule-reminders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Send due-today and overdue schedule reminders to active farmers';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $today = today();
        $todayString = $today->format('Y-m-d');

        $pendingSchedules = Schedule::query()
            ->with(['user', 'crop', 'land'])
            ->where('status', 'pending')
            ->whereDate('scheduled_date', '<=', $todayString)
            ->orderBy('scheduled_date', 'asc')
            ->get()
            ->groupBy('user_id');

        $notifiedFarmers = 0;

        foreach ($pendingSchedules as $userId => $schedules) {
            $user = $schedules->first()?->user;

            if (! $user instanceof User || ! $user->isUser() || ! $user->isActive()) {
                continue;
            }

            $dueToday = $schedules->filter(
                fn (Schedule $schedule): bool => $schedule->scheduled_date->format('Y-m-d') === $todayString
            )->values();

            $overdue = $schedules->filter(
                fn (Schedule $schedule): bool => $schedule->scheduled_date->format('Y-m-d') < $todayString
            )->values();

            if ($dueToday->isEmpty() && $overdue->isEmpty()) {
                continue;
            }

            $user->notify(new ScheduleDueReminder($dueToday, $overdue));
            $notifiedFarmers++;
        }

        Log::info('Agrismart schedule reminders processed.', [
            'date' => $todayString,
            'notified_farmers' => $notifiedFarmers,
        ]);

        $this->info("Pengingat jadwal terkirim ke {$notifiedFarmers} petani aktif.");

        return self::SUCCESS;
    }
}
