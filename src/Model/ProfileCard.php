<?php

namespace App\Model;

class ProfileCard
{
    private int $userId;
    private string $displayName;
    private string $about;
    private \DateTime $dateOfBirth;

    public function __construct(
        int $userId = 0,
        string $displayName = '',
        string $about = '',
        \DateTime $dateOfBirth = null
    ) {
        $this->userId = $userId;
        $this->displayName = $displayName;
        $this->about = $about;
        $this->dateOfBirth = $dateOfBirth ?? new \DateTime('1900-01-01');
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): self
    {
        $this->userId = $userId;

        return $this;
    }

    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    public function setDisplayName(string $displayName): self
    {
        $this->displayName = $displayName;

        return $this;
    }

    public function getAbout(): string
    {
        return $this->about;
    }

    public function setAbout(string $about): self
    {
        $this->about = $about;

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
}
