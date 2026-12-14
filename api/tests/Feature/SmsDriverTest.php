<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Modules\Notifications\Channels\HttpSmsSender;
use App\Modules\Notifications\Channels\LogSmsSender;
use App\Modules\Notifications\Channels\SmsDriverFactory;
use App\Modules\Notifications\Channels\SmsSender;
use App\Modules\Notifications\Exceptions\SmsDeliveryException;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class SmsDriverTest extends TestCase
{
    #[Test]
    public function the_log_driver_is_the_default_binding(): void
    {
        config()->set('sms.driver', 'log');

        $this->assertInstanceOf(LogSmsSender::class, $this->app->make(SmsSender::class));
    }

    #[Test]
    public function the_http_driver_resolves_to_the_gateway_sender(): void
    {
        config()->set('sms.driver', 'http');

        $this->assertInstanceOf(HttpSmsSender::class, $this->app->make(SmsSender::class));
    }

    #[Test]
    public function the_http_driver_posts_the_templated_payload_as_json(): void
    {
        Http::fake(['sms.example.test/*' => Http::response(['status' => 'ok'], 200)]);

        config()->set('sms.driver', 'http');
        config()->set('sms.http.endpoint', 'https://sms.example.test/v1/send');
        config()->set('sms.http.format', 'json');
        config()->set('sms.http.headers', json_encode(['Authorization' => 'Bearer secret-token']));

        $sender = $this->app->make(SmsSender::class);
        $sender->send('+306900000000', 'Your membership expires tomorrow.');

        Http::assertSent(function ($request) {
            $this->assertSame('https://sms.example.test/v1/send', $request->url());
            $this->assertSame('Bearer secret-token', $request->header('Authorization')[0]);
            $this->assertSame('+306900000000', $request['to']);
            $this->assertSame('Your membership expires tomorrow.', $request['message']);

            return true;
        });
    }

    #[Test]
    public function the_http_driver_posts_form_encoded_bodies_for_twilio_style_apis(): void
    {
        Http::fake(['twilio.example.test/*' => Http::response([], 201)]);

        config()->set('sms.driver', 'http');
        config()->set('sms.http.endpoint', 'https://twilio.example.test/2010-04-01/Messages.json');
        config()->set('sms.http.format', 'form');
        config()->set('sms.http.payload', [
            'To' => '{to}',
            'From' => '+302100000000',
            'Body' => '{message}',
        ]);

        $sender = $this->app->make(SmsSender::class);
        $sender->send('+306900000000', 'Payment received.');

        Http::assertSent(function ($request) {
            $this->assertSame('+306900000000', $request['To']);
            $this->assertSame('+302100000000', $request['From']);
            $this->assertSame('Payment received.', $request['Body']);

            return true;
        });
    }

    #[Test]
    public function the_http_driver_fails_when_the_endpoint_is_missing(): void
    {
        config()->set('sms.driver', 'http');
        config()->set('sms.http.endpoint', null);

        $this->expectException(SmsDeliveryException::class);
        $this->expectExceptionMessage('SMS_HTTP_ENDPOINT');

        $this->app->make(SmsSender::class)->send('+306900000000', 'Hello');
    }

    #[Test]
    public function the_http_driver_fails_when_the_gateway_rejects_the_request(): void
    {
        Http::fake(['sms.example.test/*' => Http::response(['error' => 'invalid key'], 401)]);

        config()->set('sms.driver', 'http');
        config()->set('sms.http.endpoint', 'https://sms.example.test/v1/send');

        $this->expectException(SmsDeliveryException::class);
        $this->expectExceptionMessage('HTTP 401');

        $this->app->make(SmsSender::class)->send('+306900000000', 'Hello');
    }

    #[Test]
    public function unknown_drivers_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown SMS_DRIVER');

        SmsDriverFactory::className('carrier-pigeon');
    }
}
