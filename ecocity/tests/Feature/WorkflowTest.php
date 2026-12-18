<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_volunteer_submission_and_bot_filter()
    {
        $this->post('/volunteer', ['website' => 'trap'])->assertRedirect('/volunteer/thanks');
        $this->assertDatabaseCount('applications', 5);
        $data = ['name' => 'Ирина Ли', 'email' => 'NEW@example.org', 'phone' => '8 707 111 22 11', 'consent' => '1', 'direction_id' => 2, 'format' => 'solo', 'team' => 'Ignored', 'times' => ['morning', 'weekend']];
        $this->post('/volunteer', $data)->assertRedirect('/volunteer/thanks');
        $this->assertDatabaseHas('applications', ['email' => 'new@example.org', 'team' => null, 'phone' => '+77071112211']);
        $this->post('/volunteer', $data)->assertSessionHasErrors('email');
        config(['ecocity.volunteer_form_rate_limit' => 1]);
        $this->post('/volunteer', ['email' => 'second@example.org'] + $data)->assertStatus(429);
    }

    public function test_blocked_account_and_rate_limit()
    {
        $this->post('/login', ['email' => 'user30@ecocity.wsk', 'password' => 'userpass1'])->assertSessionHasErrors(['email' => __('eco.blocked')]);
        $this->assertGuest();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'wrong'])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => 'user01@ecocity.wsk', 'password' => 'userpass1'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_blocks_and_protects_teams()
    {
        $this->actingAs(User::find(31));
        $this->post('/users/1/block', ['block' => 1, 'reason' => 'Проверка'])->assertSessionHasErrors('action');
        $this->post('/users/32/block', ['block' => 1, 'reason' => 'Проверка'])->assertForbidden();
        $this->post('/users/26/block', ['block' => 1, 'reason' => 'Проверка'])->assertSessionHasNoErrors();
        $this->assertNotNull(rowBy('teams', 6)->ended);
        $this->assertDatabaseHas('users', ['id' => 26, 'is_blocked' => 1]);
    }

    public function test_transfer_and_invitation()
    {
        $this->actingAs(User::find(1));
        $this->post('/teams/1/invitations')->assertSessionHas('link');
        $this->post('/teams/1/transfer/2', ['current_password' => 'userpass1'])->assertSessionHasNoErrors();
        $this->assertEquals(2, rowBy('teams', 1)->captain_id);
        $this->assertDatabaseHas('notices', ['user_id' => 2]);
    }

    public function test_cooldown_and_team_uniqueness()
    {
        $this->actingAs(User::find(29));
        $this->post('/teams/2/apply')->assertSessionHasErrors('action');
        $this->post('/teams', ['name' => '  ЗЕЛЁНЫЙ   патруль '])->assertSessionHasErrors('name');
        $this->post('/teams', ['name' => 'Команда   двора'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('teams', ['name' => 'Команда двора', 'captain_id' => 29]);
    }

    public function test_temporary_password()
    {
        Mail::fake();
        $this->actingAs(User::find(31))->post('/applications/1', ['decision' => 'approved'])->assertSessionHasNoErrors();
        $this->post('/applications/1', ['decision' => 'approved'])->assertSessionHasErrors('action');
        $this->actingAs(User::where('email', 'guest0@example.org')->firstOrFail())->get('/events')->assertRedirect('/profile/password');
        $this->get('/profile/password')->assertOk();
    }

    public function test_upload_and_publish()
    {
        Storage::fake('public');
        $this->actingAs(User::find(31));
        $data = ['name' => 'Весенняя акция', 'address' => 'Астана', 'direction_id' => 1, 'description' => str_repeat('Уборка парка. ', 5), 'capacity' => 30, 'image' => UploadedFile::fake()->image('event.jpg', 900, 600)];
        foreach (['opens' => 1, 'closes' => 2, 'starts' => 3, 'ends' => 4] as $key => $h) {
            $data[$key] = now(cfg('zone'))->addHours($h)->format('Y-m-d\TH:i');
        }
        $this->post('/events', $data)->assertSessionHasNoErrors();
        $e = dbt('events')->where('name', $data['name'])->first();
        foreach (['small' => [400, 225], 'large' => [1200, 675]] as $s => $dims) {
            $this->assertEquals($dims, array_slice(getimagesizefromstring(Storage::disk('public')->get($e->image.'-'.$s.'.webp')), 0, 2));
        }
        $this->post('/events/'.$e->id.'/status', ['status' => 'open'])->assertSessionHasNoErrors();
        $this->assertEquals('open', rowBy('events', $e->id)->status);
    }

    public function test_attendance_deadline_and_cache()
    {
        $this->actingAs(User::find(31));
        $this->get('/');
        $this->post('/events/5/attendance')->assertSessionHasErrors('action');
        dbt('events')->where('id', 5)->update(['ends' => now()->subDay(), 'starts' => now()->subHours(26)]);
        $this->post('/events/5/attendance')->assertSessionHasNoErrors();
        $this->assertFalse(Cache::has('stats'));
        $this->assertEquals(0, dbt('participants')->where('present', 1)->count());
    }
}
