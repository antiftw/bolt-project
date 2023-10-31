<?php

namespace App\Tests\functional\Service\Security;

use App\Service\Security\UserManager;
use App\Tests\FunctionalTester;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

//use Zenstruck\Foundry\Test\ResetDatabase;

class UserManagerCest
{
    //https://symfony.com/bundles/ZenstruckFoundryBundle/current/index.html#database-reset
    //use ResetDatabase;
    private Generator $faker;

    public function _before(FunctionalTester $I) : void
    {
        $this->faker = Factory::create();
    }

    // tests
    public function create_new_user(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('create a new user');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        /** @var UserPasswordHasher $hasher */
        $hasher = $I->grabService(UserPasswordHasher::class);

        $username = $this->faker->userName();
        $displayName = ucfirst($username);
        $plainPassword = $this->faker->password();
        $email = 'user@antiftw.nl';
        $roles = ['ROLE_USER'];
        $status = UserStatus::ENABLED;
        $message = new TranslatableMessage('successfully.created.user', ['%email%' => $email, '%username%' => $username]);

        // Act
        $expected = $um->createUser($email, $plainPassword, $status, $roles, $username, $displayName);

        // Assert
        /** @var User $actual */
        $actual = $I->grabEntityFromRepository(User::class, ['email' => $email]);
        $I->assertEquals(UserStatus::ENABLED,  $actual->getStatus());

        $I->assertTrue($hasher->isPasswordValid($actual, $plainPassword));
        $I->assertTrue($expected->isSuccess());
        /** @var User $expectedUser */
        $expectedUser = $expected->getContent();
        $I->assertEquals($expectedUser->getEmail(), $actual->getEmail());
        $I->assertEquals($actual->getUsername(), $actual->getUsername());
        $I->assertEquals($message, $expected->getMessage());
    }

    public function expect_error_when_creating_new_user_with_invalid_data(FunctionalTester $I): void
    {
        // Arrange
        $I->wantTo('expect an error when trying to create a new user with invalid data');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        /** @var TranslatorInterface $ti */
        $ti = $I->grabService(TranslatorInterface::class);
        $email = 'user';
        // Act
        $result = $um->createUser($email, 'SomeKindOfPassword', UserStatus::ENABLED, ['ROLE_USER'], 'user', 'User');

        // Assert
        $I->assertFalse($result->isSuccess());
        $I->assertEquals(
            new TranslatableMessage(
                'encountered.errors.when.creating.user',
                [ '%email%' => $email, '%count%' => count($result->getContent())]
            ),
            $result->getMessage()
        );
    }

    public function get_available_roles(FunctionalTester $I): void
    {
        // Arrange
        $I->wantTo('get all available roles');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        /** @var ParameterBagInterface $param */
        $param = $I->grabService(ParameterBagInterface::class);

        // Arrange roles, which is a bit of a hassle
        $hierarchy = $param->get('security.role_hierarchy.roles');
        $keys = array_keys($hierarchy);
        $expected = [];
        array_walk_recursive($hierarchy,function($v) use (&$expected){ $expected[] = $v; });
        $expected = array_unique(array_merge($keys, $expected));

        // Act
        $roles = $um->getAvailableRoles();;

        // Assert
        foreach($expected as $role) {
            $I->assertContains($role, $roles);
        }
    }

    public function check_if_role_is_allowed(FunctionalTester $I): void
    {
        // Arrange
        $I->wantTo('check if a given role is allowed');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);

        $allowed_role = 'ROLE_USER';
        $disallowed_role = 'NOT_A_ROLE';

        // Act
        $allowed = $um->isRoleAllowed($allowed_role);
        $disallowed = $um->isRoleAllowed($disallowed_role);

        // Assert
        $I->assertTrue($allowed);
        $I->assertFalse($disallowed);
    }

    public function check_if_roles_are_allowed(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('expect allowed given multiple roles that are all allowed');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        $roles = ['ROLE_USER', 'ROLE_ADMIN'];
        $message =  new TranslatableMessage('all.roles.are.allowed', ['%count%' => count($roles)]);

        // Act
        $result = $um->areRolesAllowed($roles);

        // Assert
        $I->assertEquals(true, $result->isSuccess());
        $I->assertEquals($roles, $result->getContent());
        $I->assertEquals($message, $result->getMessage());
    }

    public function expect_an_error_if_one_of_the_roles_is_not_allowed(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('expect an error if at least one of the roles is not allowed');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        $roles = ['ROLE_USER', 'NOT_A_ROLE'];
        $message = new TranslatableMessage('some.roles.are.not.allowed', ['%count%' => count($roles)]);

        // Act
        $result = $um->areRolesAllowed($roles);

        // Assert
        $I->assertEquals(false, $result->isSuccess());
        $I->assertEquals(['NOT_A_ROLE'], $result->getContent());
        $I->assertEquals($message, $result->getMessage());
    }

    public function get_user_by_email(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('get a user given an email-address');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        $email = 'user@antiftw.nl';
        $result = $um->createUser($email, $this->faker->password());
        $message = new TranslatableMessage('successfully.fetched.user', ['%id%' => $email]);

        // Act
        $result = $um->getUserByEmail($email);

        // Assert
        $I->assertTrue($result->isSuccess());
        $I->assertEquals($email, $result->getContent()->getEmail());
        $I->assertEquals($message, $result->getMessage());
    }

    public function expect_error_when_trying_to_get_user_with_non_existing_email(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('expect an error when trying to get a user with a non-existing email-address');
        /** @var UserManager $um */
        $um = $I->grabService(UserManager::class);
        $email = 'user@antiftw.nl';
        $message = new TranslatableMessage('error.fetching.user', ['%id%' => $email]);

        // Act
        $result = $um->getUserByEmail($email);

        // Assert
        $I->assertFalse($result->isSuccess());
        $I->assertNull($result->getContent());
        $I->assertEquals($message, $result->getMessage());
    }

    public function get_user_by_username(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('get a user given a username');
        $um = $I->grabService(UserManager::class);
        $email = 'admin@antiftw.nl';
        $username = 'antiftw';
        $um->createUser($email, $this->faker->password(), UserStatus::ENABLED, ['ROLE_ADMIN'], $username, $username);
        $message = new TranslatableMessage('successfully.fetched.user', ['%id%' => $username]);

        // Act
        $result = $um->getUserByUsername($username);

        // Assert
        $I->assertTrue($result->isSuccess());
        $I->assertEquals($username, $result->getContent()->getUsername());
        $I->assertEquals($message, $result->getMessage());
    }

    public function expect_error_when_trying_to_get_user_with_non_existing_username(FunctionalTester $I) : void
    {
        // Arrange
        $I->wantTo('expect an error when trying to get user with non-existing username');
        $um = $I->grabService(UserManager::class);
        $message = new TranslatableMessage('error.fetching.user', ['%id%' => 'NOT_A_USERNAME']);

        // Act
        $result = $um->getUserByUsername('NOT_A_USERNAME');

        // Assert
        $I->assertFalse($result->isSuccess());
        $I->assertNull($result->getContent());
        $I->assertEquals($message, $result->getMessage());
    }
}
