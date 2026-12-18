<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Fortify\Features;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->skipUnlessFortifyHas(Features::registration());
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get(route('register'));

        $response->assertOk();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'John Doe',
            'username' => 'johndoe',
            'email' => 'test@example.com',
            'nik' => '1234567890123456',
            'phone' => '081234567890',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertRedirect(route('login', absolute: false))
            ->assertSessionHas('status');

        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'username' => 'johndoe',
            'nik' => '1234567890123456',
            'phone' => '081234567890',
            'role' => 'pasien',
        ]);
    }

    public function test_registration_rejects_duplicate_usernames_and_niks(): void
    {
        User::factory()->create([
            'username' => 'johndoe',
            'nik' => '1234567890123456',
        ]);

        $response = $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Jane Doe',
            'username' => 'JOHNDOE',
            'email' => 'jane@example.com',
            'nik' => '1234567890123456',
            'phone' => '081234567891',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasErrors(['username', 'nik']);
    }
}
