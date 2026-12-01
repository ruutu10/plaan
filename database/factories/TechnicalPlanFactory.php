<?php

namespace Database\Factories;

use App\Enums\TechnicalPlanStatus;
use App\Models\Performance;
use App\Models\TechnicalPlan;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TechnicalPlan>
 */
class TechnicalPlanFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'status' => TechnicalPlanStatus::Draft,
            'revision' => 1,
            'user_id' => User::factory(),
            'performance_id' => Performance::factory(),
            'sound' => [
                'micsMode' => 'no',
                'micsDetail' => '',
                'musicianMode' => 'no',
                'musicianDetail' => '',
            ],
            'scenes' => [
                ['id' => 'stseen-1', 'name' => 'Lavale tulek', 'light' => 'Soe üldvalgus', 'sounds' => [], 'sound' => '', 'notes' => ''],
            ],
            'equipment' => [
                'items' => [],
                'smoke' => 'yes',
                'suggestions' => 'yes',
                'suggestNote' => '',
            ],
            'extra' => [
                'notes' => '',
                'files' => [],
            ],
        ];
    }

    /**
     * Indicate that the plan has been submitted to the technical team.
     */
    public function submitted(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TechnicalPlanStatus::Submitted,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Indicate that a technician has approved the plan.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TechnicalPlanStatus::Received,
            'submitted_at' => now(),
        ]);
    }

    /**
     * Indicate that the plan's night has been played and it has been archived.
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => TechnicalPlanStatus::Archived,
            'submitted_at' => now(),
        ]);
    }
}
