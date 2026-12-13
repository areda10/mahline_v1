<?php

declare(strict_types=1);

namespace App\Domains\Membership\Http\Controllers;

use App\Domains\Membership\Models\CooperativeMember;
use App\Domains\Membership\Services\MembershipRegistryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MembershipController
{
    public function index(Request $request): View
    {
        $cooperativeId = $this->cooperativeId($request);
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');

        $members = CooperativeMember::query()
            ->where('cooperative_id', $cooperativeId)
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($nested) use ($search): void {
                    $nested->where('member_number', 'like', '%'.$search.'%')
                        ->orWhere('first_name', 'like', '%'.$search.'%')
                        ->orWhere('last_name', 'like', '%'.$search.'%')
                        ->orWhere('telephone', 'like', '%'.$search.'%');
                });
            })
            ->when(in_array($status, ['pending', 'active', 'suspended', 'resigned', 'excluded'], true),
                fn ($query) => $query->where('status', $status))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return view('backoffice.membership.index', compact('members', 'search', 'status'));
    }

    public function create(Request $request): View
    {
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
        $cooperativeId = $this->cooperativeId($request);
        $member = CooperativeMember::query()
            ->with('statusHistory')
            ->where('cooperative_id', $cooperativeId)
            ->whereKey($memberId)
            ->firstOrFail();

        $allowedTransitions = [
            'pending' => ['active', 'resigned', 'excluded'],
            'active' => ['suspended', 'resigned', 'excluded'],
            'suspended' => ['active', 'resigned', 'excluded'],
            'resigned' => [],
            'excluded' => [],
        ];

        return view('backoffice.membership.show', [
            'member' => $member,
            'allowedTransitions' => $allowedTransitions[$member->status] ?? [],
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
}
