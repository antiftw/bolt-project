<?php

use App\Service\User\ProfileManager;
use App\Tests\Factory\UserFactory;

it('retrieve the profile of the authenticated user', function () {
    // Arrange
    $user = UserFactory::createOne()->object();

    $pm = $this->getContainer()->get(ProfileManager::class);
    $birthDate = $this->faker->dateTimeBetween('-100 years', '-18 years');
    $pm->createProfile($user, $birthDate);

    $client = $this->createClient();
    $client->loginUser($user);

    // Act
    $client->request('GET', '/api/profile');

    // Assert
    $this->assertResponseIsSuccessful();
    $this->assertJsonContains([
        'dateOfBirth' => $birthDate->format('Y-m-d'),
    ]);
});

it('should give an error when trying to fetch profile when not authenticated', function () {
    // Arrange
    $client = $this->createClient();

    // Act
    $client->request('GET', '/api/profile');

    // Assert
    $this->assertResponseStatusCodeSame(401);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'JWT Token not found',
    ]);
});

it('should give an error when trying to fetch a non-existing profile', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();
    $client->loginUser($user);

    // Act
    $client->request('GET', '/api/profile');

    // Assert
    $this->assertResponseStatusCodeSame(400);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'error.fetching.profile',
    ]);
});

it('should update profile', function () {
    // Arrange
    $user = UserFactory::createOne()->object();

    $pm = $this->getContainer()->get(ProfileManager::class);
    $birthDate = $this->faker->dateTimeBetween('-100 years', '-18 years');
    $pm->createProfile($user, $birthDate);

    $client = $this->createClient();
    $client->loginUser($user);

    $birthDate = $this->faker->dateTimeBetween('-100 years', '-18 years');

    // Act
    $client->request('PUT', '/api/profile/update', [
        'json' => [
            'id' => $user->getId(),
            'displayName' => $this->faker->userName(),
            'about' => $this->faker->text(),
            'dateOfBirth' => $birthDate->format('Y-m-d'),
        ],
    ]);

    // Assert
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'successfully.updated.profile',
    ]);
});

it('should give an error when trying to update profile when not authenticated', function () {
    // Arrange
    $client = $this->createClient();

    // Act
    $client->request('PUT', '/api/profile/update', [
        'json' => [
            'id' => 1,
            'displayName' => $this->faker->userName(),
            'about' => $this->faker->text(),
            'dateOfBirth' => $this->faker->dateTimeBetween('-100 years', '-18 years')->format('Y-m-d'),
        ],
    ]);

    // Assert
    $this->assertResponseStatusCodeSame(401);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'JWT Token not found',
    ]);
});

it('should give an error when trying to update a profile that does not exist', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();
    $client->loginUser($user);

    // Act
    $client->request('PUT', '/api/profile/update', [
        'json' => [
            'id' => $user->getId(),
            'displayName' => $this->faker->userName(),
            'about' => $this->faker->text(),
            'dateOfBirth' => $this->faker->dateTimeBetween('-100 years', '-18 years')->format('Y-m-d'),
        ],
    ]);

    // Assert
    $this->assertResponseStatusCodeSame(400);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'error.updating.profile',
    ]);
});

it('should give an error when trying to update profile that is not of the authenticated user', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();
    $client->loginUser($user);

    $user2 = UserFactory::createOne()->object();
    $pm = $this->getContainer()->get(ProfileManager::class);
    $birthDate = $this->faker->dateTimeBetween('-100 years', '-18 years');
    $pm->createProfile($user2, $birthDate);

    // Act
    $client->request('PUT', '/api/profile/update', [
        'json' => [
            'id' => $user2->getId(),
            'displayName' => $this->faker->userName(),
            'about' => $this->faker->text(),
            'dateOfBirth' => $birthDate->format('Y-m-d'),
        ],
    ]);

    // Assert
    $this->assertResponseStatusCodeSame(403);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'You are not authorized to access this page.',
    ]);
});
