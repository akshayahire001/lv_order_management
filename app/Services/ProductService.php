<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ProductService
{
    public const DEFAULT_PER_PAGE = 15;

    /**
     * @param  array{search?: ?string, status?: string, per_page?: int}  $filters
     */
    public function paginate(User $user, array $filters): LengthAwarePaginator
    {
        $query = Product::query()->search($filters['search'] ?? null);

        if ($user->isAdmin()) {
            $query->when(
                $filters['status'] ?? null,
                fn ($q, $status) => $q->where('status', $status)
            );
        } else {
            $query->active();
        }

        return $query
            ->orderByDesc('id')
            ->paginate($filters['per_page'] ?? self::DEFAULT_PER_PAGE)
            ->withQueryString();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return Product::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        return $product->refresh();
    }

    public function delete(Product $product): void
    {
        $product->delete();
    }
}
