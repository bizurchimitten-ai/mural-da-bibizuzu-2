<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_admin_from_config_and_updates_password(): void
    {
        config(['admin.email' => 'admin@teste.com', 'admin.password' => 'senha-um']);
        $this->seed(AdminUserSeeder::class);

        config(['admin.password' => 'senha-dois']);
        $this->seed(AdminUserSeeder::class);

        $this->assertSame(1, User::count());
        $this->assertTrue(Hash::check('senha-dois', User::first()->password));
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('password.request'));
    }

    public function test_admin_can_log_in_through_panel_path(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect('/'.config('admin.path'));

        $this->assertAuthenticatedAs($user);
    }
}
