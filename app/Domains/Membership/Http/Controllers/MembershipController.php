<?php

declare(strict_types=1);

namespace App\Domains\Membership\Http\Controllers;

use App\Domains\Membership\Models\CooperativeMember;
use App\Domains\Membership\Services\MembershipRegistryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MembershipController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'status' => ['nullable', 'string', 'in:pending,active,suspended,resigned,excluded'],
        ]);

        $query = $this->scopedMembersQuery($request);
        $search = trim((string) ($filters['search'] ?? ''));
        $status = (string) ($filters['status'] ?? '');

        $members = $query
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('member_number', 'like', '%'.$search.'%')
                        ->orWhere('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('telephone', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('address', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($status, ['pending', 'active', 'suspended', 'resigned', 'excluded'], true),
                fn ($query) => $query->where('status', $status))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return view('backoffice.membership.index', [
            'members' => $members,
            'search' => $search,
            'status' => $status,
            'canManage' => $request->user()->hasRole('cooperative_admin')
                && $request->user()->hasPermission('membership.manage')
                && $request->user()->cooperativeId() !== null,
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()?->hasPermission('membership.manage'), 403);
        $this->cooperativeId($request);

        return view('backoffice.membership.create');
    }

    public function store(Request $request, MembershipRegistryService $service): RedirectResponse
    {
        $member = $service->register($request->user(), $request->only([
            'member_number',
            'first_name',
            'last_name',
            'telephone',
            'email',
            'address',
            'requested_on',
        ]));

        return redirect()->route('backoffice.membership.show', $member->getKey())
            ->with('success', __('membership.created'));
    }

    public function show(Request $request, string $memberId): View
    {
        $member = $this->scopedMembersQuery($request)
            ->with('statusHistory')
            ->whereKey($memberId)
            ->firstOrFail();

        $canManage = $request->user()->hasRole('cooperative_admin')
            && $request->user()->hasPermission('membership.manage')
            && $request->user()->hasPermission('membership.decide')
            && $request->user()->cooperativeId() !== null;

        $allowedTransitions = [
            'pending' => ['active', 'resigned', 'excluded'],
            'active' => ['suspended', 'resigned', 'excluded'],
            'suspended' => ['active', 'resigned', 'excluded'],
            'resigned' => [],
            'excluded' => [],
        ];

        return view('backoffice.membership.show', [
            'member' => $member,
            'allowedTransitions' => $canManage ? ($allowedTransitions[$member->status] ?? []) : [],
        ]);
    }

    public function changeStatus(Request $request, string $memberId, MembershipRegistryService $service): RedirectResponse
    {
        $request->validate([
            'status' => ['required', 'string', 'in:pending,active,suspended,resigned,excluded'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        $service->changeStatus(
            $request->user(),
            $memberId,
            (string) $request->input('status'),
            $request->input('reason'),
        );

        return redirect()->route('backoffice.membership.show', $memberId)
            ->with('success', __('membership.status_updated'));
    }

    private function cooperativeId(Request $request): string
    {
        $cooperativeId = $request->user()?->cooperativeId();

        abort_if($cooperativeId === null, 403);

        return $cooperativeId;
    }

    private function scopedMembersQuery(Request $request): Builder
    {
        $actor = $request->user();

        abort_unless($actor !== null && $actor->hasPermission('membership.view'), 403);

        if ($actor->hasRole('cooperative_admin')) {
            return CooperativeMember::query()
                ->where('cooperative_id', $this->cooperativeId($request));
        }

        if ($actor->hasRole('super_admin')) {
            $assignedCooperativeIds = $actor->cooperatives()
                ->pluck('cooperatives.id')
                ->map(static fn ($id): string => (string) $id)
                ->all();

            return CooperativeMember::query()->whereIn('cooperative_id', $assignedCooperativeIds);
        }

        abort_unless($actor->hasRole('super_admin_root'), 403);

        return CooperativeMember::query();
    }
}
