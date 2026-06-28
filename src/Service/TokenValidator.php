<?php

namespace App\Service;

use Symfony\Component\HttpFoundation\Request;

class TokenValidator
{
    public function __construct(
        private readonly string $apiToken,
    ) {
    }

    public function isValidRequest(Request $request): bool
    {
        return $request->headers->get('Token') === $this->apiToken;
    }

    public function isValidCookie(?string $cookieToken): bool
    {
        return $cookieToken === $this->apiToken;
    }
}
