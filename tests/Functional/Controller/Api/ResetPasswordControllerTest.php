<?php

use App\Tests\Factory\UserFactory;
use Bolt\Entity\ResetPasswordRequest;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use SymfonyCasts\Bundle\ResetPassword\Model\ResetPasswordToken;

beforeEach(function () {
    $this->translator = $this->getContainer()->get('translator');
});

it('should initiate password reset request', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();

    // Act
    $client->request('POST', '/api/recover-password', [
        'json' => [
            'username' => $user->getUsername(),
        ],
    ]);

    // Assert
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => $this->translator->trans('if.user.exists.password.reset.mail.has.been.sent'),
    ]);
    $this->assertEmailCount(1);
});

it('should not initiate password reset request when user does not exist', function () {
    // Arrange
    $client = $this->createClient();

    // Act
    $client->request('POST', '/api/recover-password', [
        'json' => [
            'username' => 'not_existing_user',
        ],
    ]);

    // Assert
    // This test does check for a successful response, because we do not want to
    // leak information about the existence of a user.
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => $this->translator->trans('if.user.exists.password.reset.mail.has.been.sent'),
    ]);
    // Since the user does not exist, no email should have been sent.
    $this->assertEmailCount(0);
});

it('should not initiate a password reset request when there is already one active', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();

    $client->request('POST', '/api/recover-password', [
        'json' => [
            'username' => $user->getUsername(),
        ],
    ]);

    // Act
    $client->request('POST', '/api/recover-password', [
        'json' => [
            'username' => $user->getUsername(),
        ],
    ]);

    // Assert
    // This test does check for a successful response, because we do not want to
    // leak information about the existence of a user.
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => $this->translator->trans('if.user.exists.password.reset.mail.has.been.sent'),
    ]);
    // Since no new request should have been created, no email should have been sent.
    $this->assertEmailCount(0);
});

it('should complete password reset request', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();

    // Initiate password reset request so we can complete it.
    $client->request('POST', '/api/recover-password', [
        'json' => [
            'username' => $user->getUsername(),
        ],
    ]);

    /** @var TemplatedEmail $message */
    $message = $this->getMailerMessage(0);
    /** @var ResetPasswordToken $token */
    $token = $message->getContext()['resetToken'];

    /* @var ResetPasswordRequest $resetRequest */

    // Act
    $client->request('POST', '/api/recover-password/reset', [
        'json' => [
            'token' => $token->getToken(),
            'password' => 'new_password',
        ],
    ]);

    // Assert
    $this->assertResponseIsSuccessful();
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => $this->translator->trans('Password reset succeeded'),
    ]);
});

it('should not complete password reset request when token is invalid', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $client = $this->createClient();

    // Initiate password reset request so we can complete it.
    $client->request('POST', '/api/recover-password', [
        'json' => [
            'username' => $user->getUsername(),
        ],
    ]);

    /** @var TemplatedEmail $message */
    $message = $this->getMailerMessage(0);
    /** @var ResetPasswordToken $token */
    $token = $message->getContext()['resetToken'];

    // Act
    $client->request('POST', '/api/recover-password/reset', [
        'json' => [
            'token' => $token->getToken().'invalid',
            'password' => 'new_password',
        ],
    ]);

    // Assert
    $this->assertResponseStatusCodeSame(400);
    $this->assertResponseHeaderSame('content-type', 'application/json');
    $this->assertJsonContains([
        'message' => 'The reset password link is invalid. Please try to reset your password again.',
    ]);
});
