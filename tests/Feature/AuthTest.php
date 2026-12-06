<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_admin_can_log_in_and_open_the_dashboard(): void
    {
        User::factory()->create([
            'username' => 'admin',
            'password' => 'secret-pass',
            'fullname' => 'Administrator',
        ]);

        $this->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret-pass',
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertOk()->assertSee('Dashboard');
    }

    public function test_account_locks_after_three_failed_passwords(): void
    {
        User::factory()->create([
            'username' => 'admin',
            'password' => 'secret-pass',
        ]);

        foreach (range(1, 3) as $attempt) {
            $this->from('/admin/login')->post('/admin/login', [
                'username' => 'admin',
                'password' => 'wrong-pass',
            ])->assertRedirect('/admin/login');
        }

        $this->from('/admin/login')->post('/admin/login', [
            'username' => 'admin',
            'password' => 'secret-pass',
        ])->assertRedirect('/admin/login')
            ->assertSessionHasErrors('username');

        $this->assertGuest();
    }
}
