<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class TaskFactory extends Factory
{
    protected $model = Task::class;

    public function definition(): array
    {
        return [
            'task_number' => 'TSK-' . date('Ym') . '-' . fake()->unique()->numerify('####'),
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'priority' => fake()->randomElement(['low', 'medium', 'high', 'critical']),
            'status' => 'pending',
            'due_date' => fake()->dateTimeBetween('+1 days', '+30 days'),
            'assigned_to' => User::factory(),
            'department_id' => Department::factory(),
            'created_by' => User::factory(),
            'completed_at' => null,
        ];
    }
}