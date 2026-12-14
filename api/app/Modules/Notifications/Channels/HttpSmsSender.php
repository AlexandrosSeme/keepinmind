<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Channels;

use App\Modules\Notifications\Exceptions\SmsDeliveryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Production SMS driver: posts to a generic HTTP SMS gateway configured
 * through config/sms.php (SMS_HTTP_* environment variables). Supports the
 * two API styles in common use:
 *
 *   - JSON bodies (Routee, SMSFactor, generic webhooks) — SMS_HTTP_FORMAT=json
 *   - form-encoded bodies (Twilio) — SMS_HTTP_FORMAT=form
 *
 * The payload template carries literal {to} / {message} placeholders that are
 * replaced per message, so any provider request shape can be expressed
 * without code changes. Delivery failures raise SmsDeliveryException so the
 * caller (NotificationService) can decide how to surface them.
 */
class HttpSmsSender implements SmsSender
{
    public function send(string $to, string $message): void
    {
        $endpoint = (string) (config('sms.http.endpoint') ?? '');

        if ($endpoint === '') {
            throw SmsDeliveryException::notConfigured();
        }

        $format = (string) config('sms.http.format', 'json');
        $payload = $this->resolvePayload($to, $message);

        $request = Http::timeout((int) config('sms.http.timeout', 10))
            ->withHeaders($this->resolveHeaders());

        $response = $format === 'form'
            ? $request->asForm()->post($endpoint, $payload)
            : $request->asJson()->post($endpoint, $payload);

        if ($response->failed()) {
            throw SmsDeliveryException::gatewayFailed(
                sprintf('HTTP %d — %s', $response->status(), (string) $response->body()),
            );
        }
    }

    /**
     * Replaces the {to} / {message} placeholders in the configured payload
     * template with the actual values.
     *
     * @return array<string, string>
     */
    private function resolvePayload(string $to, string $message): array
    {
        /** @var array<string, string> $template */
        $template = config('sms.http.payload', []);

        return array_map(
            static fn (string $value): string => str_replace(
                ['{to}', '{message}'],
                [$to, $message],
                $value,
            ),
            $template,
        );
    }

    /**
     * @return array<string, string>
     */
    private function resolveHeaders(): array
    {
        $raw = (string) (config('sms.http.headers') ?? '');

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return [];
        }

        return array_map(
            static fn ($value): string => (string) $value,
            $decoded,
        );
    }
}
