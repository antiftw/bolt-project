<?php

namespace App\Tests\Functional\Controller\Api;

it('should register new user', function () {
    $client = $this->createClient();
    $client->request('POST', '/api/register', [
        'json' => [
            'email' => 'admin@antiftw.nl',
            'password' => 'localadmin',
            'username' => 'antiftw',
        ],
    ]);
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
});

it('should give an error when trying to register user with invalid email', function () {
    $client = $this->createClient();
    $client->request('POST', '/api/register', [
        'json' => [
            'email' => 'not_an_email',
            'password' => $this->faker->password(),
            'username' => $this->faker->userName(),
        ],
    ]);
    $this->assertResponseStatusCodeSame(400);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'Invalid email',
    ]);
});

it('should give errors when trying to register user with a too short username', function () {
    $client = $this->createClient();
    $client->request('POST', '/api/register', [
        'json' => [
            'email' => $this->faker->email(),
            'password' => $this->faker->password(),
            'username' => 'a',
        ],
    ]);
    $this->assertResponseStatusCodeSame(400);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'Invalid display name
This value is too short. It should have 2 characters or more.',
    ]);
});
