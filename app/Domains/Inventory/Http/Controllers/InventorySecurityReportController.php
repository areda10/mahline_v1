<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Http\Controllers;

use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Inventory\Contracts\InventorySecurityReportManager;
use App\Domains\Inventory\Enums\InventorySecurityReportUrgency;
use App\Shared\Contracts\SuperAdminCooperativeAssignmentReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class InventorySecurityReportController
{
    public function index(
        Request $request,
        InventorySecurityReportManager $reports,
        SuperAdminCooperativeAssignmentReader $assignments,
    ): View {
        $user = $request->user();
        $cooperatives = collect();

        if ($user->hasPermission('inventory.security_reports.create')) {
            if ($user->hasRole('super_admin_root')) {
                $cooperatives = Cooperative::query()->orderBy('name')->get(['id', 'name']);
            } elseif ($user->hasRole('super_admin')) {
                $ids = $assignments->cooperativeIdsFor((string) $user->getKey());
                $cooperatives = Cooperative::query()->whereIn('id', $ids)->orderBy('name')->get(['id', 'name']);
            } elseif ($user->cooperative_id) {
                $cooperatives = Cooperative::query()->whereKey($user->cooperative_id)->get(['id', 'name']);
            }
        }

        return view('inventory.security-reports.index', [
            'reports' => $reports->visibleReports((string) $user->getKey()),
            'cooperatives' => $cooperatives,
        ]);
    }

    public function create(
        Request $request,
        string $cooperativeId,
        SuperAdminCooperativeAssignmentReader $assignments,
    ): View {
        $user = $request->user();
        abort_unless($user->hasPermission('inventory.security_reports.create'), 403);

        $cooperative = Cooperative::query()->findOrFail($cooperativeId);
        $allowed = $user->hasRole('super_admin_root')
            || (($user->hasRole('cooperative_admin') || $user->hasRole('user'))
                && (string) $user->cooperative_id === $cooperativeId)
            || ($user->hasRole('super_admin')
                && $assignments->isAssigned((string) $user->getKey(), $cooperativeId));

        abort_unless($allowed, 403);

        return view('inventory.security-reports.create', compact('cooperative'));
    }

    public function store(
        Request $request,
        string $cooperativeId,
        InventorySecurityReportManager $reports,
    ): RedirectResponse {
        $validated = $request->validate([
            'cooperative_order_id' => ['nullable', 'string', 'regex:/^[0-9A-HJKMNP-TV-Z]{26}$/i'],
            'category' => ['required', 'string', 'max:60'],
            'description' => ['required', 'string', 'max:10000'],
            'urgency' => ['required', Rule::in(['normal', 'urgent'])],
            'attachments' => ['sometimes', 'array'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $id = $reports->reportRisk(
            $cooperativeId,
            $validated['cooperative_order_id'] ?? null,
            $validated['category'],
            $validated['description'],
            InventorySecurityReportUrgency::from($validated['urgency']),
            (string) $request->user()->getKey(),
            $request->file('attachments', []),
        );

        return redirect()
            ->route('inventory.security-reports.show', ['reportId' => $id])
            ->with('success', 'Le signalement a été enregistré.');
    }

    public function show(
        Request $request,
        string $reportId,
        InventorySecurityReportManager $reports,
    ): View {
        $report = $reports->visibleReport($reportId, (string) $request->user()->getKey());

        return view('inventory.security-reports.show', compact('report'));
    }

    public function close(
        Request $request,
        string $reportId,
        InventorySecurityReportManager $reports,
    ): RedirectResponse {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $reports->close($reportId, $validated['reason'], (string) $request->user()->getKey());

        return redirect()
            ->route('inventory.security-reports.show', ['reportId' => $reportId])
            ->with('success', 'Le signalement a été clôturé.');
    }

    public function reopen(
        Request $request,
        string $reportId,
        InventorySecurityReportManager $reports,
    ): RedirectResponse {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $reports->reopen($reportId, $validated['reason'], (string) $request->user()->getKey());

        return redirect()
            ->route('inventory.security-reports.show', ['reportId' => $reportId])
            ->with('success', 'Le signalement a été rouvert.');
    }
}
