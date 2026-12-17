<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_forms(): void
    {
        $this->withoutExceptionHandling();
        foreach (['/', '/login', '/register'] as $p) {
            $this->get($p)->assertOk();
        }
    }

    public function test_phone(): void
    {
        $this->post('/register', $this->data())->assertRedirect('/teams');
        $this->assertDatabaseHas('users', ['phone' => '+77011234567']);
        $this->get('/profile')->assertOk();
    }

    public function test_duplicate_email(): void
    {
        $this->post('/register', $this->data());
        $this->post('/logout');
        $this->post('/register', ['email' => '  NEW@Example.org ', 'phone' => '87010000111'] + $this->data())->assertSessionHasErrors('email');
    }

    private function data(): array
    {
        return ['name' => 'Анна Ли', 'phone' => '+7 (701) 123-45-67', 'email' => 'new@example.org', 'password' => 'example1', 'password_confirmation' => 'example1'];
    }
}
