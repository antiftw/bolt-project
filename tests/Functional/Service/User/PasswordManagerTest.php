<?php

use App\Service\User\PasswordManager;
use App\Tests\Factory\UserFactory;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;
use Symfony\Component\Translation\TranslatableMessage;

it('should hash a password', function () {
    // Arrange
    $password = $this->faker->password(8, 4098);
    $invalidPassword = 'n0t_th3_p4ssw0rd';
    $user = UserFactory::createOne()->object();
    /** @var UserPasswordHasher $hasher */
    $hasher = $this->getContainer()->get(UserPasswordHasher::class);
    /** @var PasswordManager $pm */
    $pm = $this->getContainer()->get(PasswordManager::class);

    // Act
    $actual = $pm->hashPassword($user, $password);
    // to be able to verify the password, we need to assign it to the corresponding user/
    // This because Symfony makes it impossible to compare two hashes by generating a new
    // cryptographic seed automatically.
    $user->setPassword($actual->getContent());

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actual->getContent())->toBeString()
        ->and($hasher->isPasswordValid($user, $password))->toBeTrue()
        ->and($hasher->isPasswordValid($user, $invalidPassword))->toBeFalse();
});

it('should give an error when trying to hash a too long password', function () {
    // Arrange
    $password = $this->faker->password(4098, 4098);
    $user = UserFactory::createOne()->object();
    /** @var PasswordManager $pm */
    $pm = $this->getContainer()->get(PasswordManager::class);

    // Act
    $actual = $pm->hashPassword($user, $password);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getMessage())->toBeString()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage(
                'error.hashing.password',
                ['%error_message%' => 'some error message']
            )
        );
});

it('should validate or invalidate password', function () {
    // Arrange
    $password = $this->faker->password(8, 4098);
    $invalidPassword = 'n0t_th3_p4ssw0rd';
    $user = UserFactory::createOne()->object();
    /** @var UserPasswordHasher $hasher */
    $hasher = $this->getContainer()->get(UserPasswordHasher::class);
    /** @var PasswordManager $pm */
    $pm = $this->getContainer()->get(PasswordManager::class);
    $hashedPassword = $hasher->hashPassword($user, $password);
    $user->setPassword($hashedPassword);

    // Act
    $actualValid = $pm->isPasswordValid($user, $password);
    $actualInvalid = $pm->isPasswordValid($user, $invalidPassword);

    // Assert
    expect($actualValid)->toBeTrue()
        ->and($actualInvalid)->toBeFalse();
});
