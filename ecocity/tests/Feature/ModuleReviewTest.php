<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\User;
use App\Services\Booking;
use App\Services\Stats;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ModuleReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_priority_and_aggregates()
    {
        $this->assertSame([29, 6, 1, 10], array_values(Stats::numbers()));
        $this->get('/')->assertViewHas('events', fn ($rows) => $rows->pluck('id')->all() === [1, 2, 3]);
        dbt('events')->whereIn('id', [1, 2])->update(['status' => 'closed']);
        $this->get('/')->assertViewHas('events', fn ($rows) => $rows->pluck('id')->all() === [3, 8, 4]);
    }

    public function test_public_metadata_and_privacy()
    {
        $url = url('/events').'?direction=1';
        $this->get('/events?page=1&direction=1')->assertOk()->assertSee('rel="canonical" href="'.$url.'"', false)->assertSee('property="og:url" content="'.$url.'"', false);
        $this->get('/sitemap.xml')->assertDontSee('/events/7')->assertSee('/events/6')->assertSee('<lastmod>', false);
        $this->get('/robots.txt')->assertSee('Disallow: /events/*/edit');
    }

    public function test_phone_filters_and_excel_output()
    {
        $this->actingAs(User::find(31));
        foreach (['+7 (701) 000-00-01', '87010000001', '7 701 000 00 01', '+77010000001'] as $q) {
            $csv = $this->get('/users/export.csv?'.http_build_query(['q' => $q, 'team_filter' => 'with', 'blocked' => 0]))->streamedContent();
            $this->assertStringContainsString('user01@ecocity.wsk', $csv);
            $this->assertStringNotContainsString('user02@ecocity.wsk', $csv);
        }
    }

    public function test_rejection_and_review_conflict()
    {
        Mail::fake();
        $this->actingAs(User::find(31))->post('/applications/1', ['decision' => 'rejected', 'reason' => 'Мало'])->assertSessionHasErrors('reason');
        $this->post('/applications/1', ['decision' => 'rejected', 'reason' => 'Укажите полные данные'])->assertSessionHasNoErrors();
        Mail::assertSent(Letter::class, 1);
        dbt('users')->where('id', 27)->update(['email' => 'guest1@example.org']);
        $this->post('/applications/2', ['decision' => 'approved'])->assertSessionHasErrors('action');
        $this->assertEquals('pending', rowBy('applications', 2)->status);
    }

    public function test_blocked_session_and_password_rotation()
    {
        $user = User::find(1);
        $this->actingAs($user);
        dbt('sessions')->insert(['id' => 'other', 'user_id' => 1, 'payload' => 'data', 'last_activity' => time()]);
        $this->post('/profile/password', ['current_password' => 'userpass1', 'password' => 'changed123', 'password_confirmation' => 'changed123'])->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('sessions', ['id' => 'other']);
        dbt('users')->where('id', 1)->update(['is_blocked' => true]);
        $this->actingAs($user->fresh())->get('/teams')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_scoped_invites_and_inbox_ids()
    {
        $this->actingAs(User::find(1))->post('/notifications/read/0')->assertNotFound();
        $this->assertSame(2, dbt('notices')->whereNull('read_at')->count());
        $this->post('/teams/1/invitations/0')->assertNotFound();
        $this->post('/teams/1/invitations/1')->assertNotFound();
        $this->assertDatabaseCount('invites', 2);
    }

    public function test_closed_approval_preserves_application()
    {
        $this->actingAs(User::find(21))->post('/teams/4/approved/1')->assertSessionHasErrors(['action' => __('eco.frozen', ['event' => rowBy('events', 4)->name])]);
        $this->assertEquals('pending', rowBy('requests', 1)->status);
        $this->assertDatabaseMissing('memberships', ['active_user' => 27]);
    }

    public function test_read_only_fields_and_deadline()
    {
        $this->actingAs(User::find(31))->get('/events/4/edit')->assertOk()->assertSee('зафиксированы')->assertSee('readonly', false);
        dbt('events')->where('id', 3)->update(['closes' => now()->subMinute()]);
        $this->actingAs(User::find(13))->get('/events/3')->assertSee(__('eco.closed', ['event' => rowBy('events', 3)->name]))->assertDontSee('Отменить регистрацию');
    }

    public function test_real_waitlist_and_admin_removal()
    {
        $this->actingAs(User::find(21))->post('/events/3/wait')->assertSessionHasNoErrors();
        $this->assertEquals(8, Booking::used(3));
        $this->actingAs(User::find(31))->post('/events/3/exclude/4', ['reason' => 'По просьбе капитана'])->assertSessionHasNoErrors();
        $this->assertSame(8, Booking::used(3));
        $this->assertSame('confirmed', rowBy('registrations', 5)->status);
        $this->assertSame(8, dbt('notices')->where('message', 'like', 'Команда исключена%')->count());
        $this->assertSame(8, dbt('notices')->where('message', 'like', 'Ваша команда прошла%')->count());
    }

    public function test_audit_and_notifications_roll_back()
    {
        $before = dbt('notices')->count();
        DB::beginTransaction();
        changeEco('teams', 1, ['description' => 'Temporary']);
        tell([1, 2], 'Temporary');
        DB::rollBack();
        $this->assertDatabaseMissing('audits', ['entity' => 'teams']);
        $this->assertSame($before, dbt('notices')->count());
    }

    public function test_report_csv_totals_and_private_export()
    {
        $this->actingAs(User::find(2))->get('/reports/events/5.csv')->assertForbidden();
        $csv = $this->actingAs(User::find(31))->get('/reports/events/5.csv')->streamedContent();
        foreach (['Команд;2', 'Участников;12', 'Присутствовали;10', 'Посещаемость;83.3%'] as $value) {
            $this->assertStringContainsString($value, $csv);
        }
        $this->assertStringNotContainsString('user05@ecocity.wsk', $csv);
    }

    public function test_no_extra_queries_for_longer_event_list()
    {
        $this->actingAs(User::find(1));
        $this->get('/events');
        $count = function ($path) {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get($path)->assertOk();
            $total = count(DB::getQueryLog());
            DB::disableQueryLog();

            return $total;
        };
        $this->assertEquals($count('/events?status=done'), $count('/events'));
    }
}
