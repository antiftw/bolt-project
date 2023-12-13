<?php

namespace App\Model;

use Bolt\Entity\User;

class Profile
{
    private User $user;
    private \DateTime $dateOfBirth;
    private string $slug;

    public function __construct(
        User $user = new User(),
        \DateTime $dateOfBirth = new \DateTime('1900-01-01'),
        string $slug = 'member-0',
    ) {
        $this->user = $user;
        $this->dateOfBirth = $dateOfBirth;
        $this->slug = $slug;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): Profile
    {
        $this->user = $user;

        return $this;
    }

    public function getDateOfBirth(): \DateTime
    {
        return $this->dateOfBirth;
    }

    public function setDateOfBirth(\DateTime $dateOfBirth): self
    {
        $this->dateOfBirth = $dateOfBirth;

        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): Profile
    {
        $this->slug = $slug;

        return $this;
    }

    public function serialize(): array
    {
        return [
            'userId' => $this->user->getId(),
            'dateOfBirth' => $this->dateOfBirth->format('Y-m-d'),
            'slug' => $this->slug,
        ];
    }
}
