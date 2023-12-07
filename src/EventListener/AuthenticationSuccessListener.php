<?php

namespace App\EventListener;

use Bolt\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class AuthenticationSuccessListener implements EventSubscriberInterface
{
    public function __construct(
        private ParameterBagInterface $params
    ) {
    }

    public function onAuthenticationSuccessResponse(AuthenticationSuccessEvent $event): void
    {
        /** @var User $user */
        $user = $event->getUser();
        // I think this check is not necessary, since the AuthenticationSuccessListener is
        // only called when the user is logged in, and the user present in th AuthenticationSuccessEvent
        // is always an instance of UserInterface. So this check is always true.
        // Bit weird that it is in the docs though.
        //        if (!$user instanceof UserInterface) {
        //            return;
        //        }
        $payload = $event->getData();
        $payload['id'] = $user->getId();
        $payload['displayName'] = $user->getDisplayName();
        $payload['username'] = $user->getUsername();
        $payload['email'] = $user->getEmail();
        $payload['about'] = $user->getAbout();
        // If avatar is not set we fill in the default avatar, otherwise we will get a 404 error.
        $payload['avatar'] = $user->getAvatar() ?? 'avatars/avatar.png';
        // We save the expiration timestamp of the JWT token, so we don't have to calculate it in the frontend.
        $payload['exp'] = (new \DateTime())->getTimestamp() + $this->params->get('lexik_jwt_authentication.token_ttl');

        $event->setData($payload);
    }

    public static function getSubscribedEvents()
    {
        return [
            'lexik_jwt_authentication.on_authentication_success' => 'onAuthenticationSuccessResponse',
        ];
    }
}
