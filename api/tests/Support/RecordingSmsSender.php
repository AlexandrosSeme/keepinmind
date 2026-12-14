<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Modules\Notifications\Channels\SmsSender;

/**
 * Test double for the SMS gateway. Records every message so feature tests can
 * read the one-time code that would have reached the member's phone.
 */
final class RecordingSmsSender implements SmsSender
{
    /** @var array<int, array{to: string, message: string}> */
    public array $messages = [];

    public function send(string $to, string $message): void
    {
        $this->messages[] = ['to' => $to, 'message' => $message];
    }

    public function lastMessage(): ?string
    {
        $last = end($this->messages);

        return $last === false ? null : $last['message'];
    }

    public function lastCode(): ?string
    {
        $message = $this->lastMessage();

        if ($message === null) {
            return null;
        }

        return preg_match('/\b(\d{6})\b/', $message, $matches) === 1
            ? $matches[1]
            : null;
    }
}
