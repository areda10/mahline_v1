<?php

declare(strict_types=1);

namespace App\Domains\Media\Policies;

use App\Core\Foundation\Policies\BasePolicy;
use App\Domains\Cooperatives\Models\Cooperative;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Media\Enums\MediaCategory;
use App\Domains\Media\Enums\MediaIncidentStatus;
use App\Domains\Media\Models\Media;
use App\Domains\Media\Models\MediaIncident;
use App\Domains\Products\Models\Product;
use App\Shared\Contracts\AccountingEvidenceOwner;
use App\Shared\Contracts\PrivateMediaAttachmentOwner;
use Illuminate\Database\Eloquent\Model;

final class MediaPolicy extends BasePolicy
{
    public function view(User $user, Media $media): bool
    {
        if (! $user->isAuthorized()) {
            return false;
        }

        $owner = $media->mediable;

        if (
            ! $owner instanceof Model
            || ! $this->categoryMatchesOwner($media->category, $owner)
        ) {
            return false;
        }

        if (method_exists($owner, 'trashed') && $owner->trashed()) {
            if (! $user->hasRole('super_admin_root') || $media->category !== MediaCategory::DOCUMENT->value) {
                return false;
            }

            $retentionDays = filter_var(config('media.retention_days', 90), FILTER_VALIDATE_INT);
            if (
                $retentionDays !== false
                && $retentionDays > 0
                && $owner->deleted_at !== null
                && $owner->deleted_at->lte(now()->subDays($retentionDays))
            ) {
                return false;
            }
        }

        if ($owner instanceof MediaIncident) {
            return $user->hasRole('super_admin_root');
        }

        if ($owner instanceof AccountingEvidenceOwner) {
            return $this->canAccessAccountingDocuments($user, $owner, 'accounting.documents.view');
        }

        if ($owner instanceof PrivateMediaAttachmentOwner) {
            return $user->hasRole('super_admin_root');
        }

        if ($owner instanceof User) {
            return $this->canViewUserMedia($user, $owner);
        }

        return $this->canViewOwner($user, $owner);
    }

    public function upload(User $user, Media $media, Model $owner, string $category): bool
    {
        if (! $user->isAuthorized()) {
            return false;
        }

        $mediaCategory = MediaCategory::tryFrom($category);

        if ($mediaCategory === null || ! $mediaCategory->allowsOwner($owner::class)) {
            return false;
        }

        if ($owner instanceof MediaIncident) {
            return $user->hasRole('super_admin_root')
                && $mediaCategory === MediaCategory::INCIDENT_ATTACHMENT
                && $owner->status !== MediaIncidentStatus::CLOSED;
        }

        if ($owner instanceof AccountingEvidenceOwner) {
            return $mediaCategory === MediaCategory::ACCOUNTING_EVIDENCE
                && $owner->accountingEvidenceUploadOpen()
                && $this->canAccessAccountingDocuments($user, $owner, 'accounting.documents.manage');
        }

        if ($owner instanceof PrivateMediaAttachmentOwner) {
            return $mediaCategory === MediaCategory::INCIDENT_ATTACHMENT
                && $owner->privateMediaUploadOpen()
                && (string) $user->getKey() === $owner->privateMediaReporterId()
                && (string) $user->cooperative_id === $owner->privateMediaCooperativeId();
        }

        if ($owner instanceof User) {
            return $user->is($owner)
                && in_array($mediaCategory, [
                    MediaCategory::PROFILE_IMAGE,
                    MediaCategory::DOCUMENT,
                ], true);
        }

        return $this->canManageOwner($user, $owner);
    }

    public function update(User $user, Media $media): bool
    {
        if (! $user->isAuthorized()) {
            return false;
        }

        $owner = $media->mediable;

        if (
            ! $owner instanceof Model
            || ! $this->categoryMatchesOwner($media->category, $owner)
            || (method_exists($owner, 'trashed') && $owner->trashed())
        ) {
            return false;
        }

        if ($owner instanceof MediaIncident) {
            return $user->hasRole('super_admin_root');
        }

        if ($owner instanceof AccountingEvidenceOwner || $owner instanceof PrivateMediaAttachmentOwner) {
            return false;
        }

        if ($owner instanceof User) {
            return $user->is($owner)
                && in_array($media->category, [
                    MediaCategory::PROFILE_IMAGE->value,
                    MediaCategory::DOCUMENT->value,
                ], true);
        }

        return $owner instanceof Model && $this->canManageOwner($user, $owner);
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->update($user, $media);
    }

