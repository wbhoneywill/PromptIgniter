<?php

declare(strict_types=1);

namespace Tests;

use App\Models\User;

final class ClientApiTest extends TestCase
{
    use LogsIn;
    use UsesApi;

    private User $ada;
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ada = $this->makeUser();
        $this->token = $this->makeToken($this->ada);
    }

    public function test_clients_can_be_managed(): void
    {
        $created = $this->api('POST', '/api/clients', $this->token, ['name' => 'Acme', 'email' => 'a@example.com']);
        $this->assertStatus(201, $created);
        $path = (string) $created->headers->get('Location');
        self::assertSame('Acme', $this->json($created)['data']['name']);
        self::assertArrayNotHasKey('user_id', $this->json($created)['data']);

        $updated = $this->api('PATCH', $path, $this->token, ['phone' => '123']);
        $this->assertStatus(200, $updated);
        self::assertSame(['Acme', '123'], [$this->json($updated)['data']['name'], $this->json($updated)['data']['phone']]);

        $list = $this->json($this->api('GET', '/api/clients', $this->token));
        self::assertSame([1, 1], [$list['total'], count($list['data'])]);

        $this->assertStatus(204, $this->api('DELETE', $path, $this->token));
        $this->assertStatus(404, $this->api('GET', $path, $this->token));
    }

    public function test_mistakes_are_explained(): void
    {
        $response = $this->api('POST', '/api/clients', $this->token, ['name' => 5, 'email' => 'no']);

        $this->assertStatus(422, $response);
        self::assertSame(['name', 'email'], array_keys($this->json($response)['error']['fields']));

        $client = $this->ada->clients()->create(['name' => 'Acme', 'email' => 'a@example.com']);
        $this->assertStatus(422, $this->api('PATCH', "/api/clients/$client->id", $this->token, ['name' => null]));
    }

    public function test_a_valid_token_is_always_needed(): void
    {
        $this->logIn($this->ada); // Being logged in on the website must not count.

        foreach ([null, 'pi_' . str_repeat('0', 64), 'nonsense'] as $token) {
            $this->assertStatus(401, $this->api('GET', '/api/clients', $token));
            $this->assertStatus(401, $this->api('POST', '/api/clients', $token, ['name' => 'x']));
        }
    }

    public function test_other_peoples_clients_cannot_be_reached(): void
    {
        $client = $this->makeUser('bob@example.com')->clients()->create(['name' => 'Bobs', 'email' => 'b@example.com']);

        self::assertSame(0, $this->json($this->api('GET', '/api/clients', $this->token))['total']);
        foreach (['GET', 'PATCH', 'DELETE'] as $method) {
            $this->assertStatus(404, $this->api($method, "/api/clients/$client->id", $this->token, ['name' => 'Taken']));
        }
    }

    public function test_tokens_are_shown_once_and_stop_working_when_deleted(): void
    {
        $this->logIn($this->ada);
        $page = $this->post('/api-tokens', ['name' => 'My script']);
        preg_match('/pi_[a-f0-9]{64}/', (string) $page->getContent(), $match);

        $this->assertStatus(200, $this->api('GET', '/api/clients', $match[0]));
        $this->assertDontSee($match[0], $this->get('/api-tokens'));

        $id = $this->ada->apiTokens()->where('name', 'My script')->sole()->id;
        $this->assertSee('Token deleted.', $this->submit("/api-tokens/$id/delete"));
        $this->assertStatus(401, $this->api('GET', '/api/clients', $match[0]));

        $theirs = $this->makeUser('bob@example.com');
        $this->makeToken($theirs);
        $this->assertStatus(404, $this->post('/api-tokens/' . $theirs->apiTokens()->sole()->id . '/delete'));
    }

    public function test_requests_are_limited(): void
    {
        $this->ada->apiTokens()->update(['minute' => intdiv(time(), 60), 'requests' => 500]);
        $response = $this->api('GET', '/api/clients', $this->token);

        // If the minute has just ticked over, the count has rightly started again.
        if ($response->getStatusCode() !== 429) {
            $this->ada->apiTokens()->update(['minute' => intdiv(time(), 60), 'requests' => 500]);
            $response = $this->api('GET', '/api/clients', $this->token);
        }
        $this->assertStatus(429, $response);
        self::assertTrue($response->headers->has('Retry-After'));
    }
}
