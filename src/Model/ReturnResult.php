<?php

namespace App\Model;

class ReturnResult
{
    private string $message;
    private bool $success;
    private mixed $content;

    public function __construct(
        string $message = '',
        bool $success = true,
        mixed $content = null
    ) {
        $this->message = $message;
        $this->success = $success;
        $this->content = $content;
    }

    public function getMessage(): string
    {
        return $this->message;
    }

    public function setMessage(string $message): self
    {
        $this->message = $message;

        return $this;
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function setSuccess(bool $success): self
    {
        $this->success = $success;

        return $this;
    }

    public function getContent(): mixed
    {
        return $this->content;
    }

    public function setContent(mixed $content): self
    {
        $this->content = $content;

        return $this;
    }
}
