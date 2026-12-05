<?php

declare(strict_types=1);

namespace App\Domains\Cooperatives\Models;

use App\Core\Foundation\Models\BaseModel;
use App\Domains\Cooperatives\Enums\CooperativeStatus;
use App\Domains\Identity\Authorization\Models\SuperAdminCooperative;
use App\Domains\Identity\Users\Models\User;
use App\Domains\Localization\Models\Address;
use App\Domains\Media\Models\Media;
use App\Domains\Products\Models\Product;
use App\Shared\Contracts\IdentityActor;
use App\Support\Concerns\HasLocalizedContent;
use Database\Factories\CooperativeFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class Cooperative extends BaseModel
{
    use HasFactory;
    use HasLocalizedContent;
    use SoftDeletes;

    protected $table = 'cooperatives';

    protected $fillable = ['name', 'rib', 'tax_id', 'phone', 'email', 'rc', 'ice', 'status', 'translations'];

    protected function casts(): array
    {
        return [
            'status' => CooperativeStatus::class,
            'deleted_at' => 'datetime',
            'translations' => 'array',
            'marketplace_published_at' => 'datetime',
        ];
    }

    protected static function newFactory(): Factory
    {
        return CooperativeFactory::new();
    }

    public function scopeVisibleTo(Builder $query, IdentityActor $user, array $assignedCooperativeIds = []): Builder
    {
        if (! $user->isAuthorized()) {
            return $query->whereRaw('1 = 0');
        }
        if ($user->hasRole('super_admin_root')) {
            return $query;
        }
        if ($user->hasRole('super_admin')) {
            return $query->whereIn($this->getQualifiedKeyName(), $assignedCooperativeIds);
        }
        if ($user->hasAnyRole(['cooperative_admin', 'user']) && $user->cooperativeId() !== null) {
            return $query->where($this->getQualifiedKeyName(), $user->cooperativeId());
        }

        return $query->whereRaw('1 = 0');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marketplace_published_by');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'cooperative_id');
    }

    public function activeProducts(): HasMany
    {
        return $this->products()->where('is_active', true);
    }

    public function settings(): HasOne
    {
        return $this->hasOne(CooperativeSettings::class, 'cooperative_id');
    }

    public function address(): HasOne
    {
        return $this->hasOne(Address::class, 'cooperative_id')->where('is_primary', true);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'cooperative_id');
    }

    public function cooperativeAdmins(): HasMany
    {
        return $this->users()->whereHas('roles', static fn ($query) => $query->where('slug', 'cooperative_admin'));
    }

    public function members(): HasMany
    {
        return $this->users()->whereHas('roles', static fn ($query) => $query->where('slug', 'user'));
    }

    public function superAdmins(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'super_admin_cooperative', 'cooperative_id', 'super_admin_id')
            ->using(SuperAdminCooperative::class)->withTimestamps();
    }

    public function media(): MorphMany
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function logo(): MorphOne
    {
        return $this->morphOne(Media::class, 'mediable')
            ->where('category', 'cooperative_logo')->where('is_primary', true);
    }

    public function photos(): MorphMany
    {
        return $this->media()->where('category', 'cooperative_photo')->orderBy('sort_order')->orderBy('created_at');
    }

    public function documents(): MorphMany
    {
        return $this->media()->where('category', 'document')->orderBy('sort_order')->orderBy('created_at');
    }
}
