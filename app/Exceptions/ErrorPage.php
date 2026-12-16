<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Renders the shared `errors/Error` Inertia page with the right HTTP status.
 */

/**
 * comment
 */
final class ErrorPage
{
    public static function response(Request $request, int $status, string $title, string $message, bool $retryable = false): Response
    {
        return Inertia::render('errors/Error', [
            'status' => $status,
            'title' => $title,
            'message' => $message,
            'retryable' => $retryable,
        ])->toResponse($request)->setStatusCode($status);
    }
}
