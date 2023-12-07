<?php

use App\Model\ProfileCard;

it('should initialize with default values', function () {
    // Arrange & Act
    $profileCard = new ProfileCard();

    // Assert
    expect($profileCard->getUserId())->toBe(0)
        ->and($profileCard->getDisplayName())->toBe('')
        ->and($profileCard->getAbout())->toBe('')
        ->and($profileCard->getDateOfBirth())->toBeInstanceOf(\DateTime::class)
        ->and($profileCard->getDateOfBirth()->format('Y-m-d'))->toBe('1900-01-01');
});

it('should initialize with given values', function () {
    // Arrange
    $userId = 1;
    $displayName = 'John Doe';
    $about = 'About John Doe';
    $dateOfBirth = new \DateTime('1990-01-02');

    // Act
    $profileCard = new ProfileCard($userId, $displayName, $about, $dateOfBirth);

    // Assert
    expect($profileCard->getUserId())->toBe($userId)
        ->and($profileCard->getDisplayName())->toBe($displayName)
        ->and($profileCard->getAbout())->toBe($about)
        ->and($profileCard->getDateOfBirth())->toBe($dateOfBirth)
        ->and($profileCard->getDateOfBirth()->format('Y-m-d'))->toBe($dateOfBirth->format('Y-m-d'));
});

it('should be able to use setters to set values', function () {
    // Arrange
    $userId = 1;
    $displayName = 'John Doe';
    $about = 'About John Doe';
    $dateOfBirth = new \DateTime('1990-01-02');

    // Act
    $profileCard = new ProfileCard();
    $profileCard
        ->setUserId($userId)
        ->setDisplayName($displayName)
        ->setAbout($about)
        ->setDateOfBirth($dateOfBirth);

    // Assert
    expect($profileCard->getUserId())->toBe($userId)
        ->and($profileCard->getDisplayName())->toBe($displayName)
        ->and($profileCard->getAbout())->toBe($about)
        ->and($profileCard->getDateOfBirth())->toBe($dateOfBirth)
        ->and($profileCard->getDateOfBirth()->format('Y-m-d'))->toBe($dateOfBirth->format('Y-m-d'));
});