    public function restore(User $user, Media $media): bool
    {
        $owner = $media->mediable;

        return $user->isAuthorized()
            && $user->hasRole('super_admin_root')
            && ! ($owner instanceof AccountingEvidenceOwner)
            && $media->trashed()
            && $owner instanceof Model
            && $this->categoryMatchesOwner($media->category, $owner)
            && (! method_exists($owner, 'trashed') || ! $owner->trashed());
    }

    private function categoryMatchesOwner(string $category, Model $owner): bool
    {
        $mediaCategory = MediaCategory::tryFrom($category);

        return $mediaCategory !== null && $mediaCategory->allowsOwner($owner::class);
    }

    private function canAccessAccountingDocuments(
        User $actor,
        AccountingEvidenceOwner $document,
        string $permission,
    ): bool {
        if (! $actor->hasPermission($permission)) {
            return false;
        }

        $cooperativeId = $document->accountingEvidenceCooperativeId();

        if ($cooperativeId === '') {
            return false;
        }

        if ($actor->hasRole('super_admin_root')) {
            return true;
        }

        if ($actor->hasRole('super_admin')) {
            return $actor->cooperatives()->whereKey($cooperativeId)->exists();
        }

        return $actor->hasRole('cooperative_admin')
            && $actor->cooperative_id !== null
            && (string) $actor->cooperative_id === $cooperativeId;
    }

    private function canViewUserMedia(User $actor, User $owner): bool
    {
        if ($actor->is($owner)) {
            return true;
        }

        if ($actor->hasRole('super_admin_root')) {
            return $actor->hasPermission('users.view');
        }

        return $actor->hasRole('super_admin')
            && $actor->hasPermission('users.view')
            && $owner->cooperative_id !== null
            && $actor->cooperatives()->whereKey($owner->cooperative_id)->exists();
    }

    private function canViewOwner(User $actor, Model $owner): bool
    {
        if (! $this->canAccessCooperative($actor, $owner)) {
            return false;
        }

        if ($owner instanceof Product) {
            return $actor->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
                'user',
            ]) && ($actor->hasRole('super_admin_root')
                || $actor->hasPermission('products.view'));
        }

        if ($owner instanceof Cooperative) {
            return $actor->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
                'user',
            ]) && ($actor->hasRole('super_admin_root')
                || $actor->hasPermission('cooperatives.view'));
        }

        return false;
    }

    private function canManageOwner(User $actor, Model $owner): bool
    {
        if (! $this->canAccessCooperative($actor, $owner)) {
            return false;
        }

        if ($owner instanceof Product) {
            return $actor->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
            ]) && ($actor->hasRole('super_admin_root')
                || $actor->hasPermission('products.update'));
        }

        if ($owner instanceof Cooperative) {
            return $actor->hasAnyRole([
                'super_admin_root',
                'super_admin',
                'cooperative_admin',
            ]) && ($actor->hasRole('super_admin_root')
                || $actor->hasPermission('cooperatives.update'));
        }

        return false;
    }

    private function canAccessCooperative(User $actor, Model $owner): bool
    {
        $cooperativeId = match (true) {
            $owner instanceof Product => (string) $owner->cooperative_id,
            $owner instanceof Cooperative => (string) $owner->getKey(),
            default => null,
        };

        if ($cooperativeId === null || $cooperativeId === '') {
            return false;
        }

        if ($actor->hasRole('super_admin_root')) {
            return true;
        }

        if ($actor->hasRole('super_admin')) {
            return $actor->cooperatives()->whereKey($cooperativeId)->exists();
        }

        return $actor->hasAnyRole(['cooperative_admin', 'user'])
            && $actor->cooperative_id !== null
            && (string) $actor->cooperative_id === $cooperativeId;
    }
}
