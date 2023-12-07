<?php

use App\Model\ReturnResult;
use App\Service\Core\ValidationManager;
use App\Tests\Factory\UserFactory;
use Symfony\Component\Translation\TranslatableMessage;

it('should validate valid validatable', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $vm = $this->getContainer()->get(ValidationManager::class);

    // Act
    /** @var ReturnResult $actual */
    $actual = $vm->validate($user, null, ['edit_user']);

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actual->getMessage())->toEqual(new TranslatableMessage(
            'validation.succeeded',
            ['%class%' => get_class($user)]
        )
        );
});

it('should invalidate invalid validatable', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $user->setEmail('invalid');
    $vm = $this->getContainer()->get(ValidationManager::class);

    // Act
    /** @var ReturnResult $actual */
    $actual = $vm->validate($user, null, ['edit_user']);

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getMessage())->toEqual(new TranslatableMessage(
            'validation.failed',
            ['%class%' => get_class($user)]
        )
        );
});
