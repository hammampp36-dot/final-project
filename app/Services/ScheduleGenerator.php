<?php

namespace App\Services;

use App\Models\Crop;
use App\Models\Schedule;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleGenerator
{
    /**
     * Build smart farming activities scaled to the crop's estimated harvest cycle.
     * Guarantees no care task is ever scheduled past the harvest day.
     *
     * @return list<array{day: int, name: string, date: string}>
     */
    public function buildActivities(Crop $crop, Carbon $startDate): array
    {
        $harvestDays = max(1, (int) $crop->estimated_harvest_days);

        $plan = [
            ['day' => 0, 'name' => "Penanaman Bibit Awal {$crop->name}"],
        ];

        if ($harvestDays > 1) {
            $plan[] = ['day' => 1, 'name' => 'Penyiraman Rutin Awal & Pemadatan Tanah'];
        }

        if ($harvestDays >= 14) {
            $plan[] = ['day' => 7, 'name' => 'Penyiraman Berkala & Pemeriksaan Tunas Awal'];
        }

        if ($harvestDays >= 25) {
            $plan[] = ['day' => 14, 'name' => 'Pemupukan Susulan Tahap 1 & Penyiangan Gulma'];
        }

        if ($harvestDays >= 40) {
            $plan[] = ['day' => 28, 'name' => 'Pemupukan Susulan Tahap 2 & Penggemburan Bedengan'];
        }

        if ($harvestDays >= 60) {
            $plan[] = ['day' => 45, 'name' => 'Pengendalian Hama & Pemupukan Nutrisi Pembungaan'];
        }

        if ($harvestDays >= 85) {
            $preHarvestDay = (int) round($harvestDays * 0.75);
            if ($preHarvestDay > 45 && $preHarvestDay < $harvestDays) {
                $plan[] = [
                    'day' => $preHarvestDay,
                    'name' => 'Pemeriksaan Kematangan Buah & Pengurangan Debit Air',
                ];
            }
        }

        $plan[] = [
            'day' => $harvestDays,
            'name' => "Estimasi Panen Raya {$crop->name} (Hari ke-{$harvestDays})",
        ];

        return array_map(
            fn (array $item): array => [
                'day' => $item['day'],
                'name' => $item['name'],
                'date' => $startDate->copy()->addDays($item['day'])->format('Y-m-d'),
            ],
            $plan
        );
    }

    /**
     * Persist the generated smart schedule activities atomically inside a DB transaction.
     *
     * @return Collection<int, Schedule>
     */
    public function generate(User $user, Crop $crop, Carbon $startDate, ?int $landId = null): Collection
    {
        $activities = $this->buildActivities($crop, $startDate);

        return DB::transaction(function () use ($user, $crop, $landId, $activities): Collection {
            $created = collect();

            foreach ($activities as $activity) {
                $created->push(Schedule::create([
                    'user_id' => $user->id,
                    'crop_id' => $crop->id,
                    'land_id' => $landId,
                    'activity_name' => $activity['name'],
                    'scheduled_date' => $activity['date'],
                    'status' => 'pending',
                ]));
            }

            return $created;
        });
    }
}
