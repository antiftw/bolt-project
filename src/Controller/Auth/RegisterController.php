<?php

namespace App\Controller\Auth;


use App\Model\ReturnResult;
use App\Service\Security\UserManager;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Validator\ConstraintViolationList;

class RegisterController extends AbstractController
{
    private UserManager $userManager;

    public function __construct(UserManager $userManager) {
        $this->userManager = $userManager;
    }

    #[Route('/api/register', name: 'app_api_register')]
    public function registerUser(Request $request) : Response
    {
        $result =  $this->userManager->createUser(
            $request->get('email'),
            $request->get('password'),
            UserStatus::ENABLED,
            ['ROLE_MEMBER'],
            $request->get('username')
        );
        $content = null;
        if($result->isSuccess()) {
            /** @var User $content */
            $content = $result->getContent();
        }else {
            $message = '';
            /** @var ConstraintViolationList $violations */
            $violations = $result->getContent();
            foreach($violations as $violation) {
                $message = $message . ' ' . $violation->getMessage();
            }
            $content = ['message' => $message];
        }

        return new JsonResponse(
            $content,
            $result->isSuccess() ? Response::HTTP_CREATED : Response::HTTP_BAD_REQUEST
        );
    }
}
