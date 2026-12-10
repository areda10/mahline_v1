<?php

declare(strict_types=1);

namespace App\Domains\Identity\SuperAdminRoot\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Authentication\Models\AuthenticationSession;
use App\Domains\Identity\Authentication\Services\ApiTokenService;
use App\Domains\Identity\Authentication\Services\SessionService;
use App\Domains\Identity\Authorization\Models\Role;
use App\Domains\Identity\Enums\UserStatus;
use App\Domains\Identity\Password\Services\PasswordResetService;
use App\Domains\Identity\UserManagement\Exceptions\UserInvitationDeliveryException;
use App\Domains\Identity\UserManagement\Http\Requests\CreateUserRequest;
use App\Domains\Identity\UserManagement\Services\UserInvitationService;
use App\Domains\Identity\UserManagement\Services\UserManagementService;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Enums\MoroccanRegion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class UserManagementController
{
    public function create(Request $request): View
    {
        $this->authorizeRoot($request);
        Gate::authorize('create', User::class);

        $actor = $request->user();

        $allowedRoles = $actor->hasRole('super_admin_root')
            ? ['super_admin', 'cooperative_admin', 'user']
            : ['cooperative_admin', 'user'];

        $roles = Role::query()
            ->where('is_active', true)
            ->whereIn('slug', $allowedRoles)
            ->orderBy('name')
            ->get(['name', 'slug']);

        $cooperatives = Cooperative::query()
            ->visibleTo($actor)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('super-admin-root.users.create', [
            'roles' => $roles,
            'cooperatives' => $cooperatives,
        ]);
    }

    public function edit(Request $request, User $user): View
    {
        $this->authorizeRoot($request);
        abort_if($user->roles()->where('roles.is_active', true)->whereIn('roles.slug', ['super_admin_root', 'customer'])->exists(), 404);

        Gate::authorize('update', $user);

        $user->load(['roles', 'cooperative', 'primaryAddress.country']);

        return view('super-admin-root.users.edit', [
            'user' => $user,
            'roles' => Role::query()
                ->where('is_active', true)
                ->whereIn('slug', ['super_admin', 'cooperative_admin', 'user'])
                ->orderBy('name')
                ->get(['name', 'slug']),
            'cooperatives' => Cooperative::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    public function update(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        abort_if($user->roles()->where('roles.is_active', true)->whereIn('roles.slug', ['super_admin_root', 'customer'])->exists(), 404);
        Gate::authorize('update', $user);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'telephone' => ['required', 'string', 'max:255'],
            'role_slug' => ['required', Rule::in(['super_admin', 'cooperative_admin', 'user'])],
            'cooperative_id' => [
                Rule::requiredIf(fn (): bool => $request->input('role_slug') !== 'super_admin'),
                'nullable',
                'string',
                Rule::exists('cooperatives', 'id')->whereNull('deleted_at'),
            ],
        ]);

        $roleSlug = $data['role_slug'];
        unset($data['role_slug']);

        try {
            $emailChanged = $user->email !== $data['email'];
            $updatedUser = $userManagementService->updateUserAccount(
                $request->user(),
                $user,
                $data,
                $roleSlug,
            );

            if ($emailChanged && in_array($updatedUser->status, [UserStatus::Active, UserStatus::Pending], true)) {
                $invitationService->sendInvitation(
                    $updatedUser,
                    $updatedUser->status === UserStatus::Active ? 'root_manual_verification' : 'account_activation',
                );
            }
        } catch (UserInvitationDeliveryException) {
            return redirect()
                ->route('root.backoffice.users.show', $user)
                ->with('error', __('user_management.account_update_verification_failed'));
        } catch (\DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('root.backoffice.users.show', $user)
            ->with('success', $emailChanged
                ? __('user_management.account_updated_email_changed')
                : __('user_management.account_updated'));
    }

    public function store(
        CreateUserRequest $request,
        UserManagementService $userManagementService,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        $data = $request->validated();

        $roleSlug = $data['role_slug'];
        $initialStatus = UserStatus::from($data['status']);
        unset($data['role_slug'], $data['status']);

        try {
            $user = $userManagementService->createUser(
                $request->user(),
                $data,
                $roleSlug,
                $initialStatus,
            );

            $invitationService->sendInvitation(
                $user,
                $user->status === UserStatus::Active ? 'root_manual_verification' : 'account_activation',
            );
        } catch (UserInvitationDeliveryException) {
            return back()->with(
                'error',
                __('user_management.account_created_invitation_failed'),
            );
        } catch (\DomainException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('root.backoffice.users.index')
            ->with(
                'success',
                __('user_management.account_created_invitation_sent'),
            );
    }

    public function resendInvitation(
        Request $request,
        User $user,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('resendInvitation', $user);

        try {
            $invitationService->sendInvitation(
                $user,
                $user->status === UserStatus::Active ? 'root_manual_verification' : 'account_activation',
            );
        } catch (UserInvitationDeliveryException) {
            return redirect()
                ->route('root.backoffice.users.show', $user)
                ->with(
                    'error',
                    'L’invitation n’a pas pu être envoyée. Le compte reste actif mais non vérifié ; vous pourrez réessayer.',
                );
        } catch (\DomainException) {
            return redirect()
                ->route('root.backoffice.users.show', $user)
                ->with(
                    'error',
                    __('user_management.invitation_not_allowed'),
                );
        }

        return redirect()
            ->route('root.backoffice.users.show', $user)
            ->with(
                'success',
                __('user_management.invitation_resent'),
            );
    }

    public function sendPasswordReset(
        Request $request,
        User $user,
        PasswordResetService $passwordResetService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('sendPasswordReset', $user);
        abort_if($user->roles()->where('roles.is_active', true)->whereIn('roles.slug', ['super_admin_root', 'customer'])->exists(), 404);

        try {
            $passwordResetService->createToken($user);
        } catch (\Throwable) {
            return redirect()
                ->route('root.backoffice.users.show', $user)
                ->with('error', __('user_management.password_reset_failed'));
        }

        return redirect()
            ->route('root.backoffice.users.show', $user)
            ->with('success', __('user_management.password_reset_sent'));
    }

    public function show(Request $request, User $user, SessionService $sessionService, ApiTokenService $apiTokenService): View
    {
        $this->authorizeRoot($request);
        Gate::authorize('view', $user);
        // Root may consult every account, including customer accounts. Edit and other
        // management actions remain protected by their dedicated policies and routes.
        $user->load([
            'roles' => static fn ($query) => $query->orderBy('name'),
            'cooperative',
            'primaryAddress.country',
        ]);

        $canViewAssignments = Gate::allows('viewAssignments', $user);

        if ($canViewAssignments) {
            $user->load('cooperatives');
        }

        $sessions = $sessionService->activeSessionsFor($user);
        $apiTokens = $apiTokenService->tokensForUser($user);

        $currentSessionId = $request->session()->getId();
        $sessions->each(static function (AuthenticationSession $session) use ($currentSessionId): void {
            $session->setAttribute('is_current', hash_equals((string) $session->session_id, $currentSessionId));
        });

        return view('super-admin-root.users.show', [
            'user' => $user,
            'canViewAssignments' => $canViewAssignments,
            'sessions' => $sessions,
            'apiTokens' => $apiTokens,
            'apiTokenAbilities' => $apiTokenService->availableAbilities($user),
            'activeApiTokenCount' => $apiTokenService->activeTokenCount($user),
            'apiTokenLimit' => $apiTokenService->tokenLimitForUser($user),
            'regions' => MoroccanRegion::values(),
        ]);
    }

    public function activateAndVerify(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
        PasswordResetService $passwordResetService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('activateAndVerify', $user);

        try {
            $activatedUser = $userManagementService->activateAndVerifyUser($request->user(), $user);
        } catch (\DomainException $exception) {
            return redirect()
                ->route('root.backoffice.users.index')
                ->with('error', $exception->getMessage());
        }

        $customerOnly = $activatedUser->roles()
            ->where('roles.is_active', true)
            ->where('roles.slug', 'customer')
            ->exists();

        try {
            $passwordResetService->createToken($activatedUser, customerOnly: $customerOnly);
        } catch (\Throwable) {
            return redirect()
                ->route('root.backoffice.users.show', $activatedUser)
                ->with('error', __('user_management.account_activated_invitation_failed'));
        }

        return redirect()
            ->route('root.backoffice.users.index')
            ->with('success', __('user_management.account_activated_invitation_sent'));
    }

    public function activateAndVerifyWithGenericPassword(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('activateAndVerify', $user);

        try {
            $userManagementService->activateAndVerifyUser(
                $request->user(),
                $user,
                useGenericPassword: true,
            );
        } catch (\\DomainException $exception) {
            return redirect()
                ->route('root.backoffice.users.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('root.backoffice.users.index')
            ->with('success', __('user_management.account_activated_generic_password'));
    }

    public function activate(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('activate', $user);

        $isCustomer = $user->roles()
            ->where('roles.slug', 'customer')
            ->where('roles.is_active', true)
            ->exists();

        if ($isCustomer) {
            try {
                $userManagementService->reactivateCustomer($request->user(), $user);
            } catch (\DomainException $exception) {
                return redirect()
                    ->route('root.backoffice.users.index')
                    ->with('error', $exception->getMessage());
            }

            return redirect()
                ->route('root.backoffice.users.index')
                ->with('success', __('user_management.customer_account_reactivated'));
        }

        try {
            $activeUser = $userManagementService->activateUser($request->user(), $user);
            $invitationService->sendInvitation($activeUser, 'root_manual_verification');
        } catch (UserInvitationDeliveryException) {
            return redirect()
                ->route('root.backoffice.users.show', $user)
                ->with('error', __('user_management.account_activation_verification_failed'));
        } catch (\DomainException $exception) {
            return redirect()
                ->route('root.backoffice.users.show', $user)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('root.backoffice.users.show', $user)
            ->with('success', __('user_management.account_activation_pending_verification'));
    }

    public function deactivate(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('deactivate', $user);

        $redirectToList = $user->roles()->where('roles.slug', 'customer')->exists();

        try {
            $userManagementService->deactivateUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->route($redirectToList
                    ? 'root.backoffice.users.index'
                    : 'root.backoffice.users.show', $redirectToList ? [] : $user)
                ->with('error', __('user_management.account_transition_unavailable'));
        }

        return redirect()
            ->route($redirectToList
                    ? 'root.backoffice.users.index'
                    : 'root.backoffice.users.show', $redirectToList ? [] : $user)
            ->with('success', __('user_management.account_deactivated'));
    }

    public function suspend(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        Gate::authorize('suspend', $user);

        $redirectToList = $user->roles()->where('roles.slug', 'customer')->exists();

        try {
            $userManagementService->suspendUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->route($redirectToList
                    ? 'root.backoffice.users.index'
                    : 'root.backoffice.users.show', $redirectToList ? [] : $user)
                ->with('error', __('user_management.account_transition_unavailable'));
        }

        return redirect()
            ->route($redirectToList
                    ? 'root.backoffice.users.index'
                    : 'root.backoffice.users.show', $redirectToList ? [] : $user)
            ->with('success', __('user_management.account_suspended'));
    }

    public function archive(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        $isCustomer = $user->roles()->where('roles.slug', 'customer')->exists();
        $destination = $isCustomer
            ? route('root.backoffice.users.index')
            : route('root.backoffice.users.show', $user);
        Gate::authorize('archive', $user);

        try {
            $userManagementService->archiveUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->to($destination)
                ->with('error', __('user_management.account_transition_unavailable'));
        }

        return redirect()
            ->to($destination)
            ->with('success', __('user_management.account_archived'));
    }

    public function restore(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        $isCustomer = $user->roles()->where('roles.slug', 'customer')->exists();
        $destination = $isCustomer
            ? route('root.backoffice.users.index')
            : route('root.backoffice.users.show', $user);
        Gate::authorize('restore', $user);

        try {
            $userManagementService->restoreArchivedUser($request->user(), $user);
        } catch (\DomainException $exception) {
            return redirect()
                ->to($destination)
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->to($destination)
            ->with('success', $isCustomer
                ? __('user_management.customer_account_restored_inactive')
                : __('user_management.account_restored_activation_choice'));
    }

    public function destroy(Request $request, User $user, UserManagementService $service): RedirectResponse
    {
        $this->authorizeRoot($request);
        Gate::authorize('delete', $user);

        try {
            $service->deleteUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()->route('root.backoffice.users.index')
                ->with('error', __('user_management.account_transition_unavailable'));
        }

        return redirect()->route('root.backoffice.users.index')
            ->with('success', __('user_management.account_deleted'));
    }

    public function restoreDeleted(
        Request $request,
        string $user,
        UserManagementService $service,
    ): RedirectResponse {
        $this->authorizeRoot($request);
        $deletedUser = User::withTrashed()->findOrFail($user);
        Gate::authorize('restoreDeleted', $deletedUser);

        try {
            $restoredUser = $service->restoreDeletedUser($request->user(), $deletedUser);
        } catch (\DomainException $exception) {
            return redirect()->route('root.backoffice.users.index', ['deleted' => 1])
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('root.backoffice.users.show', $restoredUser)
            ->with('success', __('user_management.account_restored_pending'));
    }

    public function index(Request $request): View
    {
        $this->authorizeRoot($request);
        Gate::authorize('viewAny', User::class);

        $filters = $request->validate([
            'search' => ['sometimes', 'nullable', 'string', 'max:255'],
            'role' => ['sometimes', 'nullable', 'string', 'exists:roles,slug'],
            'status' => ['sometimes', 'nullable', 'string'],
            'deleted' => ['sometimes', 'nullable', 'in:0,1'],
        ]);

        $validStatuses = array_map(
            static fn (UserStatus $status): string => $status->value,
            UserStatus::cases(),
        );

        if (isset($filters['status']) && $filters['status'] !== '') {
            abort_unless(in_array($filters['status'], $validStatuses, true), 422);
        }

        $actor = $request->user();
        $isRoot = $actor->hasRole('super_admin_root');
        $deletedOnly = ($filters['deleted'] ?? '0') === '1';

        abort_if($deletedOnly && ! $isRoot, 403);

        // Root sees every account, regardless of role, role activation, account status or role assignment.
        // This includes customers and root accounts; visibility alone does not grant management rights.
        $users = User::query()
            ->when($deletedOnly, static fn (Builder $query) => $query->onlyTrashed())
            ->when(
                ! $isRoot && $actor->hasRole('super_admin'),
                static fn (Builder $query) => $query->whereIn(
                    'cooperative_id',
                    $actor->cooperatives()->select('cooperatives.id'),
                ),
            )
            ->when(
                ! $isRoot && $actor->hasRole('cooperative_admin'),
                static fn (Builder $query) => $query->where('cooperative_id', $actor->cooperative_id),
            )
            ->with([
                'roles' => static fn ($query) => $query->orderBy('name'),
                'cooperative',
            ])
            ->when(
                filled($filters['search'] ?? null),
                static function (Builder $query) use ($filters): void {
                    $term = trim($filters['search']);

                    $query->where(static function (Builder $query) use ($term): void {
                        $query
                            ->where('first_name', 'like', '%'.$term.'%')
                            ->orWhere('last_name', 'like', '%'.$term.'%')
                            ->orWhere('display_name', 'like', '%'.$term.'%')
                            ->orWhere('email', 'like', '%'.$term.'%')
                            ->orWhere('telephone', 'like', '%'.$term.'%');
                    });
                },
            )
            ->when(
                filled($filters['role'] ?? null),
                static fn (Builder $query) => $query->whereHas(
                    'roles',
                    static fn (Builder $roles) => $roles->where('slug', $filters['role']),
                ),
            )
            ->when(
                filled($filters['status'] ?? null),
                static fn (Builder $query) => $query->where('status', $filters['status']),
            )
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('super-admin-root.users.index', [
            'users' => $users,
            'roles' => Role::query()->orderBy('name')->get(['name', 'slug']),
            'statuses' => UserStatus::cases(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
                'deleted' => $deletedOnly ? '1' : '0',
            ],
        ]);
    }

    private function authorizeRoot(Request $request): void
    {
        abort_unless($request->user()?->hasRole('super_admin_root'), 403);
    }
}
