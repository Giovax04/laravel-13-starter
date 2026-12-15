<?php

namespace Database\Factories;

use App\Enums\AnnouncementLevel;
use App\Models\Announcement;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Announcement>
 */
class AnnouncementFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'branch_id' => null,
            'title' => 'Comunicado: '.fake()->sentence(4),
            'body' => fake()->paragraph(3),
            'level' => AnnouncementLevel::Informativo,
            'is_pinned' => false,
            'is_active' => true,
            'published_at' => today()->format('Y-m-d'),
            'expires_at' => null,
        ];
    }
}
