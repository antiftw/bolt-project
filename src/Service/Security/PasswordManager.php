<?php

namespace App\Service\Security;

use App\Model\ReturnResult;
use Bolt\Entity\User;
use Symfony\Component\PasswordHasher\Exception\InvalidPasswordException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Translation\TranslatableMessage;

class PasswordManager
{
    private UserPasswordHasherInterface $hasher;

    public function __construct(UserPasswordHasherInterface $hasher) {

        $this->hasher = $hasher;
    }

    public function hashPassword(User $user, string $plainPassword): ReturnResult
    {
        try{
            return new ReturnResult(
                new TranslatableMessage('successfully.hashed.password'),
                true,
                $this->hasher->hashPassword($user, $plainPassword)
            );
        }catch (InvalidPasswordException $e) {
            return new ReturnResult(
                new TranslatableMessage('error.hashing.password', ['%error_message%' => $e->getMessage()]),
                false
            );
        }
    }

    public function isPasswordValid(User $user, string $plainPassword) : bool
    {
        return $this->hasher->isPasswordValid($user, $plainPassword);
    }
}
