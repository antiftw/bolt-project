<?php

namespace App\Service\User;

use App\Model\ReturnResult;
use App\Service\Core\ValidationManager;
use Bolt\Entity\User;
use Bolt\Enum\UserStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Translation\TranslatableMessage;

class UserManager
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ParameterBagInterface $param,
        private PasswordManager $passwordManager,
        private ValidationManager $validator,
    ) {
    }

    /**
     * @param string[] $role
     */
    public function createUser(
        string $email,
        string $plainPassword,
        string $status = UserStatus::ENABLED,
        array $role = ['ROLE_USER'],
        string $username = null,
        string $displayName = null,
        string $avatar = 'avatars/avatar.png',
        string $about = 'Something about me..',
    ): ReturnResult {
        $user = new User();
        $passwordResult = $this->passwordManager->hashPassword($user, $plainPassword);
        if (!$passwordResult->isSuccess()) {
            return $passwordResult;
        }

        $hashedPassword = $passwordResult->getContent();
        $user->setEmail($email);
        $user->setPlainPassword($plainPassword);
        $user->setPassword($hashedPassword);
        $user->setRoles($role);
        $user->setStatus($status);
        $user->setAvatar($avatar);
        $user->setAbout($about);
        // Since we want unique usernames, choosing the email-address when none is specified seems like a logical choice
        $username = $username ?? $email;
        $user->setUsername($username);

        // Check if the display name is set, if not, use the username
        $user->setDisplayName($displayName ?? ucfirst($username));

        $result = $this->validator->validate($user, null, ['add_user']);

        $message = $result->isSuccess()
            ? new TranslatableMessage('successfully.created.user', ['%email%' => $email, '%username%' => $username])
            : new TranslatableMessage(
                'encountered.errors.when.creating.user',
                ['%email%' => $email, '%count%' => count($result->getContent())]
            );

        if ($result->isSuccess()) {
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            return new ReturnResult($message, true, $user);
        }

        return new ReturnResult($message, false, $result->getContent());
    }

    public function updatePassword(User $user, string $plainPassword) : ReturnResult {
        $passwordResult = $this->passwordManager->hashPassword($user, $plainPassword);
        if (!$passwordResult->isSuccess()) {
            return $passwordResult;
        }

        $hashedPassword = $passwordResult->getContent();
        $user->setPlainPassword($plainPassword);
        $user->setPassword($hashedPassword);

        $result = $this->validator->validate($user, null, ['edit_user']);

        $message = $result->isSuccess()
            ? new TranslatableMessage('successfully.updated.password', ['%email%' => $user->getEmail()])
            : new TranslatableMessage(
                'encountered.errors.when.updating.password',
                ['%email%' => $user->getEmail(), '%count%' => count($result->getContent())]
            );

        if ($result->isSuccess()) {
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            return new ReturnResult($message, true, $user);
        }

        return new ReturnResult($message, false, $result->getContent());
    }

    /**
     * @return string[]
     */
    public function getAvailableRoles(): array
    {
        $roleHierarchy = $this->param->get('security.role_hierarchy.roles');
        $keys = array_keys($roleHierarchy);
        // todo-2022: move the flatten array "feature" to a "AntiFTWBundle" with array functions so we have it at a separate function
        $flat = [];
        // Flatten array, since it's nested because of the role hierarchy
        // from https://stackoverflow.com/questions/526556/how-to-flatten-a-multi-dimensional-array-to-simple-one-in-php
        array_walk_recursive($roleHierarchy, function ($v) use (&$flat) { $flat[] = $v; });

        // merge the keys and the flattened contents, and remove duplicates
        return array_unique(array_merge($keys, $flat));
    }

    public function isRoleAllowed(string $role): bool
    {
        return in_array($role, $this->getAvailableRoles());
    }

    /**
     * @param string[] $roles
     */
    public function areRolesAllowed(array $roles): ReturnResult
    {
        $allowed = [];
        $disallowed = [];
        $result = true;
        foreach ($roles as $role) {
            if (!$this->isRoleAllowed($role)) {
                $disallowed[] = $role;
                $result = false;
            } else {
                $allowed[] = $role;
            }
        }

        return $result
            ? new ReturnResult(
                new TranslatableMessage('all.roles.are.allowed', ['%count%' => count($allowed)]),
                true,
                $allowed
            )
            : new ReturnResult(
                new TranslatableMessage('some.roles.are.not.allowed', ['%count%' => count($disallowed)]),
                false,
                $disallowed
            )
        ;
    }

    public function getUserById(int $id): ReturnResult
    {
        $repo = $this->entityManager->getRepository(User::class);
        $user = $repo->find($id);

        if ($user) {
            return new ReturnResult(
                new TranslatableMessage('successfully.fetched.user', ['%id%' => $id]),
                true,
                $user
            );
        }

        return new ReturnResult(
            new TranslatableMessage('error.fetching.user', ['%id%' => $id]),
            false
        );
    }

    public function getUserByEmail(string $email): ReturnResult
    {
        $repo = $this->entityManager->getRepository(User::class);
        $user = $repo->findOneBy(['email' => $email]);

        if ($user) {
            return new ReturnResult(
                new TranslatableMessage('successfully.fetched.user', ['%id%' => $email]),
                true,
                $user
            );
        }

        return new ReturnResult(
            new TranslatableMessage('error.fetching.user', ['%id%' => $email]),
            false
        );
    }

    public function getUserByUsername(string $username): ReturnResult
    {
        $repo = $this->entityManager->getRepository(User::class);
        $user = $repo->findOneBy(['username' => $username]);

        if ($user) {
            return new ReturnResult(
                new TranslatableMessage('successfully.fetched.user', ['%id%' => $username]),
                true,
                $user
            );
        }

        return new ReturnResult(
            new TranslatableMessage('error.fetching.user', ['%id%' => $username]),
            false
        );
    }

    public function getUserByCredentials(string $credentials): ReturnResult
    {
        $repo = $this->entityManager->getRepository(User::class);
        $user = $repo->findOneByCredentials($credentials);

        if ($user) {
            return new ReturnResult(
                new TranslatableMessage('successfully.fetched.user', ['%id%' => $credentials]),
                true,
                $user
            );
        }

        return new ReturnResult(
            new TranslatableMessage('error.fetching.user', ['%id%' => $credentials]),
            false
        );
    }
}
