<?php

namespace App\Service\Core;

use App\Model\ReturnResult;
use Symfony\Component\Translation\TranslatableMessage;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\GroupSequence;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ValidationManager
{
    private ValidatorInterface $validator;

    public function __construct(ValidatorInterface $validator)
    {
        $this->validator = $validator;
    }

    public function validate(mixed $validatable, Constraint|array $constraints = null, string|GroupSequence|array $groups = null): ReturnResult
    {
        $violations = $this->validator->validate($validatable, $constraints, $groups);
        if(count($violations)> 0) {
            return new ReturnResult(
                new TranslatableMessage('validation.failed', ['%class%' => get_class($validatable)]),
                false,
                $violations
            );
        }
        return new ReturnResult(
            new TranslatableMessage('validation.succeeded', ['%class%' => get_class($validatable)]),
            true
        );
    }
}
