<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'ticket_number' => 'TCK-' . date('Ym') . '-' . fake()->unique()->numerify('####'),
            'subject' => fake()->sentence(4),
            'description' => fake()->paragraph(),
            'category' => fake()->randomElement([
                'Technical Support',
                'Access Request',
                'Hardware',
                'Software & Licensing',
                'Human Resources',
                'Billing & Finance',
                'General',
            ]),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
            'status' => 'open',
            'created_by' => User::factory(),
            'assigned_to' => null,
            'department_id' => Department::factory(),
            'resolved_at' => null,
            'closed_at' => null,
        ];
    }
}