<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_public_pages(): void
    {
        $this->withoutExceptionHandling();
        foreach (['/', '/about', '/volunteer', '/events', '/events/1', '/sitemap.xml', '/robots.txt'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->get('/events')->assertSee('занято 12, свободно 8')->assertDontSee('Озеленение школьного двора');
        $this->actingAs(User::find(31))->get('/applications')->assertOk();
    }

    public function test_review(): void
    {
        Mail::fake();
        $this->actingAs(User::find(31))->post('/applications/2', ['decision' => 'approved'])->assertRedirect();
        $this->assertDatabaseHas('users', ['temporary' => 1, 'email' => 'guest1@example.org']);
        $this->assertDatabaseHas('requests', ['team_id' => 4, 'user_id' => dbt('users')->where('email', 'guest1@example.org')->value('id')]);
        Mail::assertSent(Letter::class);
    }
}
