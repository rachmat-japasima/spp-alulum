<?php

namespace App\Exceptions;

use RuntimeException;

class SpmbApiException extends RuntimeException
{
    public function __construct(
        string $message,
        private string $apiCode = 'error',
        private array $fieldErrors = [],
        private int $apiStatus = 0
    ) {
        parent::__construct($message);
    }

    public function apiCode(): string
    {
        return $this->apiCode;
    }

    public function fieldErrors(): array
    {
        return $this->fieldErrors;
    }

    public function apiStatus(): int
    {
        return $this->apiStatus;
    }
}
