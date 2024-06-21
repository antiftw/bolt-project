<?php

namespace App\Controller\Auth;

use App\Service\User\ProfileManager;
use App\Service\User\UserManager;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\ConstraintViolationList;

class RegisterController extends AbstractController
{
    public function __construct(
        private readonly UserManager    $userManager,
        private readonly ProfileManager $profileManager
    ) {
    }

    #[Route('/api/register', name: 'app_api_register')]
    public function registerUser(Request $request): Response
    {
        $result = $this->userManager->createUser(
            $request->get('email'),
            $request->get('password'),
            UserStatus::ENABLED,
            ['ROLE_MEMBER'],
            $request->get('username')
        );

        if ($result->isSuccess()) {
            /** @var User $content */
            $content = $result->getContent();

            $this->profileManager->createProfile(
                $content,
                new \DateTime()
            );
            // Serialize so we can return it in the JsonResponse
            $content = $content->serialize();
        } else {
            $content = ['message' => $this->getErrorMessages($result->getContent())];
        }

        return new JsonResponse(
            $content,
            $result->isSuccess() ? Response::HTTP_CREATED : Response::HTTP_BAD_REQUEST
        );
    }

    protected function getErrorMessages(ConstraintViolationList $violations): string
    {
        $message = '';
        for ($i = 0; $i < count($violations); ++$i) {
            $message = $message.$violations[$i]->getMessage();
            if (count($violations) > 1 && $i < count($violations) - 1) {
                $message = $message.PHP_EOL;
            }
        }

        return $message;
    }
}
