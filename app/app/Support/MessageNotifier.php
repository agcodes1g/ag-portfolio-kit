<?php

namespace App\Support;

use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Emails a stored contact message to the admins who asked for it. The message is already saved in the app before this
 * runs, so a mail problem can never lose it or show the visitor an error: it is logged and flagged on the message.
 */
class MessageNotifier
{
    public static function send(ContactMessage $message): void
    {
        if (! MessageSettings::emailEnabled() || ! ($recipients = MessageSettings::recipients())) {
            return;
        }

        $subject = 'New portfolio message from '.Str::limit(preg_replace('/[\r\n]+/', ' ', $message->name), 60);
        $body = "New message from {$message->name} <{$message->email}>\n\n{$message->message}\n\n(Also stored in Admin -> Messages)";
        $failed = false;

        // One mail per recipient: admins do not see each other's addresses, and one bad address does not stop the rest.
        foreach ($recipients as $to) {
            try {
                Mail::raw($body, fn ($m) => $m->to($to)->replyTo($message->email, $message->name)->subject($subject));
            } catch (\Throwable $e) {
                report($e);
                $failed = true;
            }
        }

        $message->forceFill(['notify_status' => $failed ? 'failed' : 'sent'])->save();
    }
}
