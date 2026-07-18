<?php

namespace App\Services;

use App\Models\Product;

class ShopCatalogService
{
    /** @var array<string, string> */
    private array $imageMap = [
        'v-gf-white' => 'guipure-white.jpg',
        'v-gf-navy' => 'guipure-navy.jpg',
        'v-gf-red' => 'guipure-red.jpg',
        'v-cr-black' => 'chantilly-black.jpg',
        'v-cr-blush' => 'chantilly-blush.jpg',
        'v-cr-lav' => 'chantilly-lavender.jpg',
        'v-es-ivory' => 'embroidery-ivory.jpg',
        'v-es-sage' => 'embroidery-sage.jpg',
        'v-cl-burg' => 'cord-burgundy.jpg',
        'v-cl-cream' => 'cord-cream.jpg',
        'v-bt-gold' => 'border-gold.jpg',
        'v-bt-silver' => 'border-silver.jpg',
    ];

    /** @return array<int, array<string, mixed>> */
    public function cards(): array
    {
        return Product::query()
            ->with(['category', 'variations.skus'])
            ->orderBy('name')
            ->get()
            ->flatMap(function (Product $product) {
                return $product->variations->map(function ($variation) use ($product) {
                    $skus = $variation->skus;
                    $prices = $skus->pluck('price')->map(fn ($p) => (int) $p)->all();
                    $stock = round($skus->sum('stock'), 1);
                    $widths = $skus->pluck('width')->unique()->values()->all();
                    $minPrice = count($prices) ? min($prices) : 0;

                    return [
                        'id' => "{$product->slug}-{$variation->slug}",
                        'product_slug' => $product->slug,
                        'variation_slug' => $variation->slug,
                        'name' => "{$product->name} — {$variation->label}",
                        'product_name' => $product->name,
                        'variation_label' => $variation->label,
                        'category' => $product->category->name,
                        'color' => $variation->color ?: $product->swatch_color,
                        'price' => $minPrice,
                        'width' => count($widths) === 1 ? $widths[0] : implode(', ', $widths),
                        'widths' => $widths,
                        'stock' => $stock,
                        'in_stock' => $stock > 0,
                        'image' => $this->imageFor($variation->slug, $variation->color ?: $product->swatch_color),
                    ];
                });
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $cards
     * @return array<string, mixed>
     */
    public function facets(array $cards): array
    {
        $categories = [];
        $colors = [];
        $widths = [];

        foreach ($cards as $card) {
            $categories[$card['category']] = ($categories[$card['category']] ?? 0) + 1;

            $colorKey = strtoupper($card['color']);
            if (! isset($colors[$colorKey])) {
                $colors[$colorKey] = ['hex' => $card['color'], 'label' => $card['variation_label'], 'count' => 0];
            }
            $colors[$colorKey]['count']++;

            foreach ($card['widths'] as $width) {
                $widths[$width] = ($widths[$width] ?? 0) + 1;
            }
        }

        ksort($categories);

        $widthKeys = array_keys($widths);
        usort($widthKeys, fn ($a, $b) => (int) filter_var($a, FILTER_SANITIZE_NUMBER_INT) <=> (int) filter_var($b, FILTER_SANITIZE_NUMBER_INT));
        $sortedWidths = [];
        foreach ($widthKeys as $width) {
            $sortedWidths[$width] = $widths[$width];
        }
        $widths = $sortedWidths;

        return [
            'categories' => collect($categories)->map(fn ($count, $name) => ['name' => $name, 'count' => $count])->values()->all(),
            'colors' => array_values($colors),
            'widths' => collect($widths)->map(fn ($count, $width) => ['width' => $width, 'count' => $count])->values()->all(),
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $cards
     * @param  array<string, mixed>  $filters
     * @return array<int, array<string, mixed>>
     */
    public function filter(array $cards, array $filters): array
    {
        $categories = $filters['categories'] ?? [];
        $colors = array_map('strtoupper', $filters['colors'] ?? []);
        $widths = $filters['widths'] ?? [];
        $query = mb_strtolower(trim($filters['q'] ?? ''));

        return array_values(array_filter($cards, function (array $card) use ($categories, $colors, $widths, $query) {
            if ($categories && ! in_array($card['category'], $categories, true)) {
                return false;
            }

            if ($colors && ! in_array(strtoupper($card['color']), $colors, true)) {
                return false;
            }

            if ($widths && ! count(array_intersect($card['widths'], $widths))) {
                return false;
            }

            if ($query !== '') {
                $haystack = mb_strtolower(implode(' ', [
                    $card['name'],
                    $card['category'],
                    $card['variation_label'],
                    $card['width'],
                ]));

                if (! str_contains($haystack, $query)) {
                    return false;
                }
            }

            return true;
        }));
    }

    /**
     * @param  array<int, array<string, mixed>>  $cards
     * @return array<int, array<string, mixed>>
     */
    public function sort(array $cards, string $sort): array
    {
        $sorted = $cards;

        usort($sorted, match ($sort) {
            'price_asc' => fn ($a, $b) => $a['price'] <=> $b['price'],
            'price_desc' => fn ($a, $b) => $b['price'] <=> $a['price'],
            'name' => fn ($a, $b) => strcmp($a['name'], $b['name']),
            default => fn ($a, $b) => strcmp($a['category'], $b['category']) ?: strcmp($a['name'], $b['name']),
        });

        return $sorted;
    }

    private function imageFor(string $variationSlug, string $fallbackColor): string
    {
        $file = $this->imageMap[$variationSlug] ?? null;

        if ($file && file_exists(public_path("images/samples/{$file}"))) {
            return asset("images/samples/{$file}");
        }

        return '';
    }

    /** @return array<string, mixed>|null */
    public function find(string $productSlug, string $variationSlug): ?array
    {
        $product = Product::query()
            ->with(['category', 'variations.skus'])
            ->where('slug', $productSlug)
            ->first();

        if (! $product) {
            return null;
        }

        $variation = $product->variations->firstWhere('slug', $variationSlug);
        if (! $variation) {
            return null;
        }

        $skus = $variation->skus->map(fn ($sku) => [
            'code' => $sku->code,
            'width' => $sku->width,
            'pattern' => $sku->pattern,
            'price' => (int) $sku->price,
            'stock' => (float) $sku->stock,
            'in_stock' => (float) $sku->stock > 0,
        ])->values()->all();

        $prices = array_column($skus, 'price');
        $stock = round(array_sum(array_column($skus, 'stock')), 1);

        $siblings = $product->variations->map(fn ($v) => [
            'slug' => $v->slug,
            'label' => $v->label,
            'color' => $v->color ?: $product->swatch_color,
            'url' => route('shop.product', [$product->slug, $v->slug]),
            'active' => $v->slug === $variationSlug,
        ])->values()->all();

        return [
            'id' => "{$product->slug}-{$variation->slug}",
            'product_slug' => $product->slug,
            'variation_slug' => $variation->slug,
            'name' => "{$product->name} — {$variation->label}",
            'product_name' => $product->name,
            'variation_label' => $variation->label,
            'category' => $product->category->name,
            'color' => $variation->color ?: $product->swatch_color,
            'price' => count($prices) ? min($prices) : 0,
            'max_price' => count($prices) ? max($prices) : 0,
            'stock' => $stock,
            'in_stock' => $stock > 0,
            'image' => $this->imageFor($variation->slug, $variation->color ?: $product->swatch_color),
            'skus' => $skus,
            'variations' => $siblings,
        ];
    }

    /** @return array<int, array<string, mixed>> */
    public function related(string $productSlug, string $variationSlug, int $limit = 4): array
    {
        $cards = $this->cards();
        $current = collect($cards)->first(
            fn ($card) => $card['product_slug'] === $productSlug && $card['variation_slug'] === $variationSlug
        );

        if (! $current) {
            return array_slice($cards, 0, $limit);
        }

        return collect($cards)
            ->filter(fn ($card) => ! ($card['product_slug'] === $productSlug && $card['variation_slug'] === $variationSlug))
            ->sortByDesc(fn ($card) => ($card['category'] === $current['category'] ? 1 : 0))
            ->take($limit)
            ->values()
            ->all();
    }
}
