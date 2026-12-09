<?php

declare(strict_types=1);

namespace App\Domains\Dashboard\Http\Controllers;

use App\Domains\Catalog\Models\Catalog;
use App\Domains\Categories\Models\Category;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Products\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class BackOfficeDashboardController
{
    public function selectCooperative(Request $request)
    {
        $user = $request->user();

        abort_unless($user !== null && $user->hasRole('super_admin'), 403);

        $validated = $request->validate([
            'cooperative_id' => ['required', 'string', 'ulid'],
        ]);

        // Resolve through the assignment relation so forged or revoked assignments
        // can never become the active workspace context.
        $cooperative = $user->cooperatives()
            ->whereKey($validated['cooperative_id'])
            ->firstOrFail();

        $request->session()->put('backoffice.selected_cooperative_id', (string) $cooperative->getKey());

        return redirect()->route('backoffice.dashboard')
            ->with('success', __('dashboard.cooperative_context_selected'));
    }

    public function __invoke(Request $request): View
    {
        $user = $request->user();

        abort_unless(
            $user !== null && $user->hasAnyRole(['super_admin', 'cooperative_admin']),
            403,
        );

        // Resolve the saved account locale after the authenticated user is available.
        // This keeps every role dashboard section and its shared navigation in sync.
        if (is_string($user->locale) && in_array($user->locale, ['fr', 'ar', 'en'], true)) {
            app()->setLocale($user->locale);
        }

        // The visibility scope intentionally receives the assigned IDs explicitly.
        // Without them, a super_admin gets an empty set even when pivot assignments exist.
        $assignedCooperativeIds = $user->hasRole('super_admin')
            ? $user->cooperatives()->pluck('cooperatives.id')->all()
            : [];

        $cooperatives = Cooperative::query()
            ->visibleTo($user, $assignedCooperativeIds)
            // Keep translations selected: dashboard views render localized_name.
            ->get(['id', 'name', 'translations', 'status', 'marketplace_published_at']);

        $cooperativeIds = $cooperatives->modelKeys();
        $selectedCooperative = null;

        if ($user->hasRole('super_admin')) {
            $selectedId = $request->session()->get('backoffice.selected_cooperative_id');
            $selectedCooperative = $selectedId !== null
                ? $cooperatives->firstWhere('id', $selectedId)
                : null;

            // Clear stale context if the assignment is removed or access is revoked.
            if ($selectedId !== null && $selectedCooperative === null) {
                $request->session()->forget('backoffice.selected_cooperative_id');
            }
        }

        $cooperativeQuery = Cooperative::query()->whereIn('id', $cooperativeIds);
        $userQuery = User::query()
            ->whereIn('cooperative_id', $cooperativeIds)
            ->when(
                $user->hasRole('cooperative_admin'),
                static fn (Builder $query) => $query->whereHas(
                    'roles',
                    static fn (Builder $roles) => $roles->where('slug', 'user'),
                ),
            );
        $catalogQuery = Catalog::query()->whereIn('cooperative_id', $cooperativeIds);
        $productQuery = Product::query()->whereIn('cooperative_id', $cooperativeIds);
        $categoryQuery = Category::query()->where(function ($query) use ($cooperativeIds): void {
            $query->whereNull('cooperative_id')
                ->orWhereIn('cooperative_id', $cooperativeIds);
        });

        $cooperativeStatuses = $this->countByStatus(
            (clone $cooperativeQuery),
            CooperativeStatus::cases(),
        );

        $isSuperAdmin = $user->hasRole('super_admin');

        return view(
            $isSuperAdmin ? 'super-admin.dashboard' : 'cooperative-admin.dashboard',
            [
                'user' => $user,
                'cooperatives' => $cooperatives,
                'selectedCooperative' => $selectedCooperative,
                'cooperativeTotal' => $cooperativeQuery->count(),
                'cooperativeStatuses' => $cooperativeStatuses,
                'userTotal' => $userQuery->count(),
                'unverifiedUsers' => (clone $userQuery)->whereNull('email_verified_at')->count(),
                'catalogTotal' => $catalogQuery->count(),
                'activeCatalogTotal' => (clone $catalogQuery)->where('is_active', true)->count(),
                'productTotal' => $productQuery->count(),
                'activeProductTotal' => (clone $productQuery)->where('is_active', true)->count(),
                'categoryTotal' => $categoryQuery->count(),
                'activeCategoryTotal' => (clone $categoryQuery)->where('is_active', true)->count(),
            ],
        );
    }

    /**
     * @param  Builder  $query
     * @param  array<int, \BackedEnum>  $statuses
     * @return Collection<string, int>
     */
    private function countByStatus($query, array $statuses): Collection
    {
        return collect($statuses)->mapWithKeys(
            fn (\BackedEnum $status): array => [
                (string) $status->value => (clone $query)
                    ->where('status', $status->value)
                    ->count(),
            ],
        );
    }
}
