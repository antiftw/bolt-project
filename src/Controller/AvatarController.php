<?php

namespace App\Controller;

use App\Service\Core\FileManager;
use Bolt\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class AvatarController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private FileManager $fileManager,
    ) {
    }

    #[Route('/api/profile/avatar/upload', name: 'app_profile_api_upload_avatar', methods: ['POST'])]
    public function upload(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        // Set the request parameters to match the filemanager's expectations,
        // defines the upload location and path: files/avatars/file.ext
        $request->query->set('location', 'files');
        $request->query->set('path', 'avatars');

        try {
            $response = $this->fileManager->handleUpload($request);

            if (Response::HTTP_OK !== $response->getStatusCode()) {
                return new JsonResponse(
                    $response->getContent(),
                    Response::HTTP_BAD_REQUEST
                );
            }

            $avatarFile = json_decode($response->getContent());
            // Update the user's avatar
            $user->setAvatar($avatarFile);
            // $this->em->persist($user);
            $this->em->flush();

            return new JsonResponse(
                ['filename' => $avatarFile]
            );
        } catch (\Throwable $e) {
            return new JsonResponse(
                $e->getMessage(),
                Response::HTTP_BAD_REQUEST
            );
        }
    }
}
