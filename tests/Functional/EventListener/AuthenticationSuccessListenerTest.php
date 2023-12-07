<?php

use App\Tests\Factory\UserFactory;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Response;

beforeEach(function () {
    /* @var EventDispatcher $dispatcher */
    $this->dispatcher = $this->getContainer()->get('event_dispatcher');
});

it('should call listener when "on_authentication_success" is dispatched ', function () {
    // Arrange
    $user = UserFactory::createOne()->object();
    $params = $this->getContainer()->getParameterBag();
    $this->dispatcher->addListener(
        'lexik_jwt_authentication.on_authentication_success',
        function (AuthenticationSuccessEvent $event) use ($user, $params) {
            $payload = $event->getData();
            $payload['id'] = $user->getId();
            $payload['displayName'] = $user->getDisplayName();
            $payload['username'] = $user->getUsername();
            $payload['email'] = $user->getEmail();
            $payload['about'] = $user->getAbout();
            // If avatar is not set we fill in the default avatar, otherwise we will get a 404 error.
            $payload['avatar'] = $user->getAvatar() ?? 'avatars/avatar.png';
            // We save the expiration timestamp of the JWT token, so we don't have to calculate it in the frontend.
            $payload['exp'] = (new \DateTime())->getTimestamp() + $params->get('lexik_jwt_authentication.token_ttl');

            $event->setData($payload);
        }
    );
    $event = new AuthenticationSuccessEvent(
        ['token' => 'token'],
        $user,
        new Response()
    );

    // Act
    $this->dispatcher->dispatch($event, 'lexik_jwt_authentication.on_authentication_success');

    // Assert
    expect($event->getData())->toBe([
        'token' => 'token',
        'id' => $user->getId(),
        'displayName' => $user->getDisplayName(),
        'username' => $user->getUsername(),
        'email' => $user->getEmail(),
        'about' => $user->getAbout(),
        'avatar' => $user->getAvatar() ?? 'avatars/avatar.png',
        'exp' => (new \DateTime())->getTimestamp() + $params->get('lexik_jwt_authentication.token_ttl'),
    ]);
});
