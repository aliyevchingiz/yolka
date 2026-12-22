<?php

namespace App\Models;

use Database\Factories\PhotoFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

#[Fillable(['path', 'status', 'size', 'wish', 'slot', 'consented_at', 'ip'])]
class Photo extends Model
{
    /** @use HasFactory<PhotoFactory> */
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'consented_at' => 'datetime',
            'gifts' => 'integer',
        ];
    }

    /**
     * Диск, на котором лежат файлы фото.
     */
    public static function disk(): Filesystem
    {
        return Storage::disk(config('yolka.photos_disk'));
    }

    public function url(): string
    {
        if (config('yolka.photos_disk') === 'public') {
            return '/storage/'.$this->path;
        }

        return static::disk()->url($this->path);
    }

    /**
     * Равномерный разброс: из свободных мест берёт то, что дальше всего от занятых.
     * Из трёх лучших кандидатов выбирает случайное, чтобы порядок не был предсказуем.
     *
     * @param  array<int, int>  $free
     * @param  array<int, int>  $taken
     */
    protected static function pickSpread(array $free, array $taken): int
    {
        $coords = config('yolka.slot_coords');

        if ($taken === []) {
            return $free[random_int(0, count($free) - 1)];
        }

        $scores = [];
        foreach ($free as $slot) {
            $nearest = INF;
            foreach ($taken as $other) {
                $nearest = min($nearest, hypot(
                    $coords[$slot][0] - $coords[$other][0],
                    $coords[$slot][1] - $coords[$other][1],
                ));
            }
            $scores[$slot] = $nearest;
        }
        arsort($scores);
        $best = array_slice(array_keys($scores), 0, 3);

        return $best[random_int(0, count($best) - 1)];
    }

    /**
     * Принимает фото и вешает его на свободное место на ёлке.
     * Если места кончились, занимает место самого старого шара.
     */
    public function placeOnTree(): void
    {
        $slots = (int) config('yolka.slots');
        $taken = static::query()
            ->where('status', self::STATUS_APPROVED)
            ->whereNotNull('slot')
            ->pluck('slot')
            ->all();
        $free = array_values(array_diff(range(0, $slots - 1), $taken));

        if ($free === []) {
            $oldest = static::query()
                ->where('status', self::STATUS_APPROVED)
                ->whereNotNull('slot')
                ->orderBy('id')
                ->first();
            $slot = $oldest?->slot ?? 0;
            $oldest?->update(['slot' => null]);
        } else {
            $slot = static::pickSpread($free, $taken);
        }

        $this->update(['status' => self::STATUS_APPROVED, 'slot' => $slot]);
    }

    /**
     * Удаляет файл вместе с записью.
     */
    public function purge(): void
    {
        static::disk()->delete($this->path);
        $this->delete();
    }
}
