<?php

use App\Model\ProfileCard;
use App\Service\User\ProfileManager;
use App\Tests\Factory\UserFactory;
use Bolt\Entity\Content;
use Bolt\Entity\User;
use Symfony\Component\Translation\TranslatableMessage;

it('should create Profile', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $dateOfBirth = $this->faker->dateTimeBetween('-100 years', '-18 years');
    /** @var ProfileManager $pm */
    $pm = $this->getContainer()->get(ProfileManager::class);

    // Act
    $actual = $pm->createProfile($user, $dateOfBirth);
    /** @var Content $actualProfile */
    $actualProfile = $actual->getContent();

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actualProfile->getContentType())->toBe('members')
        ->and($actualProfile->getAuthor())->toBe($user)
        ->and($actualProfile->getFieldValue('dateOfBirth'))->toBe($dateOfBirth->format('Y-m-d'));
});

it('should get Profile by user id', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $dateOfBirth = $this->faker->dateTimeBetween('-100 years', '-18 years');
    /** @var ProfileManager $pm */
    $pm = $this->getContainer()->get(ProfileManager::class);
    $pm->createProfile($user, $dateOfBirth);

    // Act
    $actual = $pm->getProfileByUserId($user->getId());

    /** @var Content $actualProfile */
    $actualProfile = $actual->getContent();

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actualProfile->getContentType())->toBe('members')
        ->and($actualProfile->getAuthor())->toBe($user)
        ->and($actualProfile->getFieldValue('dateOfBirth'))->toBe($dateOfBirth->format('Y-m-d'));
});

it('should fail to get Profile by user id given non exists', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    /** @var ProfileManager $pm */
    $pm = $this->getContainer()->get(ProfileManager::class);

    // Act
    $actual = $pm->getProfileByUserId($user->getId());

    // Assert
    expect($actual->isSuccess())->toBeFalse()
        ->and($actual->getMessage())->toEqual(
            new TranslatableMessage(
                'error.fetching.profile',
                ['%id%' => $user->getId()]
            )
        );
});

it('should update profile', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $profileCard = new ProfileCard();
    $profileCard
        ->setUserId($user->getId())
        ->setDisplayName($this->faker->name())
        ->setAbout($this->faker->text())
        ->setDateOfBirth($this->faker->dateTimeBetween('-100 years', '-18 years'));

    /** @var ProfileManager $pm */
    $pm = $this->getContainer()->get(ProfileManager::class);
    $pm->createProfile($user, $this->faker->dateTimeBetween('-100 years', '-18 years'));

    // Act
    $pm->updateProfile($user, $profileCard);

    $actual = $pm->getProfileByUserId($user->getId());
    /** @var Content $actualProfile */
    $actualProfile = $actual->getContent();
    /** @var User $actualUser */
    $actualUser = $actualProfile->getAuthor();

    // Assert
    expect($actual->isSuccess())->toBeTrue()
        ->and($actualProfile->getContentType())->toBe('members')
        ->and($actualProfile->getAuthor())->toBe($user)
        ->and($actualProfile->getFieldValue('dateOfBirth'))->toBe($profileCard->getDateOfBirth()->format('Y-m-d H:i:s'))
        ->and($actualUser->getDisplayName())->toBe($profileCard->getDisplayName())
        ->and($actualUser->getAbout())->toBe($profileCard->getAbout());
});
