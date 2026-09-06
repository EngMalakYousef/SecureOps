<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * IDOR Prevention Tests
 * Ensures employees cannot access tickets that do not belong to them.
 */
class TicketAccessTest extends TestCase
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

    private function makeTicket(User $creator, ?Department $dept = null): Ticket
    {
        $dept ??= Department::first();
        return Ticket::factory()->create([
            'created_by'    => $creator->id,
            'department_id' => $dept->id,
            'status'        => 'open',
        ]);
    }

    // ── Employee IDOR prevention ──────────────────────────────────────────────

    /** @test */
    public function employee_can_view_own_ticket(): void
    {
        $employee = $this->makeUser('employee');
        $ticket   = $this->makeTicket($employee);

        $this->actingAs($employee)
            ->get(route('tickets.show', $ticket))
            ->assertOk();
    }

    /** @test */
    public function employee_cannot_view_another_employees_ticket(): void
    {
        $employee1 = $this->makeUser('employee');
        $employee2 = $this->makeUser('employee');
        $ticket    = $this->makeTicket($employee2);

        $this->actingAs($employee1)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_edit_another_employees_ticket(): void
    {
        $employee1 = $this->makeUser('employee');
        $employee2 = $this->makeUser('employee');
        $ticket    = $this->makeTicket($employee2);

        $this->actingAs($employee1)
            ->get(route('tickets.edit', $ticket))
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_delete_ticket(): void
    {
        $employee = $this->makeUser('employee');
        $ticket   = $this->makeTicket($employee);

        $this->actingAs($employee)
            ->delete(route('tickets.destroy', $ticket))
            ->assertForbidden();
    }

    /** @test */
    public function employee_cannot_post_reply_to_another_employees_ticket(): void
    {
        $employee1 = $this->makeUser('employee');
        $employee2 = $this->makeUser('employee');
        $ticket    = $this->makeTicket($employee2);

        $this->actingAs($employee1)
            ->post(route('tickets.replies.store', $ticket), ['message' => 'Trying to inject reply'])
            ->assertForbidden();
    }

    // ── Manager scoping ───────────────────────────────────────────────────────

    /** @test */
    public function manager_can_view_ticket_in_own_department(): void
    {
        $dept    = Department::first();
        $manager = $this->makeUser('manager', $dept);
        $emp     = $this->makeUser('employee', $dept);
        $ticket  = $this->makeTicket($emp, $dept);

        $this->actingAs($manager)
            ->get(route('tickets.show', $ticket))
            ->assertOk();
    }

    /** @test */
    public function manager_cannot_view_ticket_in_other_department(): void
    {
        $depts   = Department::take(2)->get();
        $dept1   = $depts[0];
        $dept2   = $depts[1];

        $manager = $this->makeUser('manager', $dept1);
        $emp     = $this->makeUser('employee', $dept2);
        $ticket  = $this->makeTicket($emp, $dept2);

        $this->actingAs($manager)
            ->get(route('tickets.show', $ticket))
            ->assertForbidden();
    }

    // ── Admin access ─────────────────────────────────────────────────────────

    /** @test */
    public function admin_can_view_any_ticket(): void
    {
        $admin   = $this->makeUser('admin');
        $emp     = $this->makeUser('employee');
        $ticket  = $this->makeTicket($emp);

        $this->actingAs($admin)
            ->get(route('tickets.show', $ticket))
            ->assertOk();
    }

    /** @test */
    public function admin_can_delete_any_ticket(): void
    {
        $admin  = $this->makeUser('admin');
        $emp    = $this->makeUser('employee');
        $ticket = $this->makeTicket($emp);

        $this->actingAs($admin)
            ->delete(route('tickets.destroy', $ticket))
            ->assertRedirect(route('tickets.index'));

        $this->assertSoftDeleted('tickets', ['id' => $ticket->id]);
    }

    // ── Unauthenticated ───────────────────────────────────────────────────────

    /** @test */
    public function guest_cannot_access_tickets(): void
    {
        $emp    = $this->makeUser('employee');
        $ticket = $this->makeTicket($emp);

        $this->get(route('tickets.show', $ticket))
            ->assertRedirect(route('login'));
    }
}
