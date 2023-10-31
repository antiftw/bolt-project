<?php

namespace App\Tests\functional\Service\Security;

use App\Service\Core\ValidationManager;
use App\Service\Security\UserManager;
use App\Tests\FunctionalTester;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Faker\Factory;
use Faker\Generator;

use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Contracts\Translation\TranslatorInterface;

//use Zenstruck\Foundry\Test\ResetDatabase;

class ValidationManagerCest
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
        $I->wantTo('confirm a validatable is valid when given a valid validatable');
        /** @var ValidationManager $vm */
        $vm = $I->grabService(ValidationManager::class);
        $user = new User();
        $username = 'antiftw';

        $user->setUsername($username);
        $user->setDisplayName(ucfirst($username));
        $user->setPlainPassword($this->faker->password());

        // Act
        $expected = $vm->validate($user, null , ['edit_user']);

        // Assert
        $I->assertTrue($expected->isSuccess());
        $I->assertEquals(new TranslatableMessage('validation.succeeded', ['%class%' => get_class($user)]), $expected->getMessage());
    }


}
