<?php

declare(strict_types=1);

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class CorsTest extends TestCase
{
    #[Test]
    public function it_allows_the_gym_frontend_origin(): void
    {
        config(['cors.allowed_origins' => [
            'https://colosseum.melos.gr',
            'https://melos.gr',
            'https://www.melos.gr',
        ]]);

        $this->withHeaders([
            'Origin' => 'https://colosseum.melos.gr',
        ])->getJson('/api/v1/ping')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', 'https://colosseum.melos.gr');
    }

    #[Test]
    public function it_does_not_allow_an_unknown_origin(): void
    {
        config(['cors.allowed_origins' => [
            'https://colosseum.melos.gr',
            'https://melos.gr',
            'https://www.melos.gr',
        ]]);

        $response = $this->withHeaders([
            'Origin' => 'https://evil.example',
        ])->getJson('/api/v1/ping');

        $response->assertOk();
        $this->assertNotSame('*', $response->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame(
            'https://evil.example',
            $response->headers->get('Access-Control-Allow-Origin'),
        );
    }
}
