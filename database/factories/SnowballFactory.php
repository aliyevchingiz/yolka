<?php

namespace Database\Factories;

use App\Models\Photo;
use App\Models\Snowball;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Snowball>
 */
class SnowballFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'photo_id' => Photo::factory(),
        ];
    }
}
