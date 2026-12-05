<?php

namespace App\Services;

use App\Models\OutboxMessage;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Every e-mail and SMS the app sends goes through here.
 *
 * The message is e-mailed with the configured mailer (the demo uses the "log"
 * mailer, so nothing leaves the machine) and a copy is kept in the person's
 * in-app "Messages" page, so the whole flow can be shown without a mail server.
 */
class Outbox
{
    public function email(User $to, string $subject, string $body, ?string $actionUrl = null, ?string $actionLabel = null): OutboxMessage
    {
        $text = $body.($actionUrl ? "\n\n{$actionLabel}: {$actionUrl}" : '');
        Mail::raw($text, fn ($mail) => $mail->to($to->email)->subject($subject));

        return $this->store($to, 'email', $subject, $body, $actionUrl, $actionLabel);
    }

    /** Demo: there is no SMS provider. The text is only kept in the in-app messages. */
    public function sms(User $to, string $text): OutboxMessage
    {
        return $this->store($to, 'sms', 'SMS to '.$to->phone, $text);
    }

    private function store(User $to, string $channel, string $subject, string $body, ?string $actionUrl = null, ?string $actionLabel = null): OutboxMessage
    {
        return OutboxMessage::create([
            'user_id' => $to->id, 'channel' => $channel, 'subject' => $subject, 'body' => $body,
            'action_url' => $actionUrl, 'action_label' => $actionLabel, 'created_at' => now(),
        ]);
    }
}
