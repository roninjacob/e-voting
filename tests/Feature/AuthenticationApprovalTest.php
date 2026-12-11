<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_student_cannot_sign_in_until_an_admin_approves_the_account(): void
    {
        $student = User::factory()->create([
            'email' => '24-74066@g.batstate-u.edu.ph',
            'password' => 'password123',
            'role' => 'voter',
            'is_verified' => false,
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'password123',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_approved_student_can_sign_in_through_the_shared_login(): void
    {
        $student = User::factory()->create([
            'email' => '24-74067@g.batstate-u.edu.ph',
            'password' => 'password123',
            'role' => 'voter',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $this->post(route('login.store'), [
            'email' => $student->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($student);
    }

    public function test_admin_can_sign_in_through_the_same_login_and_admin_login_redirects_there(): void
    {
        $admin = User::factory()->create([
            'email' => 'election.admin@example.edu',
            'password' => 'password123',
            'role' => 'admin',
            'is_verified' => true,
            'is_active' => true,
        ]);

        $this->get(route('admin.login'))->assertRedirect(route('login'));

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_login_has_student_email_auto_dash_and_no_demo_credentials_or_role_tabs(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('formatStudentLoginEmail', false)
            ->assertSee('digits.slice(0, 2)', false)
            ->assertDontSee('Demo Student Account')
            ->assertDontSee('Demo Admin Account')
            ->assertDontSee('portal-tabs', false);
    }

    public function test_a_sign_in_rate_limit_does_not_lock_out_another_account_on_the_same_network(): void
    {
        $student = User::factory()->create(['is_verified' => true, 'is_active' => true]);
        $failedCredentials = ['email' => 'limited@example.edu', 'password' => 'invalid'];

        foreach (range(1, 6) as $attempt) {
            $this->post(route('login.store'), $failedCredentials)->assertSessionHasErrors('email');
        }

        $this->post(route('admin.login.store'), $failedCredentials)->assertTooManyRequests();

        $this->post(route('login.store'), ['email' => $student->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($student);
    }
}
