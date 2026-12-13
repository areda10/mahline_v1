<?php

declare(strict_types=1);

namespace App\Domains\Products\Repositories;

use App\Domains\Products\Models\Product;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ProductRepository
{
    public function paginateForCooperative(
        string $cooperativeId,
        int $perPage = 20,
        ?string $status = null,
    ): LengthAwarePaginator {
        return Product::query()
            ->forCooperative($cooperativeId)
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->with(['categories', 'catalogs', 'unit', 'primaryImage', 'variants.unit'])
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function findForCooperativeOrFail(
        string $productId,
        string $cooperativeId,
    ): Product {
        return Product::query()
            ->forCooperative($cooperativeId)
            ->with(['categories', 'catalogs', 'unit', 'primaryImage', 'variants.unit'])
            ->findOrFail($productId);
    }

    public function findTrashedForCooperativeOrFail(
        string $productId,
        string $cooperativeId,
    ): Product {
        return Product::withTrashed()
            ->forCooperative($cooperativeId)
            ->with(['categories', 'catalogs', 'unit', 'primaryImage', 'variants.unit'])
            ->onlyTrashed()
            ->findOrFail($productId);
    }

    public function create(array $attributes): Product
    {
        return Product::query()->create($attributes);
    }

    public function update(
        Product $product,
        array $attributes,
    ): Product {
        $product->update($attributes);

        return $product->refresh();
    }

    public function delete(Product $product): bool
    {
        return (bool) $product->delete();
    }
}
