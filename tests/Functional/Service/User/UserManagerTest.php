<?php

use App\Model\ReturnResult;
use App\Service\User\UserManager;
use App\Tests\Factory\UserFactory;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;
use Symfony\Component\Translation\TranslatableMessage;

beforeEach(function () {
    $this->um = $this->getContainer()->get(UserManager::class);
    $this->hasher = $this->getContainer()->get(UserPasswordHasher::class);
    $this->userRepository = $this->em->getRepository(User::class);
});
it('should create new User', function () {
    // Arrange
    $email = $this->faker->email();
    $plainPassword = $this->faker->password(8, 4098);
    $status = UserStatus::ENABLED;
    $roles = ['ROLE_USER'];
    $username = $this->faker->userName();
    $displayName = $this->faker->name();
    $avatar = 'avatars/avatar.png';
    $about = 'Something about me..';

    // Act
    $expected = $this->um->createUser(
        $email,
        $plainPassword,
        $status,
        $roles,
        $username,
        $displayName,
        $avatar,
        $about
    );

    /** @var User $expectedUser */
    $expectedUser = $expected->getContent();

    /** @var User $actualUser */
    $actualUser = $this->userRepository->findOneBy(['email' => $email]);

    // Assert
    expect($expectedUser->getEmail())->toBe($actualUser->getEmail())
        ->and($this->hasher->isPasswordValid($actualUser, $plainPassword))->toBeTrue()
        ->and($expectedUser->getStatus())->toBe($actualUser->getStatus())
        ->and($expectedUser->getRoles())->toBe($actualUser->getRoles())
        ->and($expectedUser->getUsername())->toBe($actualUser->getUsername())
        ->and($expectedUser->getDisplayName())->toBe($actualUser->getDisplayName())
        ->and($expectedUser->getAvatar())->toBe($actualUser->getAvatar())
        ->and($expectedUser->getAbout())->toBe($actualUser->getAbout());
});

it('should give an error when trying to create user with invalid password', function () {
    // Arrange
    $email = $this->faker->email();
    $invalidPassword = $this->faker->password(4098, 4098);

    // Act
    $actual = $this->um->createUser($email, $invalidPassword);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage(
                'error.hashing.password',
                ['%error_message%' => 'Invalid password.']
            )
        );
});

it('should give an error when trying to create a User with invalid data', function () {
    // Arrange
    $invalidEmail = 'not_an_email';
    // We use the password faker, so that we can control the length of the string
    // and make sure it exceeds the maximum allowed lengths of the fields
    $invalidUsername = $this->faker->password(192, 192);
    $invalidDisplayName = $this->faker->password(52, 52);
    $failedValidations = 3;

    // Act
    $actual = $this->um->createUser(
        $invalidEmail,                 // will fail validation (1)
        $this->faker->password(8, 32), // password must be valid, or the password hasher will throw an exception
        UserStatus::ENABLED,           // Give valid status because there's no real validation on it
        // todo: discuss with team if we want to add validation
        //       (especially since I have the code to verify roles)
        ['ROLE_USER'],                 // Give valid role because there's no real validation on it:

        $invalidUsername,              // will fail validation (2)
        $invalidDisplayName,           // will fail validation (3)
        // todo: discuss with team if we want to add validation
        'avatars/avatar.png'           // Does have a max length on the column, but no assertion
    );

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getMessage())->toBeString()
        ->and(count($actual->getContent()))->toEqual($failedValidations)
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage(
                'encountered.errors.when.creating.user',
                ['%email%' => $invalidEmail, '%count%' => count($actual->getContent())]
            )
        );
});

it('should get all available roles', function () {
    // Arrange
    /** @var ParameterBagInterface $param */
    $param = $this->getContainer()->get(ParameterBagInterface::class);
    $hierarchy = $param->get('security.role_hierarchy.roles');
    $keys = array_keys($hierarchy);
    $expected = [];
    array_walk_recursive($hierarchy, function ($v) use (&$expected) { $expected[] = $v; });
    $expected = array_unique(array_merge($keys, $expected));

    // Act
    $actual = $this->um->getAvailableRoles();

    // Assert
    expect($expected)->toBeArray()
        ->and($expected)->toBe($actual);
});

