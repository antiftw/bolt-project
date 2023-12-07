<?php

use App\Security\UserProvider;
use App\Tests\Factory\UserFactory;
use Bolt\Entity\User;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;

beforeEach(function () {
    $this->userProvider = $this->getContainer()->get(UserProvider::class);
    $this->user = UserFactory::createOne()->object();
});

it('supports class', function () {
    // Arrange
    $identifier = 'Bolt\Entity\User';

    // Act
    $result = $this->userProvider->supportsClass($identifier);

    // Assert
    expect($result)->toBeTrue();
});

it('supports class with invalid class', function () {
    // Arrange
    $identifier = 'Bolt\Entity\Invalid';

    // Act
    $result = $this->userProvider->supportsClass($identifier);

    // Assert
    expect($result)->toBeFalse();
});

it('loads user by identifier', function () {
    // Arrange
    $username = $this->user->getUsername();
    $email = $this->user->getEmail();

    // Act
    $usernameResult = $this->userProvider->loadUserByIdentifier($username);
    $emailResult = $this->userProvider->loadUserByIdentifier($email);

    // Assert
    expect($usernameResult)->toBeInstanceOf(User::class)
        ->and($emailResult)->toBeInstanceOf(User::class);
});

it('does not load user by identifier given invalid identifier', function () {
    // Arrange
    $identifier = 'invalid';

    // Act
    $result = $this->userProvider->loadUserByIdentifier($identifier);

    // Assert
    expect($result)->toBeNull();
});

it('loads user by username', function () {
    // Arrange
    $username = $this->user->getUsername();

    // Act
    $result = $this->userProvider->loadUserByUsername($username);

    // Assert
    expect($result)->toBeInstanceOf(User::class);
});

it('does not load user by username given invalid username', function () {
    // Arrange
    $username = 'invalid';

    // Act
    $result = $this->userProvider->loadUserByUsername($username);

    // Assert
    expect($result)->toBeNull();
});

it('should refresh user', function () {
    // Arrange
    $user = $this->user;

    // Act
    $result = $this->userProvider->refreshUser($user);

    // Assert
    expect($result)->toBeInstanceOf(User::class);
});

it('should not refresh user given invalid class', function () {
    // Arrange
    $user = new class() implements UserInterface {
        public function getRoles()
        {
        }

        public function getPassword()
        {
        }

        public function getSalt()
        {
        }

        public function getUsername()
        {
        }

        public function eraseCredentials()
        {
        }
    };

    // Act
    $result = $this->userProvider->refreshUser($user);

    // Assert
})->throws(UnsupportedUserException::class, 'Invalid user class');

it('should not refresh user given invalid identifier', function () {
    // Arrange
    $user = new class() extends User {
        public function getId(): int
        {
            return 0;
        }
    };

    // Act
    $result = $this->userProvider->refreshUser($user);

    // Assert
})->throws(\InvalidArgumentException::class, 'You cannot refresh a user from the EntityUserProvider that does not contain an identifier. The user object has to be serialized with its own identifier mapped by Doctrine.');

it('should not refresh user given non-existing user', function () {
    // Arrange
    $user = new User();
    $user->setId(1);
    // Act
    $this->userProvider->refreshUser($user);

    // Assert
})->throws(UserNotFoundException::class, 'User with id {"id":1} not found.');
