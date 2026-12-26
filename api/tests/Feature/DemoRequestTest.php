<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DemoRequestTest extends TestCase
{
    public function test_demo_request_is_validated_and_delivered_to_the_team(): void
    {
        $endpoint = '/api/v1/demo-request';
        $this->postJson($endpoint, [])->assertUnprocessable();
        $data = ['name' => 'Demo', 'gym' => 'Test Gym', 'email' => 'example@example.org'];
        config(['mail.default' => 'log']);
        $this->postJson($endpoint, $data)->assertStatus(503);

        config(['mail.default' => 'test-inbox', 'mail.mailers.test-inbox.transport' => 'array']);
        $this->postJson($endpoint, $data)->assertOk()->assertJson(['sent' => true]);
        $message = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('info@melos.gr', $message->getTo()[0]->getAddress());
        $this->assertStringContainsString('Test Gym', $message->getTextBody());
    }
}
