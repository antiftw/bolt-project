<?php

namespace App\Service\User;

use App\Model\ProfileCard;
use App\Model\ReturnResult;
use Bolt\Entity\Content;
use Bolt\Entity\User;
use Bolt\Factory\ContentFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Translation\TranslatableMessage;

class ProfileManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ContentFactory $factory,
    ) {
    }

    public function createProfile(User $user, \DateTime $dateOfBirth): ReturnResult
    {
        $content = $this->factory->create('members');
        $content->setAuthor($user);
        $content->setFieldValue('dateOfBirth', $dateOfBirth->format('Y-m-d'));
        $this->factory->save($content);

        return new ReturnResult(
            new TranslatableMessage('successfully.created.profile'),
            true,
            $content
        );
    }

    public function getProfileByUserId(int $id): ReturnResult
    {
        $repository = $this->entityManager->getRepository(Content::class);

        $profile = $repository->findOneBy([
            'contentType' => 'members',
            'author' => $id,
        ]);

        if ($profile) {
            return new ReturnResult(
                new TranslatableMessage('successfully.fetched.profile', ['%id%' => $id]),
                true,
                $profile
            );
        }

        return new ReturnResult(
            new TranslatableMessage('error.fetching.profile', ['%id%' => $id]),
            false
        );
    }

    public function updateProfile(User $user, ProfileCard $profileCard): ReturnResult
    {
        $pr = $this->entityManager->getRepository(Content::class);

        // Update user
        $user->setDisplayName($profileCard->getDisplayName());
        $user->setAbout($profileCard->getAbout());

        // Update profile
        $profile = $pr->findOneBy([
            'contentType' => 'members',
            'author' => $user->getId(),
        ]);

        if ($profile) {
            $profile->setFieldValue('dateOfBirth', $profileCard->getDateOfBirth()->format('Y-m-d H:i:s'));

            $this->entityManager->persist($profile);
            $this->entityManager->flush();

            return new ReturnResult(
                new TranslatableMessage('successfully.updated.profile', ['%id%' => $user->getId()]),
                true,
                $profileCard
            );
        }

        return new ReturnResult(
            new TranslatableMessage('error.updating.profile', ['%id%' => $user->getId()]),
            false
        );
    }
}
