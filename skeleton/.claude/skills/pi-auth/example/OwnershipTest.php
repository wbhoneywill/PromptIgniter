<?php

declare(strict_types=1);

namespace Tests;

/** Shown for clients. Cover every resource that has an owner. */
final class OwnershipTest extends TestCase
{
    use LogsIn;

    public function test_people_cannot_reach_each_others_clients(): void
    {
        $bob = $this->makeUser('bob@example.com');
        $client = $bob->clients()->create(['name' => 'Bobs client', 'email' => 'c@example.com']);
        self::assertSame('/login', $this->get('/clients')->headers->get('Location'));

        $ada = $this->logIn();
        $this->assertDontSee('Bobs client', $this->get('/clients'));
        $this->assertStatus(404, $this->get("/clients/$client->id"));
        $this->assertStatus(404, $this->get("/clients/$client->id/edit"));
        $this->assertStatus(404, $this->post("/clients/$client->id/edit", ['name' => 'Taken']));
        $this->assertStatus(404, $this->post("/clients/$client->id/delete"));

        // Sending someone else's user_id must make no difference.
        $this->submit('/clients/new', ['name' => 'Mine', 'email' => 'c@example.com', 'user_id' => $bob->id]);
        self::assertSame(1, $ada->clients()->count());
        self::assertSame(1, $bob->clients()->count());
    }
}
