<?php

declare(strict_types=1);

namespace Tests;

final class HomeTest extends TestCase
{
    public function test_home_page_loads(): void
    {
        $response = $this->get('/');

        $this->assertStatus(200, $response);
        self::assertStringContainsString('<h1>', (string) $response->getContent());
    }
}
