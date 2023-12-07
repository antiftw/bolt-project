<?php

use App\Model\Profile;

it('should initialize with default values', function () {
    // Arrange & Act
    $profile = new Profile();

    // Assert
    expect($profile->getUserId())->toBe(0)
        ->and($profile->getDateOfBirth())->toBeInstanceOf(\DateTime::class)
        ->and($profile->getDateOfBirth()->format('Y-m-d'))->toBe('1900-01-01');
});

it('should initialize with given values', function () {
    // Arrange
    $userId = 1;
    $dateOfBirth = new \DateTime('1990-01-02');

    // Act
    $profile = new Profile($userId, $dateOfBirth);

    // Assert
    expect($profile->getUserId())->toBe($userId)
        ->and($profile->getDateOfBirth())->toBe($dateOfBirth)
        ->and($profile->getDateOfBirth()->format('Y-m-d'))->toBe($dateOfBirth->format('Y-m-d'));
});

it('should be able to use setters to set values', function () {
    // Arrange
    $userId = 1;
    $dateOfBirth = new \DateTime('1990-01-02');

    // Act
    $profile = new Profile();
    $profile
        ->setUserId($userId)
        ->setDateOfBirth($dateOfBirth);

    // Assert
    expect($profile->getUserId())->toBe($userId)
        ->and($profile->getDateOfBirth())->toBe($dateOfBirth)
        ->and($profile->getDateOfBirth()->format('Y-m-d'))->toBe($dateOfBirth->format('Y-m-d'));
});
