<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(): User
    {
        return User::create(['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123']);
    }

    public function test_register_returns_profile_and_token_and_hashes_password(): void
    {
        $res = $this->postJson('/api/register', ['name' => 'Rani', 'email' => ' Rani@X.test ', 'password' => 'rahasia123'])
            ->assertStatus(201)
            ->assertJsonPath('user.email', 'rani@x.test')
            ->assertJsonMissingPath('user.password');

        $this->assertNotEmpty($res->json('token'));
        $stored = User::first()->password;
        $this->assertNotSame('rahasia123', $stored);
        $this->assertTrue(Hash::check('rahasia123', $stored));
    }

    public function test_register_validates_fields_with_indonesian_messages(): void
    {
        $this->makeUser();

        $this->postJson('/api/register', ['name' => '', 'email' => 'RANI@x.test', 'password' => 'pendek'])
            ->assertStatus(422)
            ->assertJsonPath('errors.name', 'Nama wajib diisi.')
            ->assertJsonPath('errors.email', 'Email sudah terdaftar.')
            ->assertJsonPath('errors.password', 'Password minimal 8 karakter.');
    }

    public function test_login_succeeds_case_insensitively(): void
    {
        $this->makeUser();

        $this->postJson('/api/login', ['email' => 'RANI@x.test', 'password' => 'rahasia123'])
            ->assertOk()
            ->assertJsonPath('user.name', 'Rani')
            ->assertJsonStructure(['user' => ['id', 'name', 'email'], 'token']);
    }

    public function test_login_failure_message_does_not_reveal_whether_email_exists(): void
    {
        $this->makeUser();

        $wrongPassword = $this->postJson('/api/login', ['email' => 'rani@x.test', 'password' => 'salah'])->assertStatus(401)->json();
        $unknownEmail = $this->postJson('/api/login', ['email' => 'siapa@x.test', 'password' => 'salah'])->assertStatus(401)->json();

        $this->assertSame($wrongPassword, $unknownEmail);
        $this->assertSame('Email atau password salah.', $wrongPassword['message']);
    }

    public function test_login_is_blocked_after_five_failed_attempts(): void
    {
        $this->makeUser();

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', ['email' => 'rani@x.test', 'password' => 'salah'])->assertStatus(401);
        }

        // Password benar pun ditolak selama masih diblokir.
        $this->postJson('/api/login', ['email' => 'rani@x.test', 'password' => 'rahasia123'])
            ->assertStatus(429)
            ->assertJsonPath('message', 'Terlalu banyak percobaan. Coba lagi nanti.');
    }

    public function test_me_requires_token_and_returns_profile(): void
    {
        $this->getJson('/api/me')->assertStatus(401);

        $token = $this->postJson('/api/register', ['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123'])->json('token');

        $this->withToken($token)->getJson('/api/me')
            ->assertOk()
            ->assertExactJson(['id' => User::first()->id, 'name' => 'Rani', 'email' => 'rani@x.test']);
    }

    public function test_logout_revokes_the_token(): void
    {
        $token = $this->postJson('/api/register', ['name' => 'Rani', 'email' => 'rani@x.test', 'password' => 'rahasia123'])->json('token');

        $this->withToken($token)->postJson('/api/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // Lupakan user yang tersimpan di guard agar request berikutnya benar-benar memeriksa token lagi.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertStatus(401);
    }
}
