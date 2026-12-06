<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Http\Controllers;

use App\Domains\Identity\Customer\Exceptions\CustomerVerificationDeliveryException;
use App\Domains\Identity\Customer\Http\Requests\CustomerRegistrationRequest;
use App\Domains\Identity\Customer\Http\Requests\CustomerResendVerificationRequest;
use App\Domains\Identity\Customer\Services\CustomerRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

final class CustomerRegistrationController
{
    public function __construct(
        private readonly CustomerRegistrationService $registration,
    ) {}

    public function create(): View
    {
        return view('customer.auth.register');
    }

    public function notice(): View
    {
        return view('customer.auth.verification-notice');
    }

    public function store(CustomerRegistrationRequest $request): RedirectResponse
    {
        try {
            $this->registration->register($request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()
                ->withErrors(['password' => __('customer.password_policy_error')])
                ->withInput($request->safe()->except(['password', 'password_confirmation']));
        } catch (CustomerVerificationDeliveryException) {
            // Keep the public response generic. The pending account can request
            // a fresh verification link without exposing mail infrastructure.
        }

        return redirect()
            ->route('customer.verification.notice')
            ->with('status', __('customer.registration_sent'));
    }

    public function verify(Request $request): RedirectResponse
    {
        $verified = $this->registration->verifyEmail(
            (string) $request->query('token', ''),
        );

        if (! $verified) {
            return redirect()
                ->route('customer.verification.notice')
                ->with('error', __('customer.verification_invalid'));
        }

        return redirect()
            ->route('customer.login')
            ->with('status', __('customer.verification_success'));
    }

    public function resend(CustomerResendVerificationRequest $request): RedirectResponse
    {
        try {
            $this->registration->resendVerification(
                (string) $request->validated('email'),
            );
        } catch (TooManyRequestsHttpException) {
            return back()->withErrors([
                'email' => __('customer.too_many_requests'),
            ]);
        } catch (CustomerVerificationDeliveryException) {
            // Do not reveal whether an address belongs to a customer account.
        }

        return redirect()
            ->route('customer.verification.notice')
            ->with('status', __('customer.verification_resent'));
    }
}
