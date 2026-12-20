<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\TestEmail;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class MailTestPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
    }

    private function director(): User
    {
        return User::factory()->create()->assignRole('super-admin');
    }

    public function test_only_the_super_admin_can_open_or_use_it(): void
    {
        Notification::fake();
        foreach (['accounts', 'compliance', 'hr', 'sales', 'investor'] as $role) {
            $user = User::factory()->create()->assignRole($role);
            $this->actingAs($user)->get(route('admin.mail-test'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.mail-test.send'), ['to' => 'a@example.com', 'mode' => 'now'])->assertForbidden();
        }
        Notification::assertNothingSent();
        auth()->logout();
        $this->get(route('admin.mail-test'))->assertRedirect();
    }

    public function test_the_page_shows_settings_warns_about_the_log_mailer_and_never_shows_the_password(): void
    {
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => 'mail.afisab.test', 'mail.mailers.smtp.port' => 587, 'mail.mailers.smtp.username' => 'info@afisab.test', 'mail.mailers.smtp.password' => 'S3CRET-PASSWORD']);
        $this->actingAs($this->director())->get(route('admin.mail-test'))->assertOk()
            ->assertSee('mail.afisab.test:587')->assertSee('info@afisab.test')->assertSee('set (hidden)')->assertDontSee('S3CRET-PASSWORD');

        config(['mail.default' => 'log']);
        $this->actingAs($this->director())->get(route('admin.mail-test'))->assertOk()->assertSee('nobody receives them');
    }

    public function test_send_now_delivers_immediately_and_is_audited(): void
    {
        Notification::fake();
        $this->actingAs($this->director())->post(route('admin.mail-test.send'), ['to' => 'me@example.com', 'mode' => 'now'])
            ->assertSessionHas('status')->assertSessionHasNoErrors();

        Notification::assertSentOnDemand(TestEmail::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'me@example.com');
        $this->assertSame('Test email sent', Activity::latest('id')->first()->description);
    }

    public function test_the_queue_option_queues_it(): void
    {
        Notification::fake();
        $this->actingAs($this->director())->post(route('admin.mail-test.send'), ['to' => 'me@example.com', 'mode' => 'queue'])->assertSessionHas('status');

        Notification::assertSentOnDemand(TestEmail::class);
        $this->assertSame('Test email queued', Activity::latest('id')->first()->description);
    }

    public function test_a_refusal_from_the_mail_server_is_shown_not_thrown(): void
    {
        Notification::shouldReceive('route')->andReturnSelf();
        Notification::shouldReceive('notifyNow')->andThrow(new \RuntimeException("Connection could not be established with host mail.afisab.test:587"));

        $this->actingAs($this->director())->post(route('admin.mail-test.send'), ['to' => 'me@example.com', 'mode' => 'now'])
            ->assertSessionHasErrors('mail');
        $this->assertSame('Test email failed', Activity::latest('id')->first()->description);
    }

    public function test_the_address_must_be_valid_and_the_page_is_in_the_menu(): void
    {
        $director = $this->director();
        $this->actingAs($director)->post(route('admin.mail-test.send'), ['to' => 'not-an-email', 'mode' => 'now'])->assertSessionHasErrors('to');
        $this->actingAs($director)->get(route('admin.queue'))->assertSee('Mail test');
        $this->actingAs(User::factory()->create()->assignRole('accounts'))->get(route('admin.dashboard'))->assertDontSee('Mail test');
    }
}
