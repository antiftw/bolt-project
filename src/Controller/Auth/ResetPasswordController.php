<?php

namespace App\Controller\Auth;

use Bolt\Configuration\Config;
use Bolt\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

#[Route('/api/recover-password', name: 'app_recover_password_api')]
class ResetPasswordController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private EntityManagerInterface $entityManager,
        private Config $config
    ) {
    }

    /**
     * Process request to initialize a password reset.
     */
    #[Route('', name: 'app_recover_password_api', methods: ['POST'])]
    public function request(Request $request, MailerInterface $mailer, TranslatorInterface $translator): Response
    {
        return $this->processSendingPasswordResetEmail(
            $request->get('username'),
            $mailer,
            $translator
        );
    }

    /**
     * Validates and process the reset URL that the user clicked in their email.
     */
    #[Route('/reset', name: 'app_reset_password_api', methods: ['POST'])]
    public function reset(Request $request, UserPasswordHasherInterface $passwordHasher, TranslatorInterface $translator): Response
    {
        // Get token and password from POST
        $token = $request->get('token');
        $password = $request->get('password');
        try {
            /** @var User $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            return new Response(
                json_encode([
                    'message' => $e->getReason(),
                ]),
                Response::HTTP_BAD_REQUEST,
                ['Content-Type' => 'application/json']
            );
        }

        // A password reset token should be used only once, remove it.
        $this->resetPasswordHelper->removeResetRequest($token);

        // Encode(hash) the plain password, and set it.
        $encodedPassword = $passwordHasher->hashPassword(
            $user,
            $password
        );

        $user->setPassword($encodedPassword);
        $this->entityManager->flush();

        // The session is cleaned up after the password has been changed.
        $this->cleanSessionAfterReset();

        return new Response(
            json_encode([
                'message' => $translator->trans('password.reset.succeeded'),
            ]),
            Response::HTTP_OK,
            ['Content-Type' => 'application/json']
        );
    }

    private function processSendingPasswordResetEmail(
        string $username,
        MailerInterface $mailer,
        TranslatorInterface $translator
    ): Response {
        $response = new JsonResponse(
            ['message' => $translator->trans('if.user.exists.password.reset.mail.has.been.sent')],
            Response::HTTP_OK
        );

        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'username' => $username,
        ]);

        if (!$user) {
            // Do not reveal whether a user account was found or not
            return $response;
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface $e) {
            // If you want to tell the user why a reset email was not sent, uncomment
            // the lines below and change the redirect to 'app_forgot_password_request'.
            // Caution: This may reveal if a user is registered or not.
            //
            // $this->addFlash('reset_password_error', sprintf(
            //     '%s - %s',
            //     $translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_HANDLE, [], 'ResetPasswordBundle'),
            //     $translator->trans($e->getReason(), [], 'ResetPasswordBundle')
            // ));

            return $response;
        }

        $config = $this->config->get('general/reset_password_settings');
        $email = (new TemplatedEmail())
        ->from(new Address($config['mail_from'], $config['mail_name']))
        ->to($user->getEmail())
        ->subject($config['mail_subject'])
        ->htmlTemplate($config['mail_template'])
        ->context([
            'resetToken' => $resetToken,
            'tokenLifetime' => $this->resetPasswordHelper->getTokenLifetime(),
        ]);

        $mailer->send($email);

        return $response;
    }
}
