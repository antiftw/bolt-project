<?php

namespace App\Model;

class Profile
{
    private int $userId;
    private \DateTime $dateOfBirth;

    public function __construct(
        int $userId = 0,
        \DateTime $dateOfBirth = new \DateTime('1900-01-01')
    ) {
        $this->userId = $userId;
        $this->dateOfBirth = $dateOfBirth;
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
