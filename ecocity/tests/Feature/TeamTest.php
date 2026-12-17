<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use RefreshDatabase;

    public function test_team_pages()
    {
        $this->withoutExceptionHandling();
        $this->actingAs(User::find(1))->get('/teams')->assertOk();
        $this->get('/teams/1')->assertOk()->assertSee('Создать ссылку');
        $this->get('/teams/1/edit')->assertOk();
        $this->actingAs(User::find(31))->get('/users')->assertOk();
    }

    public function test_frozen()
    {
        $this->actingAs(User::find(22))->post('/teams/4/leave')->assertSessionHasErrors();
        $this->assertDatabaseHas('memberships', ['active_user' => 22]);
    }

    public function test_captain()
    {
        $this->actingAs(User::find(1))->post('/teams/1/leave')->assertSessionHasErrors();
        $this->actingAs(User::find(26))->post('/teams/6/leave')->assertSessionHasNoErrors();
        $this->assertNotNull(rowBy('teams', 6)->ended);
    }

    public function test_void()
    {
        $this->actingAs(User::find(1))->post('/teams/1/approved/2')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('requests', ['team_id' => 3, 'user_id' => 28, 'status' => 'void']);
        $this->assertEquals(13, Booking::used(1));
        $this->assertCount(6, Booking::roster(5));
    }

    public function test_rollback()
    {
        dbt('events')->where('id', 1)->update(['capacity' => 12]);
        $this->actingAs(User::find(1))->post('/teams/1/approved/2')->assertSessionHasErrors();
        $this->assertDatabaseMissing('memberships', ['active_user' => 28]);
        $this->assertDatabaseHas('requests', ['id' => 2, 'status' => 'pending']);
    }

    public function test_invite()
    {
        $url = '/invite/TESTINVITE000000000000000000000000000000';
        $this->get($url.'2')->assertNotFound()->assertSee(__('eco.invite'));
        $this->get($url.'1')->assertOk();
        $this->post('/register', ['name' => 'Анна Ли', 'phone' => '87011111111', 'email' => 'ann@example.org', 'password' => 'example1', 'password_confirmation' => 'example1'])->assertRedirect($url.'1');
        $this->post($url.'1')->assertRedirect('/teams/2');
        dbt('invites')->update(['uses' => 5]);
        $this->get($url.'1')->assertNotFound();
    }
}
