<?php

declare(strict_types=1);

namespace App\Domains\Identity\Password\Http\Controllers;

use App\Domains\Identity\Password\Exceptions\InvalidPasswordResetTokenException;
use App\Domains\Identity\Password\Exceptions\PasswordResetDeliveryException;
use App\Domains\Identity\Password\Http\Requests\ForgotPasswordRequest;
use App\Domains\Identity\Password\Http\Requests\ResetPasswordRequest;
use App\Domains\Identity\Password\Services\PasswordResetService;
use App\Domains\Identity\Users\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;

final class PasswordResetController
{
    public function __construct(
        private readonly PasswordResetService $passwordResetService,
    ) {}

    public function showForgotForm(): View
    {
        return view('auth.forgot-password');
    }

    public function showResetForm(Request $request): View
    {
        return view('auth.reset-password', [
            'token' => (string) $request->query('token', ''),
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function forgot(
        ForgotPasswordRequest $request,
    ): JsonResponse|RedirectResponse {
        $user = User::query()
            ->where('email', $request->validated('email'))
            ->first();

        $customerOnly = $request->routeIs('customer.password.email');

        if (
            $user !== null
            && $this->passwordResetService->canRequestReset($user, $customerOnly)
        ) {
            try {
                $this->passwordResetService->createToken(
                    user: $user,
                    customerOnly: $customerOnly,
                );
            } catch (PasswordResetDeliveryException $exception) {
                // Keep the public response identical for existing and unknown accounts.
                Log::warning('Password reset email delivery failed.', [
                    'exception' => $exception::class,
                    'previous_exception' => $exception->getPrevious() ? $exception->getPrevious()::class : null,
                ]);
            }
        }

        $message = $customerOnly ? __('customer.reset_sent') : 'If the email address exists, a password reset link has been sent.';

        if ($this->wantsJson($request)) {
            return response()->json([
                'message' => $message,
            ]);
        }

        $redirect = redirect();

        if ($customerOnly) {
            return $redirect
                ->route('customer.password.request', [
                    'locale' => $request->route('locale', app()->getLocale()),
                ])
                ->with('status', $message);
        }

        return $redirect
            ->route('password.request')
            ->with('status', $message);
    }

    public function reset(
        ResetPasswordRequest $request,
    ): JsonResponse|RedirectResponse {
        try {
            $this->passwordResetService->resetPassword(
                token: $request->validated('token'),
                newPassword: $request->validated('password'),
                customerOnly: $request->routeIs('customer.password.update'),
            );
        } catch (InvalidPasswordResetTokenException $exception) {
            $message = $request->routeIs('customer.password.update')
                ? __('customer.reset_invalid')
                : $exception->getMessage();

            if ($this->wantsJson($request)) {
                return response()->json([
                    'message' => $message,
                ], 422);
            }

            return back()
                ->withErrors([
                    'token' => $message,
                ])
                ->withInput($request->only('email', 'token'));
        } catch (InvalidArgumentException $exception) {
            $message = $request->routeIs('customer.password.update')
                ? __('customer.password_policy_error')
                : $exception->getMessage();

            if ($this->wantsJson($request)) {
                return response()->json([
                    'message' => $message,
                ], 422);
            }

            return back()
                ->withErrors([
                    'password' => $message,
                ])
                ->withInput($request->only('email', 'token'));
        }

        if ($this->wantsJson($request)) {
            return response()->json([
                'message' => 'Password has been reset successfully.',
            ]);
        }

        if ($request->routeIs('customer.password.update')) {
            return redirect()
                ->route('customer.login', [
                    'locale' => $request->route('locale', app()->getLocale()),
                ])
                ->with('status', __('customer.reset_success'));
        }

        return redirect()
            ->route('authentication.login')
            ->with('status', 'Password has been reset successfully.');
    }

    private function wantsJson(Request $request): bool
    {
        return $request->expectsJson()
            || $request->is('api/*');
    }
}
