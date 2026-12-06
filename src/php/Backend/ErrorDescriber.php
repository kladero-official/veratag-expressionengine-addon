<?php

declare(strict_types=1);

namespace VeraTag\ExpressionEngine\Backend;

use VeraTag\ExpressionEngine\Domain\DomainError;

final readonly class ErrorDescriber
{
    public function describe(HttpResponse $response): DomainError
    {
        // Only the transport-validated, bounded and redacted diagnostic is included.
        $message = 'Backend HTTP ' . $response->code . ($response->status !== '' ? ' ' . $response->status : '');
        $status = $response->code >= 400 && $response->code < 600 ? $response->code : 502;
        if ($response->errorMessage !== null) {
            $message .= ' - ' . $response->errorMessage;
        }
        return new DomainError('veratag_backend_response', $message, $status, 'remote-backend-response');
    }
}
