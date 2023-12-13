<?php

use App\Model\Profile;
use Bolt\Entity\User;

beforeEach(function () {
    $this->user = new User();
    $this->user->setDisplayName('John Doe');
    $this->user->setEmail('admin@antiftw.nl');
    $this->user->setPassword('password');
    $this->user->setRoles(['ROLE_ADMIN']);
    $this->user->setStatus('enabled');
});

it('should initialize with default values', function () {
    // Arrange & Act
    $profile = new Profile();

    // Assert
    expect($profile->getUser())->toBeInstanceOf(User::class)
        ->and($profile->getDateOfBirth())->toBeInstanceOf(\DateTime::class)
        ->and($profile->getDateOfBirth()->format('Y-m-d'))->toBe('1900-01-01')
        ->and($profile->getSlug())->toBe('member-0');
});

it('should initialize with given values', function () {
    // Arrange

    $dateOfBirth = new \DateTime('1990-01-02');
    $slug = 'member-1';

    // Act
    $profile = new Profile($this->user, $dateOfBirth, $slug);

    // Assert
    expect($profile->getUser())->toBe($this->user)
        ->and($profile->getDateOfBirth())->toBe($dateOfBirth)
        ->and($profile->getDateOfBirth()->format('Y-m-d'))->toBe($dateOfBirth->format('Y-m-d'))
        ->and($profile->getSlug())->toBe($slug);
});

it('should be able to use setters to set values', function () {
    // Arrange

    $dateOfBirth = new \DateTime('1990-01-02');
    $slug = 'member-1';

    // Act
    $profile = new Profile();
    $profile
        ->setUser($this->user)
        ->setDateOfBirth($dateOfBirth)
        ->setSlug($slug);

    // Assert
    expect($profile->getUser())->toBe($this->user)
        ->and($profile->getDateOfBirth())->toBe($dateOfBirth)
        ->and($profile->getDateOfBirth()->format('Y-m-d'))->toBe($dateOfBirth->format('Y-m-d'))
        ->and($profile->getSlug())->toBe($slug);
});
