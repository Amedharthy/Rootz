<?php

namespace Tests\Feature;

use App\Mail\ContactMessage;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    private const VALID = ['name' => 'Test Visitor', 'email' => 'visitor@example.com', 'message' => 'I would like to buy some lettuce & herbs.'];

    private function submit(array $overrides = [])
    {
        return $this->post('/contact', [...self::VALID, ...$overrides]);
    }

    public function test_a_message_is_delivered_with_the_visitor_in_reply_to(): void
    {
        config(['mail.from' => ['address' => 'inbox@example.com', 'name' => 'ROOTZ'], 'mail.contact_to' => 'inbox@example.com']);

        $this->submit()->assertRedirect('/')->assertSessionHasNoErrors();

        $sent = app('mailer')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('inbox@example.com', $sent->getTo()[0]->getAddress());
        $this->assertSame('inbox@example.com', $sent->getFrom()[0]->getAddress());
        $this->assertSame('visitor@example.com', $sent->getReplyTo()[0]->getAddress());
        $this->assertStringContainsString('lettuce & herbs', $sent->getTextBody());
        $this->assertNull($sent->getHtmlBody());
    }

    public function test_invalid_messages_are_refused(): void
    {
        Mail::fake();

        foreach ([
            'name' => ['', str_repeat('a', 101), "Eve\r\nBcc: all@example.com"],
            'email' => ['', 'nope', 'a b@example.com', str_repeat('a', 250).'@example.com'],
            'message' => ['', 'short', str_repeat('a', 5001)],
        ] as $field => $values) {
            foreach ($values as $value) {
                $this->submit([$field => $value])->assertSessionHasErrors($field);
            }
        }

        Mail::assertNothingSent();
    }

    public function test_a_long_message_is_not_flashed_into_the_cookie_session(): void
    {
        $this->submit(['email' => 'nope', 'message' => str_repeat('a', 4000)])->assertSessionHasErrors('email');

        $this->assertArrayNotHasKey('message', session()->getOldInput());
    }

    public function test_the_honeypot_discards_silently(): void
    {
        Mail::fake();

        $this->submit(['website' => 'https://spam.example'])->assertRedirect('/')->assertSessionHasNoErrors();

        Mail::assertNothingSent();
    }

    public function test_five_messages_per_visitor(): void
    {
        Mail::fake();

        foreach (range(1, 5) as $ignored) {
            $this->submit()->assertSessionHasNoErrors();
        }

        $this->submit()->assertSessionHasErrors('contact');
        Mail::assertSentCount(5);

        $this->travel(11)->minutes();
        $this->submit()->assertSessionHasNoErrors();
        $this->assertSame(6, Mail::sent(ContactMessage::class)->count());
    }

    public function test_a_mail_failure_is_reported_and_logged_without_personal_details(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new RuntimeException('550 visitor@example.com rejected'));

        Log::shouldReceive('error')->once()->withArgs(fn (string $message, array $context) => ! str_contains($message.json_encode($context), 'visitor@example.com'));

        $this->submit()->assertSessionHasErrors('contact');
    }

    public function test_production_never_pretends_the_log_mailer_delivered(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->withoutMiddleware(ValidateCsrfToken::class);
        config(['mail.default' => 'log']);

        $this->submit()->assertSessionHasErrors('contact');
    }

    public function test_it_does_not_touch_the_database(): void
    {
        \DB::enableQueryLog();

        $this->submit()->assertSessionHasNoErrors();

        $this->assertSame([], \DB::getQueryLog());
    }
}
