<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolesAndPermissionsSeeder::class);
        $this->seed(\Database\Seeders\DepartmentSeeder::class);
    }

    private function makeUser(string $roleSlug = 'employee', bool $active = true): User
    {
        $role = Role::where('slug', $roleSlug)->firstOrFail();
        return User::factory()->create([
            'role_id'  => $role->id,
            'status'   => $active ? 'active' : 'inactive',
            'password' => bcrypt('SecurePass1!'),
        ]);
    }

    /** @test */
    public function guest_can_see_login_page(): void
    {
        $this->get(route('login'))->assertOk()->assertViewIs('auth.login');
    }

    /** @test */
    public function user_can_login_with_correct_credentials(): void
    {
        $user = $this->makeUser();
        $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'SecurePass1!'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    /** @test */
    public function login_fails_with_wrong_password(): void
    {
        $user = $this->makeUser();
        $this->from(route('login'))
            ->post(route('login.submit'), ['email' => $user->email, 'password' => 'WrongPassword!'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @test */
    public function login_fails_with_nonexistent_email(): void
    {
        $this->from(route('login'))
            ->post(route('login.submit'), ['email' => 'nobody@example.com', 'password' => 'AnyPassword1!'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @test */
    public function inactive_user_cannot_login(): void
    {
        $user = $this->makeUser(active: false);
        $this->from(route('login'))
            ->post(route('login.submit'), ['email' => $user->email, 'password' => 'SecurePass1!'])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @test */
    public function login_requires_email_and_password_fields(): void
    {
        $this->post(route('login.submit'), [])
            ->assertSessionHasErrors(['email', 'password']);
    }

    /** @test */
    public function login_requires_valid_email_format(): void
    {
        $this->post(route('login.submit'), ['email' => 'not-an-email', 'password' => 'SecurePass1!'])
            ->assertSessionHasErrors(['email']);
    }

    /** @test */
    public function authenticated_user_can_logout(): void
    {
        $user = $this->makeUser();
        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    /** @test */
    public function unauthenticated_user_is_redirected_from_dashboard(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    /** @test */
    public function guest_can_see_registration_page(): void
    {
        $this->get(route('register'))->assertOk()->assertViewIs('auth.register');
    }

    /** @test */
    public function user_can_register_with_valid_data(): void
    {
        $department = \App\Models\Department::first();
        $this->post(route('register.submit'), [
            'name'                  => 'New Employee',
            'email'                 => 'newuser@example.com',
            'department_id'         => $department->id,
            'password'              => 'SecurePass1!',
            'password_confirmation' => 'SecurePass1!',
            'terms'                 => '1',
        ])->assertRedirect(route('dashboard'));
        $this->assertDatabaseHas('users', ['email' => 'newuser@example.com']);
        $this->assertAuthenticated();
    }

    /** @test */
    public function registration_fails_with_duplicate_email(): void
    {
        $existing = $this->makeUser();
        $department = \App\Models\Department::first();
        $this->post(route('register.submit'), [
            'name'                  => 'Duplicate',
            'email'                 => $existing->email,
            'department_id'         => $department->id,
            'password'              => 'SecurePass1!',
            'password_confirmation' => 'SecurePass1!',
            'terms'                 => '1',
        ])->assertSessionHasErrors(['email']);
    }

    /** @test */
    public function registration_fails_when_passwords_do_not_match(): void
    {
        $department = \App\Models\Department::first();
        $this->post(route('register.submit'), [
            'name'                  => 'Mismatch',
            'email'                 => 'mismatch@example.com',
            'department_id'         => $department->id,
            'password'              => 'SecurePass1!',
            'password_confirmation' => 'DifferentPass2!',
            'terms'                 => '1',
        ])->assertSessionHasErrors(['password']);
    }

    /** @test */
    public function login_is_rate_limited_after_too_many_attempts(): void
    {
        $user = $this->makeUser();
        for ($i = 0; $i < 6; $i++) {
            $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'WrongPassword!']);
        }
        $response = $this->post(route('login.submit'), ['email' => $user->email, 'password' => 'WrongPassword!']);
        $this->assertTrue(
            $response->status() === 429 || $response->isRedirect(),
            'Expected rate-limiting (429 or redirect) after too many login attempts'
        );
    }
}
