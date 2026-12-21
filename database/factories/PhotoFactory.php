<?php

namespace Database\Factories;

use App\Models\Photo;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Photo>
 */
class PhotoFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => 'photos/'.Str::uuid().'.jpg',
            'status' => Photo::STATUS_PENDING,
            'size' => 100,
            'consented_at' => now(),
            'ip' => fake()->ipv4(),
        ];
    }

    /**
     * Фото уже висит на ёлке.
     */
    public function onTree(int $slot = 0): static
    {
        return $this->state(fn (): array => [
            'status' => Photo::STATUS_APPROVED,
            'slot' => $slot,
        ]);
    }
}
