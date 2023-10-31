<?php

namespace App\Tests\functional\Service\Security;


use App\Service\Security\PasswordManager;
use App\Tests\FunctionalTester;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Faker\Factory;
use Faker\Generator;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasher;
use Symfony\Component\Translation\TranslatableMessage;

//use Zenstruck\Foundry\Test\ResetDatabase;

class PasswordManagerCest
{
    //use ResetDatabase;
    private Generator $faker;
    private User $user;

    public function _before(FunctionalTester $I): void
    {
        $this->faker = Factory::create();
        $this->user = new User();
        $this->user->setEmail('admin@antiftw.nl');
        $this->user->setUsername('Admin');
        $this->user->setRoles(['ROLE_ADMIN']);
        $this->user->setDisplayName('Admin');
        $this->user->setStatus(UserStatus::ENABLED);;
    }

    // tests
    public function hash_password(FunctionalTester $I): void
    {
        // Arrange
        $I->wantTo('hash a given password');
        $plainPassword = $this->faker->password();
        /** @var UserPasswordHasher $hasher */
        $hasher = $I->grabService(UserPasswordHasher::class);

        /** @var PasswordManager $pm */
        $pm = $I->grabService(PasswordManager::class);

        // Act
        $actual = $pm->hashPassword($this->user, $plainPassword);
        // to be able to verify the password, we need to assign it to the corresponding user/
        // This because Symfony makes it impossible to compare two hashes by generating a new
        // cryptographic seed automatically.
        $this->user->setPassword($actual->getContent());

        // Assert
        $I->assertTrue($actual->isSuccess());
        $I->assertIsString($actual->getContent());
        $I->assertEquals(new TranslatableMessage('successfully.hashed.password'), $actual->getMessage());
        $I->assertTrue($hasher->isPasswordValid($this->user, $plainPassword));
        $I->assertFalse($hasher->isPasswordValid($this->user, 'NOT_THE_p4ssw0rd'));
    }

    public function expect_error_trying_to_hash_too_long_password(FunctionalTester $I): void
    {
        // Arrange
        $I->wantTo('expect an error when trying password that is too long');
        /** @var PasswordManager $pm */
        $pm = $I->grabService(PasswordManager::class);
        $plainPassword = $this->faker->password(4098, 4099);

        // Act
        $result = $pm->hashPassword($this->user, $plainPassword);

        // Assert
        $I->assertFalse($result->isSuccess());
        $I->assertEquals(
            new TranslatableMessage('error.hashing.password', ['%error_message%' => 'some error message']),
            $result->getMessage()
        );
    }

    public function verify_password(FunctionalTester $I): void
    {
        // Arrange
        $I->wantTo('verify or reject a given password');
        /** @var UserPasswordHasher $hasher */
        $hasher = $I->grabService(UserPasswordHasher::class);
        /** @var PasswordManager $pm */
        $pm = $I->grabService(PasswordManager::class);

        $correct_password = $this->faker->password();
        $incorrect_password = $this->faker->password();
        $correct_hashed = $hasher->hashPassword($this->user, $correct_password);
        $this->user->setPassword($correct_hashed);

        // Act
        $valid = $pm->isPasswordValid($this->user, $correct_password);
        $invalid = $pm->isPasswordValid($this->user, $incorrect_password);

        // Assert
        $I->assertTrue($valid);
        $I->assertFalse($invalid);
    }
}
