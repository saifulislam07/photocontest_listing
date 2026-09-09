<?php

use App\Http\Middleware\EnsureContestLinkAccess;
use App\Http\Middleware\LogApiRequest;
use App\Support\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->redirectGuestsTo(fn ($request) => $request->is('admin*') ? route('admin.login') : route('login'));

        $middleware->alias([
            'contest.link.access' => EnsureContestLinkAccess::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
            'api.log' => LogApiRequest::class,
        ]);

        /*
         * Request logging has to wrap the whole API pipeline, not sit inside
         * the route group: SubstituteBindings runs before route middleware, so
         * a 404 from a missing {contest:slug} would otherwise never be logged.
         */
        $middleware->prependToGroup('api', LogApiRequest::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        /*
         * Every API error leaves through the same envelope with a code from
         * App\Support\ErrorCode (plan 3.1) -- the React and mobile clients
         * branch on `code`, never on the message text.
         */
        $apiError = function (ErrorCode $code, string $message, array $errors = []) {
            return response()->json([
                'status' => false,
                'message' => $message,
                'code' => $code->value,
                'errors' => (object) $errors,
                'data' => null,
            ], $code->status());
        };

        $exceptions->render(function (ValidationException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(ErrorCode::ValidationError, 'Validation failed', $e->errors());
            }
        });

        $exceptions->render(function (AuthenticationException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(ErrorCode::Unauthenticated, 'Unauthenticated');
            }
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(ErrorCode::Forbidden, 'This action is unauthorized');
            }
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(ErrorCode::NotFound, 'Resource not found');
            }
        });

        $exceptions->render(function (ThrottleRequestsException $e, $request) use ($apiError) {
            if ($request->is('api/*')) {
                return $apiError(ErrorCode::RateLimited, 'Too many requests');
            }
        });
    })->create();
