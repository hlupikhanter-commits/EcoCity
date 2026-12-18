<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function asUser($id = 31)
    {
        return $this->actingAs(User::find($id));
    }

    private function setEvent($id, $data)
    {
        dbt('events')->where('id', $id)->update($data);
    }

    public function test_permissions()
    {
        $this->asUser(2);
        foreach (['/events/new', '/users', '/audit'] as $path) {
            $this->get($path)->assertForbidden();
        }
        $this->post('/events/1/status', ['status' => 'closed'])->assertForbidden();
    }

    public function test_hidden()
    {
        $this->asUser(2)->get('/events/7')->assertNotFound();
    }

    public function test_management()
    {
        $this->withoutExceptionHandling();
        $this->asUser();
        foreach (['/events/new', '/events/3/edit', '/events/1', '/events/5', '/events/7', '/events/6'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->asUser(1)->get('/events/3')->assertSee('Позиция 1');
    }

    public static function invalid(): array
    {
        $cases = [];
        foreach ([7 => ['draft', 'closed', 'done'], 1 => ['draft', 'open', 'done'], 4 => ['draft', 'closed', 'open'], 5 => ['draft', 'open', 'closed', 'cancelled', 'done'], 6 => ['draft', 'open', 'closed', 'cancelled', 'done']] as $id => $list) {
            foreach ($list as $to) {
                $cases[] = [$id, $to];
            }
        }

        return $cases;
    }

    #[DataProvider('invalid')]
    public function test_illegal($id, $to)
    {
        $this->asUser()->post("/events/$id/status", ['status' => $to, 'reason' => 'Недопустимая операция'])->assertSessionHasErrors('action');
    }

    public function test_early_finish()
    {
        $this->asUser()->post('/events/4/status', ['status' => 'done'])->assertSessionHasErrors('action');
    }

    public function test_space()
    {
        $this->assertSame(12, Booking::used(1));
        $this->setEvent(1, ['capacity' => 13]);
        $this->asUser(21)->post('/events/1/register')->assertSessionHasErrors('action');
        $this->assertSame(12, Booking::used(1));
    }

    public function test_overlap()
    {
        $this->asUser(1)->post('/events/2/register')->assertSessionHasErrors('action');
    }

    public function test_minimum()
    {
        $this->asUser(26)->post('/events/1/register')->assertSessionHasErrors('action');
    }

    public function test_clock()
    {
        $this->setEvent(1, ['closes' => now()->subMinute()]);
        $this->asUser(21)->post('/events/1/register')->assertSessionHasErrors('action');
    }

    public function test_waitlist()
    {
        $this->asUser(13)->post('/events/3/withdraw')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('registrations', ['id' => 5, 'status' => 'confirmed']);
        $this->assertSame(5, Booking::used(3));
        $this->assertDatabaseHas('notices', ['user_id' => 5]);
    }

    public function test_skip_large_team()
    {
        $this->asUser(21)->post('/events/3/wait')->assertSessionHasNoErrors();
        $this->setEvent(3, ['capacity' => 11]);
        DB::transaction(fn () => Booking::promote(rowBy('events', 3, true)));
        $this->assertDatabaseHas('registrations', ['id' => 5, 'status' => 'waiting']);
        $this->assertDatabaseHas('registrations', ['event_id' => 3, 'team_id' => 4, 'status' => 'confirmed']);
    }

    public function test_cancellation()
    {
        Queue::fake();
        $this->asUser()->post('/events/3/status', ['status' => 'cancelled', 'reason' => 'Штормовое предупреждение'])->assertSessionHasNoErrors();
        $this->assertEquals(2, dbt('registrations')->where('event_id', 3)->where('status', 'cancelled')->count());
        Queue::assertPushed(SendQueuedMailable::class, 13);
    }

    public function test_stale()
    {
        $e = rowBy('events', 3);
        $data = collect($e)->only(['direction_id', 'capacity', 'address', 'description', 'version'])->all();
        foreach (['starts', 'ends', 'opens', 'closes'] as $key) {
            $data[$key] = localdate($e->$key, 'Y-m-d\TH:i');
        }
        $this->asUser()->put('/events/3', ['name' => 'Новая акция'] + $data)->assertSessionHasNoErrors();
        $this->put('/events/3', ['name' => 'Другая акция'] + $data)->assertSessionHasErrors(['action' => __('eco.version')]);
        $this->assertEquals('Новая акция', rowBy('events', 3)->name);
    }

    public function test_scheduler()
    {
        $this->setEvent(3, ['closes' => now()->subMinute()]);
        $this->artisan('events:close-registrations')->assertSuccessful();
        $this->assertEquals('expired', rowBy('registrations', 5)->status);
        $this->artisan('events:close-registrations')->expectsOutput('Закрыто мероприятий — 0')->assertSuccessful();
        $this->assertEquals('closed', rowBy('events', 3)->status);
    }
}
