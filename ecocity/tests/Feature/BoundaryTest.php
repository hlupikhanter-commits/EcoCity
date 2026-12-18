<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BoundaryTest extends TestCase
{
    use RefreshDatabase;

    public function test_timezone_and_cooldown()
    {
        $this->assertSame('+00:00', DB::selectOne('select @@session.time_zone as zone')->zone);
        $this->assertSame(localdate(now(), 'H:i'), now(cfg('zone'))->format('H:i'));
        $this->assertTrue(now()->subHours(3)->lt(rowBy('requests', 4)->updated_at));
    }

    public function test_open_and_close_again()
    {
        $this->actingAs(User::find(31));
        $this->post('/events/1/status', ['status' => 'closed'])->assertSessionHasNoErrors();
        $this->post('/events/1/status', ['status' => 'open'])->assertSessionHasErrors('action');
        dbt('events')->where('id', 1)->update(['closes' => now()->addDays(6)]);
        $this->post('/events/1/status', ['status' => 'open'])->assertSessionHasNoErrors();
        $this->assertEquals('open', rowBy('events', 1)->status);
    }

    public function test_controls_and_http_headers()
    {
        $this->get('/logout')->assertStatus(405);
        $this->get('/events/7')->assertNotFound()->assertHeader('X-Frame-Options', 'DENY');
        $this->get('/volunteer')->assertSee('type="hidden" hidden', false);
        $this->get('/teams')->assertRedirect('/login');
        $this->get('/events/1')->assertSee('Регистрация открыта');
        $this->get('/events/8')->assertSee('Регистрация начнётся');
    }

    public function test_configuration_controls_size()
    {
        config(['ecocity.min_team_size' => 4]);
        $this->actingAs(User::find(21))->post('/events/2/register')->assertSessionHasErrors(['action' => __('eco.min', ['min' => 4])]);
    }

    public function test_no_tokens_in_audit()
    {
        $this->actingAs(User::find(1))->post('/teams/1/invitations')->assertSessionHas('link');
        $this->assertStringNotContainsString('digest', dbt('audits')->latest('id')->value('after_data'));
    }

    public function test_expired_tokens_return_404_on_post()
    {
        $this->actingAs(User::find(27))->post('/invite/TESTINVITE0000000000000000000000000000002')->assertNotFound();
    }
}
