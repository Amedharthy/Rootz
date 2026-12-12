<?php

namespace App\Http\Controllers;

use App\Http\Requests\ContactRequest;
use App\Mail\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

class ContactController extends Controller
{
    private const MAX_MESSAGES = 5;

    private const WINDOW = 600;

    /**
     * Deliver an enquiry, and only report success once the mail server has
     * accepted it. Sent inline rather than queued for exactly that reason.
     */
    public function __invoke(ContactRequest $request): RedirectResponse
    {
        if ($request->looksAutomated()) {
            return $this->home();
        }

        $limiterKey = 'contact:'.$request->ip();

        if (RateLimiter::tooManyAttempts($limiterKey, self::MAX_MESSAGES)) {
            return $this->failed('You have sent several messages already. Please wait a few minutes, or email us directly.');
        }

        RateLimiter::hit($limiterKey, self::WINDOW);

        if (! $this->mailIsConfigured()) {
            Log::error('Contact form: MAIL_MAILER does not deliver mail, so the message was refused.');

            return $this->failed();
        }

        try {
            Mail::to(config('mail.contact_to'))->send(new ContactMessage(
                senderName: $request->validated('name'),
                senderEmail: $request->validated('email'),
                body: $request->validated('message'),
            ));
        } catch (Throwable $exception) {
            // Class and code only. The exception text can quote the visitor's
            // address, and their details do not belong in a log.
            Log::error('Contact form: delivery failed.', [
                'exception' => $exception::class,
                'code' => $exception->getCode(),
            ]);

            return $this->failed();
        }

        return $this->home();
    }

    /** The `log` mailer "succeeds" while throwing the message away. */
    private function mailIsConfigured(): bool
    {
        return ! app()->isProduction() || ! in_array(config('mail.default'), ['log', 'array'], true);
    }

    private function home(): RedirectResponse
    {
        return redirect('/', 303);
    }

    private function failed(string $message = 'Your message could not be sent. Please try again, or email us directly.'): RedirectResponse
    {
        return redirect('/', 303)->withErrors(['contact' => $message]);
    }
}
