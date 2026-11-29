<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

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

        // Format galat sesuai kontrak DESIGN.md §8.3: errors berisi satu pesan per field.
        $exceptions->render(fn (ValidationException $e) => response()->json([
            'message' => 'Periksa kembali isian formulir.',
            'errors' => array_map(fn (array $messages) => $messages[0], $e->errors()),
        ], 422));
        $exceptions->render(fn (AuthenticationException $e) => response()->json(['message' => 'Sesi berakhir, silakan masuk lagi.'], 401));
        $exceptions->render(fn (NotFoundHttpException $e) => response()->json(['message' => 'Data tidak ditemukan.'], 404));
    })->create();
