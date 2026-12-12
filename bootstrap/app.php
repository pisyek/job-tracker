<?php

use App\Exceptions\InvalidStatusTransition;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // A move the pipeline forbids is the user's input being wrong, so it is answered like any
        // other validation error on "status": back to the form with the message, or a 422 on the API.
        $exceptions->map(
            InvalidStatusTransition::class,
            fn (InvalidStatusTransition $e) => ValidationException::withMessages(['status' => $e->getMessage()]),
        );
    })->create();
