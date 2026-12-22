<?php
namespace App\Core;

final class Mailer
{
    public static function send(string $to, string $subject, string $html): bool
    {
        $from = (string)env('MAIL_FROM', 'no-reply@localhost');
        $name = (string)env('MAIL_FROM_NAME', 'EB Sales Center');
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/html; charset=UTF-8',
            'From: =?UTF-8?B?' . base64_encode($name) . '?= <' . $from . '>',
        ];
        $ok = false;
        if (env('MAIL_DRIVER', 'mail') === 'mail') {
            $ok = @mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $html, implode("\r\n", $headers));
        }
        if (!$ok) {
            // Development / hosts without mail(): keep the message so links remain reachable by the owner.
            @file_put_contents(
                STORAGE . '/logs/mail.log',
                '[' . date('c') . "] TO: $to | SUBJECT: $subject\n" . strip_tags(str_replace(['<br>', '</p>'], "\n", $html)) . "\n\n",
                FILE_APPEND | LOCK_EX
            );
        }
        return $ok;
    }
}
