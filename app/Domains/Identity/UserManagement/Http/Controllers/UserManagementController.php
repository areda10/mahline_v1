<?php

declare(strict_types=1);

namespace App\Domains\Identity\UserManagement\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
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
        Gate::authorize('create', User::class);

        $actor = $request->user();

        $allowedRoles = $actor->hasRole('super_admin_root')
            ? ['super_admin', 'cooperative_admin', 'user']
            : ($actor->hasRole('super_admin') ? ['cooperative_admin', 'user'] : []);

        $roles = Role::query()
            ->where('is_active', true)
            ->whereIn('slug', $allowedRoles)
            ->orderBy('name')
            ->get(['name', 'slug']);

        $assignedCooperativeIds = $actor->hasRole('super_admin')
            ? $actor->cooperatives()->pluck('cooperatives.id')->map(static fn ($id): string => (string) $id)->all()
            : [];

        $cooperatives = Cooperative::query()
            ->visibleTo($actor, $assignedCooperativeIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('backoffice.users.create', [
            'roles' => $roles,
            'cooperatives' => $cooperatives,
        ]);
    }

    public function store(
        CreateUserRequest $request,
        UserManagementService $userManagementService,
        UserInvitationService $invitationService,
    ): RedirectResponse {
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

            $invitationService->sendInvitation($user);
        } catch (UserInvitationDeliveryException) {
            return back()->with(
                'error',
                'Le compte a été créé, mais l’invitation n’a pas pu être envoyée. Le compte reste en attente ; vous pourrez renvoyer l’invitation.',
            );
        } catch (\DomainException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('backoffice.users.index')
            ->with(
                'success',
                'Le compte a été créé. Une invitation a été envoyée à son adresse e-mail.',
            );
    }

    public function resendInvitation(
        User $user,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        Gate::authorize('resendInvitation', $user);

        try {
            $purpose = $user->status === UserStatus::Active
                ? 'root_manual_verification'
                : 'account_activation';

            $invitationService->sendInvitation($user, $purpose);
        } catch (UserInvitationDeliveryException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with(
                    'error',
                    'L’invitation n’a pas pu être envoyée. Le compte reste non vérifié ; vous pourrez réessayer.',
                );
        } catch (\DomainException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with(
                    'error',
                    'L’invitation n’a pas pu être renvoyée : le compte est déjà vérifié, indisponible ou son statut ne permet plus l’invitation.',
                );
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with(
                'success',
                'Une nouvelle invitation a été envoyée à l’adresse e-mail de cet utilisateur.',
            );
    }

    public function sendPasswordReset(
        User $user,
        PasswordResetService $passwordResetService,
    ): RedirectResponse {
        Gate::authorize('sendPasswordReset', $user);

        try {
            $passwordResetService->createToken($user);
        } catch (\Throwable) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le lien de réinitialisation n’a pas pu être envoyé. Vous pourrez réessayer.');
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with('success', 'Un lien sécurisé de réinitialisation du mot de passe a été envoyé par e-mail.');
    }

    public function edit(Request $request, User $user): View
    {
        Gate::authorize('update', $user);

        $user->load(['roles', 'cooperative', 'primaryAddress.country']);

        return view('backoffice.users.edit', [
            'user' => $user,
        ]);
    }

    public function update(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        Gate::authorize('update', $user);

        $actor = $request->user();
        $roleSlug = $user->roles()
            ->where('roles.is_active', true)
            ->whereIn('roles.slug', ['cooperative_admin', 'user'])
            ->value('roles.slug');

        if ($roleSlug === null) {
            abort(403);
        }

        $rules = [
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->getKey())],
            'telephone' => ['required', 'string', 'max:255'],
        ];

        // cooperative_admin may update contact details only. Assigned
        // super_admins may also correct the user's first and last names.
        if (! $actor->hasRole('cooperative_admin')) {
            $rules['first_name'] = ['required', 'string', 'max:255'];
            $rules['last_name'] = ['required', 'string', 'max:255'];
        }

        $data = $request->validate($rules);
        $emailChanged = $user->email !== $data['email'];

        try {
            $updatedUser = $userManagementService->updateUserAccount(
                $request->user(),
                $user,
                $data,
                $roleSlug,
            );

            if ($emailChanged) {
                $invitationService->sendInvitation($updatedUser, 'account_activation');
            }
        } catch (UserInvitationDeliveryException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'La fiche a été mise à jour, mais le nouvel e-mail de vérification n’a pas pu être envoyé. Vous pourrez réessayer.');
        } catch (\DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('backoffice.users.show', $updatedUser)
            ->with('success', $emailChanged
                ? 'La fiche a été mise à jour. La nouvelle adresse doit être vérifiée ; une invitation a été envoyée. Les anciens accès ont été révoqués.'
                : 'La fiche utilisateur a été mise à jour.');
    }

    public function show(Request $request, User $user): View
    {
        Gate::authorize('view', $user);

        $user->load([
            'roles' => static fn ($query) => $query->orderBy('name'),
            'cooperative',
            'primaryAddress.country',
        ]);

        $canViewAssignments = Gate::allows('viewAssignments', $user);

        if ($canViewAssignments) {
            $user->load('cooperatives');
        }

        return view('backoffice.users.show', [
            'user' => $user,
            'canViewAssignments' => $canViewAssignments,
            'regions' => MoroccanRegion::values(),
        ]);
    }

    public function activate(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
        UserInvitationService $invitationService,
    ): RedirectResponse {
        Gate::authorize('activate', $user);

        try {
            $activeUser = $userManagementService->activateUser($request->user(), $user);
            $invitationService->sendInvitation($activeUser, 'root_manual_verification');
        } catch (UserInvitationDeliveryException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le compte est actif, mais l’e-mail de vérification n’a pas pu être envoyé. Vous pourrez réessayer.');
        } catch (\DomainException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le statut du compte a changé ou cette transition n’est plus autorisée.');
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with('success', 'Le compte est actif, mais la connexion reste bloquée jusqu’à la vérification de l’adresse e-mail. Une invitation a été envoyée.');
    }

    public function deactivate(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        Gate::authorize('deactivate', $user);

        try {
            $userManagementService->deactivateUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le statut du compte a changé ou cette transition n’est plus autorisée.');
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with('success', 'Le compte utilisateur a été désactivé. Ses sessions et jetons API ont été révoqués.');
    }

    public function suspend(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        Gate::authorize('suspend', $user);

        try {
            $userManagementService->suspendUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le statut du compte a changé ou cette transition n’est plus autorisée.');
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with('success', 'Le compte utilisateur a été suspendu. Ses sessions et jetons API ont été révoqués.');
    }

    public function archive(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        Gate::authorize('archive', $user);

        try {
            $userManagementService->archiveUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le compte ne peut plus être archivé : son état a changé ou cette action n’est plus autorisée.');
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with('success', 'Le compte a été archivé. Ses sessions et jetons API ont été révoqués.');
    }

    public function restore(
        Request $request,
        User $user,
        UserManagementService $userManagementService,
    ): RedirectResponse {
        Gate::authorize('restore', $user);

        try {
            $userManagementService->restoreArchivedUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()
                ->route('backoffice.users.show', $user)
                ->with('error', 'Le compte ne peut plus être restauré : son état a changé ou cette action n’est plus autorisée.');
        }

        return redirect()
            ->route('backoffice.users.show', $user)
            ->with('success', 'Le compte a été restauré en attente. Choisissez ensuite une méthode d’activation. Les anciens accès restent révoqués.');
    }

    public function destroy(Request $request, User $user, UserManagementService $service): RedirectResponse
    {
        Gate::authorize('delete', $user);

        try {
            $service->deleteUser($request->user(), $user);
        } catch (\DomainException) {
            return redirect()->route('backoffice.users.index')
                ->with('error', 'Le compte ne peut pas être supprimé : son état a changé ou cette action n’est plus autorisée.');
        }

        return redirect()->route('backoffice.users.index')
            ->with('success', 'Le compte a été supprimé logiquement. Ses sessions et jetons API ont été révoqués.');
    }

    public function restoreDeleted(Request $request, string $user, UserManagementService $service): RedirectResponse
    {
        $deletedUser = User::withTrashed()->findOrFail($user);
        Gate::authorize('restoreDeleted', $deletedUser);

        try {
            $service->restoreDeletedUser($request->user(), $deletedUser);
        } catch (\DomainException) {
            return redirect()->route('backoffice.users.index', ['deleted' => 1])
                ->with('error', 'Le compte ne peut pas être restauré : son état a changé ou cette action n’est plus autorisée.');
        }

        return redirect()->route('backoffice.users.index')
            ->with('success', 'Le compte a été restauré en attente. Choisissez ensuite une méthode d’activation. Les anciens accès restent révoqués.');
    }

    public function index(Request $request): View
    {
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

        $users = User::query()
            ->whereDoesntHave('roles', static fn (Builder $roles) => $roles->where('slug', 'super_admin_root'))
            ->when(
                $actor->hasRole('cooperative_admin'),
                static fn (Builder $query) => $query->whereHas(
                    'roles',
                    static fn (Builder $roles) => $roles->where('slug', 'user'),
                ),
            )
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

        $visibleRoleSlugs = $actor->hasRole('cooperative_admin')
            ? ['user']
            : Role::query()
                ->where('is_active', true)
                ->where('slug', '!=', 'super_admin_root')
                ->pluck('slug')
                ->all();

        return view('backoffice.users.index', [
            'users' => $users,
            'roles' => Role::query()
                ->where('is_active', true)
                ->whereIn('slug', $visibleRoleSlugs)
                ->orderBy('name')
                ->get(['name', 'slug']),
            'statuses' => UserStatus::cases(),
            'filters' => [
                'search' => $filters['search'] ?? '',
                'role' => $filters['role'] ?? '',
                'status' => $filters['status'] ?? '',
                'deleted' => $deletedOnly ? '1' : '0',
            ],
        ]);
    }
}
