<?php

declare(strict_types=1);

namespace App\Domains\Identity\SuperAdminRoot\Http\Controllers;

use DomainException;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Cooperatives\Services\CooperativeMarketplacePublicationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use DomainException;
use Illuminate\View\View;

final class CooperativeMarketplacePublicationController
{
    public function __construct(
        private readonly CooperativeMarketplacePublicationService $publication,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->hasRole('super_admin_root'), 403);

        $filter = $request->validate([
            'visibility' => ['nullable', 'in:all,published,unpublished'],
            'status' => ['nullable', 'in:pending,active,inactive,suspended,archived'],
        ]);

        $cooperatives = Cooperative::query()
            ->with(['address', 'publisher'])
            ->when(($filter['visibility'] ?? 'all') === 'published', static fn ($query) => $query->whereNotNull('marketplace_published_at'))
            ->when(($filter['visibility'] ?? 'all') === 'unpublished', static fn ($query) => $query->whereNull('marketplace_published_at'))
            ->when(isset($filter['status']), static fn ($query) => $query->where('status', $filter['status']))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [CooperativeStatus::ACTIVE->value])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('super-admin-root.cooperative-publications.index', compact('cooperatives', 'filter'));
    }

    public function publish(Request $request, string $cooperative): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('super_admin_root'), 403);
        $model = Cooperative::query()->findOrFail($cooperative);
        try {
            $this->publication->publish((string) $request->user()->getKey(), $model);
        } catch (DomainException $exception) {
            return redirect()->route('root.backoffice.cooperative-publications.index')
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('root.backoffice.cooperative-publications.index')
            ->with('success', 'La coopérative est maintenant autorisée à apparaître sur la marketplace.');
    }

    public function unpublish(Request $request, string $cooperative): RedirectResponse
    {
        abort_unless($request->user()?->hasRole('super_admin_root'), 403);
        $model = Cooperative::query()->findOrFail($cooperative);
        $this->publication->unpublish((string) $request->user()->getKey(), $model);

        return redirect()->route('root.backoffice.cooperative-publications.index')
            ->with('success', 'La coopérative a été retirée de la marketplace.');
    }
}
