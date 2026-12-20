<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Notifications\TestEmail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

/**
 * Lets the super-admin check the mail settings from the browser (mail.manage), the same check as `php artisan afisab:test-mail`.
 *
 * "Send now" goes out inside the request so the real error from the mail server is shown. "Send through the queue" takes the
 * path every real email takes, so it also proves the queue worker is running. The password is never shown, only whether one is set.
 */
class MailTestController extends Controller
{
    public function index(Request $request): View
    {
        $mailer = (string) config('mail.default');
        $smtp = config('mail.mailers.smtp', []);

        $warnings = [];
        if (in_array($mailer, ['log', 'array'], true)) {
            $warnings[] = "The mailer is \"{$mailer}\": emails are written to the log and nobody receives them. Set MAIL_MAILER=smtp (or another real mailer) in the environment file.";
        }
        if (Str::endsWith((string) config('mail.from.address'), ['@example.com', '@example.org'])) {
            $warnings[] = 'The "from" address is a placeholder. Set MAIL_FROM_ADDRESS to an address on your own domain, or mail may be rejected or sent to spam.';
        }
        if ($mailer === 'smtp' && in_array($smtp['host'] ?? '', ['127.0.0.1', 'localhost', ''], true) && app()->isProduction()) {
            $warnings[] = 'SMTP is pointing at this same server ('.($smtp['host'] ?? '').'). That only works if a mail server is running here.';
        }
        if ($mailer === 'smtp' && ! empty($smtp['username']) && empty($smtp['password'])) {
            $warnings[] = 'An SMTP username is set but the password is empty.';
        }

        return view('admin.mail-test', [
            'settings' => [
                'Mailer' => $mailer,
                'From' => config('mail.from.name').' <'.config('mail.from.address').'>',
                'SMTP host' => $mailer === 'smtp' ? ($smtp['host'] ?? '').':'.($smtp['port'] ?? '') : null,
                'Encryption' => $mailer === 'smtp' ? ($smtp['scheme'] ?? null) ?: (($smtp['port'] ?? null) == 465 ? 'smtps (implicit TLS)' : 'automatic (STARTTLS when offered)') : null,
                'SMTP username' => $mailer === 'smtp' ? ($smtp['username'] ?? null) ?: 'none' : null,
                'SMTP password' => $mailer === 'smtp' ? (! empty($smtp['password']) ? 'set (hidden)' : 'not set') : null,
                'Queue connection' => (string) config('queue.default'),
            ],
            'warnings' => $warnings,
            'defaultTo' => $request->user()->email,
        ]);
    }

    public function send(Request $request): RedirectResponse
    {
        $data = $request->validate(['to' => ['required', 'email:rfc', 'max:150'], 'mode' => ['required', 'in:now,queue']]);
        $to = $data['to'];

        if ($data['mode'] === 'queue') {
            Notification::route('mail', $to)->notify(new TestEmail);
            activity()->causedBy($request->user())->withProperties(['to' => $to, 'mode' => 'queue'])->log('Test email queued');

            return back()->withInput()->with('status', "A test email to {$to} was put on the queue. It arrives within a minute if the queue worker is running. If it does not, open the Job queue page.");
        }

        try {
            Notification::route('mail', $to)->notifyNow(new TestEmail);
        } catch (Throwable $e) {
            activity()->causedBy($request->user())->withProperties(['to' => $to, 'mode' => 'now', 'error' => Str::limit($e->getMessage(), 300)])->log('Test email failed');

            return back()->withInput()->withErrors(['mail' => 'The mail server did not accept the message: '.Str::limit(preg_replace('/\s+/', ' ', strip_tags($e->getMessage())), 600)]);
        }
        activity()->causedBy($request->user())->withProperties(['to' => $to, 'mode' => 'now'])->log('Test email sent');

        $note = in_array(config('mail.default'), ['log', 'array'], true) ? ' The mailer is "'.config('mail.default').'", so nothing was actually delivered.' : ' Check the inbox (and spam) to confirm it arrived.';

        return back()->withInput()->with('status', "The mail server accepted the test email for {$to}.".$note);
    }
}
