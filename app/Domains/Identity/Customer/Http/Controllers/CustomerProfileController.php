<?php

declare(strict_types=1);

namespace App\Domains\Identity\Customer\Http\Controllers;

use App\Domains\Identity\Customer\Http\Requests\RequestCustomerEmailChange;
use App\Domains\Identity\Customer\Http\Requests\UpdateCustomerProfileRequest;
use App\Domains\Identity\Customer\Services\CustomerEmailChangeService;
use App\Domains\Identity\Customer\Services\CustomerProfileService;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Contracts\UserAddressLifecycleManager;
use App\Domains\Localization\Enums\MoroccanRegion;
use App\Domains\Localization\Models\Address;
use App\Domains\Media\Enums\MediaCategory;
use App\Domains\Media\Services\MediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

final class CustomerProfileController
{
    public function __construct(
        private readonly CustomerProfileService $profiles,
        private readonly CustomerEmailChangeService $emailChanges,
        private readonly UserAddressLifecycleManager $addresses,
        private readonly MediaService $media,
    ) {}

    public function updateLocale(Request $request): RedirectResponse
    {
        $customer = $request->user();

        abort_unless(
            $customer instanceof User
            && $customer->hasRole('customer')
            && ! $customer->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
                'user',
            ]),
            403,
        );

        $data = $request->validate([
            'locale' => ['required', 'string', 'in:fr,ar,en'],
            'return_to' => ['sometimes', 'nullable', 'string', 'max:2048'],
        ]);

        $customer->forceFill(['locale' => $data['locale']])->save();
        app()->setLocale($data['locale']);

        $message = __('customer.language_updated');
        $returnTo = $request->input('return_to');

        if (
            is_string($returnTo)
            && str_starts_with($returnTo, '/')
            && ! str_starts_with($returnTo, '//')
            && ! str_contains($returnTo, chr(92))
            && ! preg_match('/[\r\n]/', $returnTo)
            && parse_url($returnTo, PHP_URL_HOST) === null
            && parse_url($returnTo, PHP_URL_SCHEME) === null
        ) {
            return redirect()->to($returnTo)->with('success', $message);
        }

        return redirect()->route('customer.dashboard')->with('success', $message);
    }

    public function edit(Request $request): View
    {
        $customer = $request->user();

        abort_unless(
            $customer instanceof User
            && $customer->hasRole('customer')
            && ! $customer->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
                'user',
            ]),
            403,
        );

        $customer->load(['addresses.country', 'profileImage']);

        return view('customer.profile.edit', [
            'user' => $customer,
            'addresses' => $customer->addresses,
            'regions' => MoroccanRegion::values(),
        ]);
    }

    public function uploadProfileImage(Request $request): RedirectResponse
    {
        $customer = $request->user();

        abort_unless(
            $customer instanceof User
            && $customer->hasRole('customer')
            && ! $customer->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
                'user',
            ]),
            403,
        );

        $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp'],
        ]);

        $file = $request->file('file');
        abort_unless($file instanceof UploadedFile, 422);

        $this->media->upload(
            $customer,
            $customer,
            $file,
            MediaCategory::PROFILE_IMAGE->value,
        );

        return redirect()
            ->route('customer.profile.edit')
            ->with('success', __('customer.photo_updated'));
    }

    public function deleteProfileImage(Request $request): RedirectResponse
    {
        $customer = $request->user();

        abort_unless(
            $customer instanceof User
            && $customer->hasRole('customer')
            && ! $customer->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
                'user',
            ]),
            403,
        );

        $profileImage = $customer->profileImage()->firstOrFail();
        $this->media->delete($customer, $profileImage);

        return redirect()
            ->route('customer.profile.edit')
            ->with('success', __('customer.photo_removed'));
    }

    public function update(UpdateCustomerProfileRequest $request): RedirectResponse
    {
        $customer = $request->user();

        abort_unless($customer instanceof User, 403);

        $this->profiles->update($customer, $request->validated());

        return redirect()
            ->route('customer.profile.edit')
            ->with('success', __('customer.profile_updated'));
    }

    public function storeAddress(Request $request): RedirectResponse|JsonResponse
    {
        $customer = $request->user();
        abort_unless($customer instanceof User && $customer->hasRole('customer'), 403);
        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'in:'.implode(',', MoroccanRegion::values())],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);
        $address = $this->addresses->createForUser((string) $customer->getKey(), (string) $customer->getKey(), $data);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => __('customer.address_added'),
                'data' => ['id' => (string) $address->getKey()],
            ], 201);
        }

        return redirect()->route('customer.profile.edit')->with('success', 'Adresse ajoutée à votre carnet.');
    }

    public function updateAddress(Request $request, Address $address): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer instanceof User && $customer->hasRole('customer'), 403);

        $data = $request->validate([
            'number' => ['nullable', 'string', 'max:50'],
            'street' => ['required', 'string', 'max:255'],
            'floor' => ['nullable', 'string', 'max:50'],
            'city' => ['required', 'string', 'max:120'],
            'region' => ['nullable', 'string', 'in:'.implode(',', MoroccanRegion::values())],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);

        $this->addresses->updateAddressForUser(
            (string) $customer->getKey(),
            (string) $customer->getKey(),
            (string) $address->getKey(),
            $data,
        );

        return redirect()->route('customer.profile.edit')->with('success', __('customer.address_updated'));
    }

    public function setPrimaryAddress(Request $request, Address $address): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer instanceof User && $customer->hasRole('customer'), 403);
        $this->addresses->setPrimaryForUser((string) $customer->getKey(), (string) $customer->getKey(), (string) $address->getKey());

        return redirect()->route('customer.profile.edit')->with('success', __('customer.primary_address_updated'));
    }

    public function deleteAddress(Request $request, Address $address): RedirectResponse
    {
        $customer = $request->user();
        abort_unless($customer instanceof User && $customer->hasRole('customer'), 403);
        $this->addresses->deleteForUser((string) $customer->getKey(), (string) $customer->getKey(), (string) $address->getKey());

        return redirect()->route('customer.profile.edit')->with('success', __('customer.address_deleted'));
    }

    public function requestEmailChange(RequestCustomerEmailChange $request): RedirectResponse
    {
        $customer = $request->user();

        abort_unless($customer instanceof User, 403);

        $this->emailChanges->requestChange(
            customer: $customer,
            newEmail: $request->validated('new_email'),
            password: $request->validated('current_password'),
        );

        return redirect()
            ->route('customer.profile.edit')
            ->with('success', __('customer.email_change_sent'));
    }

    public function verifyEmailChange(Request $request): RedirectResponse
    {
        $verified = $this->emailChanges->verifyChange(
            (string) $request->query('token', ''),
        );

        if (! $verified) {
            return redirect()
                ->route('customer.login', ['locale' => app()->getLocale()])
                ->withErrors([
                    'email' => __('customer.email_change_invalid'),
                ]);
        }

        return redirect()
            ->route('customer.login', ['locale' => app()->getLocale()])
            ->with('status', __('customer.email_change_success'));
    }
}
