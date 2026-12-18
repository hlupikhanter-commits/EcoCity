<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_lists()
    {
        $this->withoutExceptionHandling();
        $this->actingAs(User::find(31))->get('/reports?event=5')->assertOk()->assertSee('83.3%')->assertSee('Отсутствовал');
        foreach (['/users/export.csv', '/reports/events/5.csv'] as $url) {
            $this->assertStringStartsWith("\xef\xbb\xbf", $this->get($url)->streamedContent());
        }
        $this->get('/audit')->assertOk();
    }

    public function test_inbox()
    {
        $this->actingAs(User::find(2))->post('/notifications/read/2')->assertNotFound();
        $this->actingAs(User::find(1))->get('/notifications')->assertOk();
        $this->post('/notifications/read')->assertRedirect();
        $this->assertEquals(0, dbt('notices')->whereNull('read_at')->count());
    }

    public function test_snapshot()
    {
        $this->actingAs(User::find(5))->get('/profile')->assertDontSee('Весенняя уборка набережной');
    }
}
