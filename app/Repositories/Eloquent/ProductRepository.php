<?php

namespace App\Repositories\Eloquent;

use App\Models\Product;
use App\Repositories\ProductRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;

class ProductRepository implements ProductRepositoryInterface
{
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        return Product::with(['category', 'tags', 'images'])
            ->where('is_active', true)
            ->paginate($perPage);
    }

    public function find(int $id): ?Product
    {
        return Cache::remember(
            "products.{$id}",
            now()->addMinutes(10),
            fn () => Product::with(['category', 'tags', 'images'])->find($id)
        );
    }

    public function create(array $data): Product
    {
        $product = Product::create($data);

        if (! empty($data['tag_ids'])) {
            $product->tags()->sync($data['tag_ids']);
        }

        Cache::forget("products.{$product->id}");

        return $product->load(['category', 'tags', 'images']);
    }

    public function update(Product $product, array $data): Product
    {
        $product->update($data);

        if (isset($data['tag_ids'])) {
            $product->tags()->sync($data['tag_ids']);
        }

        Cache::forget("products.{$product->id}");

        return $product->load(['category', 'tags', 'images']);
    }

    public function delete(Product $product): void
    {
        $product->delete();

        Cache::forget("products.{$product->id}");
    }
}