it('should check whether role is allowed', function () {
    // Arrange
    $allowedRole = 'ROLE_USER';
    $disallowedRole = 'NOT_A_ROLE';

    // Act
    $allowed = $this->um->isRoleAllowed($allowedRole);
    $disallowed = $this->um->isRoleAllowed($disallowedRole);

    // Assert
    expect($allowed)->toBeTrue()
        ->and($disallowed)->toBeFalse();
});

it('should check if roles are allowed', function () {
    // Arrange
    $roles = ['ROLE_USER', 'ROLE_ADMIN'];

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->areRolesAllowed($roles);

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actual->getContent())->toBe($roles)
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('all.roles.are.allowed', ['%count%' => count($roles)])
        );
});

it('should expect error when role is disallowed', function () {
    // Arrange
    $roles = ['ROLE_USER', 'ROLE_ADMIN', 'ROLE_SUPER_ADMIN', 'ROLE_UBER_SUPER_ADMIN'];

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->areRolesAllowed($roles);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getContent())->toBeArray()
        ->and($actual->getContent())->toBe(['ROLE_SUPER_ADMIN', 'ROLE_UBER_SUPER_ADMIN'])
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('some.roles.are.not.allowed', ['%count%' => count($actual->getContent())])
        );
});

it('should get user by id', function () {
    // Arrange
    $user = UserFactory::createOne()->object();

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserById($user->getId());

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actual->getContent())->toBe($user)
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('successfully.fetched.user', ['%id%' => $user->getId()])
        );
});

it('should expect error when trying to get non-existing user by id', function () {
    // Arrange
    $id = 99999;

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserById($id);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getContent())->toBeNull()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('error.fetching.user', ['%id%' => $id])
        );
});

it('should get user by email', function () {
    // Arrange
    $user = UserFactory::createOne()->object();

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserByEmail($user->getEmail());

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actual->getContent())->toBe($user)
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('successfully.fetched.user', ['%id%' => $user->getEmail()])
        );
});

it('should expect error when trying to get non-existing user by email', function () {
    // Arrange
    $email = $this->faker->email();

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserByEmail($email);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getContent())->toBeNull()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('error.fetching.user', ['%id%' => $email])
        );
});

it('should get user by username', function () {
    // Arrange
    $user = UserFactory::createOne()->object();

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserByUsername($user->getUsername());

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actual->getContent())->toBe($user)
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('successfully.fetched.user', ['%id%' => $user->getUsername()])
        );
});

it('should expect error when trying to get non-existing user by username', function () {
    // Arrange
    $username = $this->faker->userName();

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserByUsername($username);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getContent())->toBeNull()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('error.fetching.user', ['%id%' => $username])
        );
});

it('should get a user by credentials', function () {
    // Arrange
    $user = UserFactory::createOne()->object();

    // Act
    /** @var ReturnResult $actualUsername */
    $actualUsername = $this->um->getUserByCredentials($user->getUsername());
    /** @var User $actualUsernameUser */
    $actualUsernameUser = $actualUsername->getContent();

    /** @var ReturnResult $actualEmail */
    $actualEmail = $this->um->getUserByCredentials($user->getEmail());
    /** @var User $actualEmailUser */
    $actualEmailUser = $actualEmail->getContent();


    // Assert
    expect($actualEmailUser)->toEqual($user)
        ->and($actualUsernameUser)->toEqual($user);

});


it('should expect error when trying to get non-existing user by credentials', function () {
    // Arrange
    $credentials = 'not_existing_user';

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->getUserByCredentials($credentials);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getContent())->toBeNull()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('error.fetching.user', ['%id%' => $credentials])
        );
});


it('should update password of given user', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $plainPassword = $this->faker->password(8, 4098);

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->updatePassword($user, $plainPassword);

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($this->hasher->isPasswordValid($user, $plainPassword))->toBeTrue()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('successfully.updated.password', ['%id%' => $user->getId()])
        );
});

it('should expect error when trying to update password of given user with invalid password', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $invalidPassword = $this->faker->password(4098, 4098);

    // Act
    /** @var ReturnResult $actual */
    $actual = $this->um->updatePassword($user, $invalidPassword);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($this->hasher->isPasswordValid($user, $invalidPassword))->toBeFalse()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage('error.hashing.password', ['%error_message%' => 'Invalid password.'])
        );
});
