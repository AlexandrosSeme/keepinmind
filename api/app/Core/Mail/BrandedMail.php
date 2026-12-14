<?php

declare(strict_types=1);

namespace App\Core\Mail;

/**
 * Renders the shared IronYard-styled HTML email used by every plain-text
 * mail that was previously sent with Mail::raw().
 */
final class BrandedMail
{
    /**
     * @param  array<int, string>  $lines
     * @param  array{url: string, label: string}|null  $action
     */
    public static function html(
        string $title,
        array $lines,
        ?array $action = null,
        string $kicker = 'Membership update',
        bool $alert = false,
        ?string $unsubscribeUrl = null,
    ): string {
        return view('mail.branded', [
            'appName' => (string) config('app.name'),
            'title' => $title,
            'kicker' => $kicker,
            'lines' => $lines,
            'action' => $action,
            'alert' => $alert,
            'unsubscribeUrl' => $unsubscribeUrl,
        ])->render();
    }
}
