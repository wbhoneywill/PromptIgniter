<?php

declare(strict_types=1);

namespace Tests;

use App\Models\Client;

final class ClientTest extends TestCase
{
    private const DATA = ['name' => 'Ada & Co', 'email' => 'ada@example.com', 'phone' => '', 'notes' => ''];

    public function test_clients_are_listed_across_pages(): void
    {
        $this->assertSee('No clients yet', $this->get('/clients'));

        for ($i = 101; $i <= 126; $i++) {
            Client::query()->create(['name' => "Client $i", 'email' => "client$i@example.com"]);
        }

        $first = $this->get('/clients');
        $this->assertStatus(200, $first);
        $this->assertSee('Client 125', $first);
        $this->assertDontSee('Client 126', $first);
        $this->assertSee('Client 126', $this->get('/clients?page=2'));
    }

    public function test_a_client_can_be_added(): void
    {
        $this->assertStatus(200, $this->get('/clients/new'));

        $page = $this->submit('/clients/new', self::DATA);

        $this->assertSee('Client added.', $page);
        $this->assertSee('Ada & Co', $page);
        self::assertNull(Client::query()->sole()->phone);
    }

    public function test_mistakes_are_explained_and_input_is_kept(): void
    {
        $page = $this->submit('/clients/new', ['email' => 'not-an-email', 'name' => 'Kept'] + self::DATA);

        $this->assertSee('The email field must be a valid email address.', $page);
        self::assertStringContainsString('value="Kept"', (string) $page->getContent());
        self::assertSame(0, Client::query()->count());
    }

    public function test_a_client_can_be_edited(): void
    {
        $client = Client::query()->create(self::DATA);
        $this->assertSee('Ada & Co', $this->get("/clients/$client->id/edit"));

        // Keeping the same email must not count as a duplicate.
        $page = $this->submit("/clients/$client->id/edit", ['name' => 'Grace Ltd'] + self::DATA);

        $this->assertSee('Client saved.', $page);
        self::assertSame('Grace Ltd', $client->refresh()->name);
    }

    public function test_emails_must_be_unique(): void
    {
        Client::query()->create(self::DATA);

        $this->assertSee('The email has already been taken.', $this->submit('/clients/new', self::DATA));
    }

    public function test_a_client_can_be_deleted(): void
    {
        $client = Client::query()->create(self::DATA);

        $this->assertSee('Client deleted.', $this->submit("/clients/$client->id/delete"));
        self::assertSame(0, Client::query()->count());
        $this->assertStatus(404, $this->get("/clients/$client->id"));
    }
}
