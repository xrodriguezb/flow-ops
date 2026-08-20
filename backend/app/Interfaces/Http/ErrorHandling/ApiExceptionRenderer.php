<?php

declare(strict_types=1);

namespace App\Interfaces\Http\ErrorHandling;

use App\Domain\Cases\Exceptions\CaseAlreadyAssigned;
use App\Domain\Cases\Exceptions\CaseNotAssigned;
use App\Domain\Cases\Exceptions\CaseNotFound;
use App\Domain\Cases\Exceptions\InvalidCaseTransition;
use App\Domain\Cases\Exceptions\SlaAlreadyBreached;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Maps every exception that can reach an API request into the same error
 * contract: {"error": {"code", "message", "details"}}. Domain and
 * Application exceptions never carry an HTTP status themselves, this is
 * the one place that decides what status each failure becomes.
 */
final class ApiExceptionRenderer
{
    public function render(Throwable $e): JsonResponse
    {
        [$status, $code, $message, $details] = match (true) {
            $e instanceof ValidationException => [422, 'VALIDATION_FAILED', 'The given data was invalid.', $e->errors()],
            $e instanceof CaseNotFound => [404, 'CASE_NOT_FOUND', $e->getMessage(), []],
            $e instanceof InvalidCaseTransition => [422, 'INVALID_CASE_TRANSITION', $e->getMessage(), []],
            $e instanceof CaseAlreadyAssigned => [422, 'CASE_ALREADY_ASSIGNED', $e->getMessage(), []],
            $e instanceof CaseNotAssigned => [422, 'CASE_NOT_ASSIGNED', $e->getMessage(), []],
            $e instanceof SlaAlreadyBreached => [409, 'SLA_ALREADY_BREACHED', $e->getMessage(), []],
            $e instanceof AuthenticationException => [401, 'UNAUTHENTICATED', 'Authentication is required.', []],
            $e instanceof AuthorizationException => [403, 'FORBIDDEN', 'You are not authorized to perform this action.', []],
            $e instanceof ModelNotFoundException => [404, 'NOT_FOUND', 'The requested resource was not found.', []],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), $this->codeForStatus($e->getStatusCode()), $this->httpMessage($e), []],
            default => [500, 'INTERNAL_ERROR', 'Something went wrong. Please try again.', []],
        };

        return response()->json([
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => (object) $details,
            ],
        ], $status);
    }

    private function codeForStatus(int $status): string
    {
        return match ($status) {
            404 => 'NOT_FOUND',
            429 => 'TOO_MANY_REQUESTS',
            403 => 'FORBIDDEN',
            default => 'HTTP_ERROR',
        };
    }

    private function httpMessage(HttpExceptionInterface $e): string
    {
        $message = $e->getMessage();

        return $message !== '' ? $message : Response::$statusTexts[$e->getStatusCode()] ?? 'HTTP error.';
    }
}
