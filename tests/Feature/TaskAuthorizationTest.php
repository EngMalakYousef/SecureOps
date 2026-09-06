<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Database\Seeders\DepartmentSeeder::class);
    }

    private function makeUser(string $roleSlug, ?Department $dept = null): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        $dept ??= Department::first();
        return User::factory()->create([
            'role_id'       => $role->id,
            'department_id' => $dept->id,
            'status'        => 'active',
        ]);
    }

    private function makeTask(User $assignedTo, User $createdBy, ?Department $dept = null): Task
    {
        $dept ??= Department::first();
        return Task::factory()->create([
            'assigned_to'   => $assignedTo->id,
            'created_by'    => $createdBy->id,
            'department_id' => $dept->id,
            'status'        => 'pending',
        ]);
    }

    /** @test */
    public function employee_can_view_assigned_task(): void
    {
        $manager  = $this->makeUser('manager');
        $employee = $this->makeUser('employee');
        $task     = $this->makeTask($employee, $manager);

        $this->actingAs($employee)
            ->get(route('tasks.show', $task))
            ->assertOk();
    }

    /** @test */
    public function employee_cannot_view_unassigned_task_in_other_dept(): void
    {
        $depts     = Department::take(2)->get();
        $manager   = $this->makeUser('manager', $depts[0]);
        $employee1 = $this->makeUser('employee', $depts[0]);
        $employee2 = $this->makeUser('employee', $depts[1]);
        $task      = $this->makeTask($employee2, $manager, $depts[1]);

        $this->actingAs($employee1)
            ->get(route('tasks.show', $task))
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_create_task(): void
    {
        $employee = $this->makeUser('employee');

        $this->actingAs($employee)
            ->get(route('tasks.create'))
            ->assertForbidden();

        $this->actingAs($employee)
            ->post(route('tasks.store'), [
                'title'       => 'Unauthorized task',
                'description' => 'Should fail',
                'priority'    => 'high',
                'due_date'    => now()->addDays(5)->toDateString(),
            ])
            ->assertForbidden();
    }

    /** @test */
    public function employee_can_update_status_of_assigned_task(): void
    {
        $manager  = $this->makeUser('manager');
        $employee = $this->makeUser('employee');
        $task     = $this->makeTask($employee, $manager);

        $this->actingAs($employee)
            ->patch(route('tasks.update-status', $task), [
                'status' => 'in_progress',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'id'     => $task->id,
            'status' => 'in_progress',
        ]);
    }

    /** @test */
    public function employee_cannot_update_status_of_unassigned_task(): void
    {
        $depts     = Department::take(2)->get();
        $manager   = $this->makeUser('manager', $depts[0]);
        $employee1 = $this->makeUser('employee', $depts[0]);
        $employee2 = $this->makeUser('employee', $depts[1]);
        $task      = $this->makeTask($employee2, $manager, $depts[1]);

        $this->actingAs($employee1)
            ->patch(route('tasks.update-status', $task), [
                'status' => 'completed',
            ])
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_delete_task(): void
    {
        $manager  = $this->makeUser('manager');
        $employee = $this->makeUser('employee');
        $task     = $this->makeTask($employee, $manager);

        $this->actingAs($employee)
            ->delete(route('tasks.destroy', $task))
            ->assertForbidden();
    }

    /** @test */
    public function manager_can_create_task_for_own_department(): void
    {
        $dept     = Department::first();
        $manager  = $this->makeUser('manager', $dept);
        $employee = $this->makeUser('employee', $dept);

        $this->actingAs($manager)
            ->post(route('tasks.store'), [
                'title'         => 'Security Audit Task',
                'description'   => 'Review access logs',
                'priority'      => 'high',
                'status'        => 'pending',
                'due_date'      => now()->addDays(7)->toDateString(),
                'assigned_to'   => $employee->id,
                'department_id' => $dept->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('tasks', [
            'title'       => 'Security Audit Task',
            'assigned_to' => $employee->id,
        ]);
    }

    /** @test */
    public function manager_cannot_update_task_in_other_department(): void
    {
        $depts    = Department::take(2)->get();
        $manager1 = $this->makeUser('manager', $depts[0]);
        $manager2 = $this->makeUser('manager', $depts[1]);
        $emp2     = $this->makeUser('employee', $depts[1]);
        $task     = $this->makeTask($emp2, $manager2, $depts[1]);

        $this->actingAs($manager1)
            ->get(route('tasks.edit', $task))
            ->assertForbidden();
    }

    /** @test */
    public function admin_has_full_access_to_delete_any_task(): void
    {
        $admin   = $this->makeUser('admin');
        $manager = $this->makeUser('manager');
        $emp     = $this->makeUser('employee');
        $task    = $this->makeTask($emp, $manager);

        $this->actingAs($admin)
            ->delete(route('tasks.destroy', $task))
            ->assertRedirect(route('tasks.index'));

        $this->assertSoftDeleted('tasks', ['id' => $task->id]);
    }
}