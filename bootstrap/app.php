<?php

use App\Exceptions\BusinessRuleException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidStatusTransitionException;
use App\Http\Middleware\EnsureAccountIsActive;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;
use Laravel\Sanctum\Http\Middleware\CheckForAnyAbility;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'ability' => CheckForAnyAbility::class,
            'active.account' => EnsureAccountIsActive::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /**
         * Render API errors with the same {status, message, errors} envelope as the controllers.
         */
        $envelope = fn (string $message, int $code, ?array $errors = null) => response()->json(
            array_filter(['status' => 'error', 'message' => $message, 'errors' => $errors], fn ($value) => $value !== null),
            $code,
        );

        $exceptions->render(function (ValidationException $exception, Request $request) use ($envelope) {
            if ($request->is('api/*')) {
                return $envelope($exception->validator->errors()->first(), 422, $exception->errors());
            }
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($envelope) {
            if ($request->is('api/*')) {
                return $envelope('يرجى تسجيل الدخول للمتابعة', 401, ['code' => 'unauthenticated']);
            }
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) use ($envelope) {
            if ($request->is('api/*')) {
                return $envelope('ليس لديك صلاحية لتنفيذ هذا الإجراء', 403, ['code' => 'forbidden']);
            }
        });

        $exceptions->render(function (BusinessRuleException $exception, Request $request) use ($envelope) {
            if ($request->is('api/*')) {
                return $envelope($exception->getMessage(), $exception->status, ['code' => $exception->errorCode, ...$exception->context]);
            }
        });

        $exceptions->render(function (InsufficientBalanceException $exception, Request $request) use ($envelope) {
            if ($request->is('api/*')) {
                return $envelope('رصيد النقاط غير كافٍ لإتمام العملية، يرجى شحن الرصيد', 409, [
                    'code' => 'insufficient_balance',
                    'balance' => $exception->balance,
                    'required' => $exception->required,
                ]);
            }
        });

        $exceptions->render(function (InvalidStatusTransitionException $exception, Request $request) use ($envelope) {
            if ($request->is('api/*')) {
                return $envelope('لا يمكن تنفيذ هذا الإجراء في حالة الطلب الحالية', 409, [
                    'code' => 'invalid_status_transition',
                    'current_status' => $exception->from->value,
                ]);
            }
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) use ($envelope) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof TooManyRequestsHttpException) {
                return $envelope('محاولات كثيرة، يرجى المحاولة بعد قليل', 429, [
                    'code' => 'too_many_requests',
                    'retry_after' => (int) ($exception->getHeaders()['Retry-After'] ?? 60),
                ]);
            }

            // The framework turns ModelNotFoundException into a 404 HTTP exception before these callbacks run.
            if ($exception->getPrevious() instanceof ModelNotFoundException) {
                return $envelope('العنصر المطلوب غير موجود', 404, ['code' => 'not_found']);
            }

            return $envelope(match ($exception->getStatusCode()) {
                403 => 'ليس لديك صلاحية لتنفيذ هذا الإجراء',
                404 => 'الرابط المطلوب غير موجود',
                405 => 'طريقة الطلب غير مسموحة',
                default => $exception->getMessage() ?: 'حدث خطأ ما',
            }, $exception->getStatusCode());
        });
    })->create();
