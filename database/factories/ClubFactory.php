<?php

namespace Database\Factories;

use App\Models\Club;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Club> */
class ClubFactory extends Factory
{
    protected $model = Club::class;

    public function definition(): array
    {
        $short = strtoupper(Str::random(4));

        return [
            'name' => fake()->city().' Amateur Radio Club',
            'short_name' => $short,
            'slug' => strtolower($short),
            'is_active' => true,
        ];
    }
}
