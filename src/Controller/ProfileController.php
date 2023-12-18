<?php

namespace App\Controller;

use App\Model\Profile;
use App\Model\ProfileCard;
use App\Service\User\ProfileManager;
use Bolt\Entity\Content;
use Bolt\Entity\User;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProfileController extends AbstractController
{
    public function __construct(
        private ProfileManager $profileManager
    ) {
    }

    #[Route('/api/profile', name: 'app_profile_api', methods: ['GET'])]
    public function getProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $result = $this->profileManager->getProfileByUserId($user->getId());

        if ($result->isSuccess()) {
            /** @var Profile $content */
            $profile = $result->getContent();

            return new JsonResponse(
                $profile->serialize(),
                Response::HTTP_OK
            );
        }

        return new JsonResponse(
            ['message' => $result->getMessage()],
            Response::HTTP_BAD_REQUEST
        );
    }

    #[Route('/api/profile/update', name: 'app_profile_api_update', methods: ['PUT'])]
    public function updateProfile(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        if (!$user || $user->getId() !== $request->get('id')) {
            return new JsonResponse(
                ['message' => 'You are not authorized to access this page.'],
                Response::HTTP_FORBIDDEN
            );
        }

        $profileCard = new ProfileCard(
            $request->get('id'),
            $request->get('displayName'),
            $request->get('about'),
            new \DateTime($request->get('dateOfBirth'))
        );

        $result = $this->profileManager->updateProfile(
            $user,
            $profileCard
        );

        if ($result->isSuccess()) {
            return new JsonResponse(
                ['message' => $result->getMessage()],
                Response::HTTP_OK
            );
        }

        return new JsonResponse(
            ['message' => $result->getMessage()],
            Response::HTTP_BAD_REQUEST
        );
    }
}
