<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;

class CatalogService
{
    public function categories(): array
    {
        return Category::query()->orderBy('name')->pluck('name')->all();
    }

    public function catalog(): array
    {
        return Product::query()
            ->with(['category', 'variations.skus'])
            ->orderBy('name')
            ->get()
            ->map(fn (Product $product) => [
                'id' => $product->slug,
                'name' => $product->name,
                'category' => $product->category->name,
                'color' => $product->swatch_color,
                'variations' => $product->variations->map(fn ($variation) => [
                    'id' => $variation->slug,
                    'label' => $variation->label,
                    'color' => $variation->color,
                    'items' => $variation->skus->map(fn ($sku) => [
                        'id' => $sku->slug,
                        'sku' => $sku->code,
                        'width' => $sku->width,
                        'pattern' => $sku->pattern,
                        'price' => $sku->price,
                        'stock' => (float) $sku->stock,
                    ])->values()->all(),
                ])->values()->all(),
            ])
            ->values()
            ->all();
    }

    /** @return array<int, array<string, mixed>> */
    public function shopProducts(): array
    {
        return Product::query()
            ->with(['category', 'variations.skus'])
            ->orderBy('name')
            ->get()
            ->map(function (Product $product) {
                $skus = $product->variations
                    ->flatMap(fn ($variation) => $variation->skus->map(fn ($sku) => [
                        'code' => $sku->code,
                        'width' => $sku->width,
                        'pattern' => $sku->pattern,
                        'price' => (int) $sku->price,
                        'stock' => (float) $sku->stock,
                        'color' => $variation->color,
                        'variation' => $variation->label,
                    ]))
                    ->values()
                    ->all();

                $prices = array_column($skus, 'price');

                return [
                    'slug' => $product->slug,
                    'name' => $product->name,
                    'category' => $product->category->name,
                    'color' => $product->swatch_color,
                    'min_price' => count($prices) ? min($prices) : 0,
                    'max_price' => count($prices) ? max($prices) : 0,
                    'total_stock' => round(array_sum(array_column($skus, 'stock')), 1),
                    'sku_count' => count($skus),
                    'variation_count' => $product->variations->count(),
                    'skus' => $skus,
                ];
            })
            ->values()
            ->all();
    }

    public function lowStock(int $limit = 10): array
    {
        return $this->stockLevels($limit);
    }

    public function stockLevels(int $limit = 50): array
    {
        return \App\Models\Sku::query()
            ->with(['variation.product'])
            ->orderBy('stock')
            ->take($limit)
            ->get()
            ->map(fn ($sku) => $this->formatStockItem($sku))
            ->all();
    }

    public function paginatedStockLevels(int $perPage = 25): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        return \App\Models\Sku::query()
            ->with(['variation.product'])
            ->orderBy('stock')
            ->paginate($perPage)
            ->withQueryString()
            ->through(fn ($sku) => $this->formatStockItem($sku));
    }

    private function formatStockItem(\App\Models\Sku $sku): array
    {
        return [
            'code' => $sku->code,
            'name' => "{$sku->variation->product->name} — {$sku->variation->label}",
            'width' => $sku->width,
            'stock' => (float) $sku->stock,
        ];
    }
}
