<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Sku;
use App\Services\CatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    public function __construct(private CatalogService $catalog) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string', 'max:80'],
            'name' => ['required', 'string', 'max:160'],
            'color' => ['required', 'string', 'max:80'],
            'sku' => ['required', 'string', 'max:32'],
            'width' => ['required', 'string', 'max:32'],
            'pattern' => ['nullable', 'string', 'max:32'],
            'price' => ['required', 'integer', 'min:0'],
            'stock' => ['required', 'numeric', 'min:0'],
        ]);

        if (Sku::query()->where('code', $data['sku'])->exists()) {
            return response()->json(['message' => 'SKU code already exists.'], 422);
        }

        $category = Category::query()->firstOrCreate(['name' => $data['category']]);

        $product = Product::query()->firstOrCreate(
            ['name' => $data['name'], 'category_id' => $category->id],
            [
                'slug' => Str::slug($data['name']).'-'.Str::random(4),
                'swatch_color' => '#E2E8F0',
            ]
        );

        $variation = ProductVariation::query()->firstOrCreate(
            ['product_id' => $product->id, 'label' => $data['color']],
            [
                'slug' => Str::slug($data['color']).'-'.Str::random(4),
                'color' => '#E2E8F0',
            ]
        );

        Sku::query()->create([
            'product_variation_id' => $variation->id,
            'slug' => 'sku-'.Str::slug($data['sku']),
            'code' => $data['sku'],
            'width' => $data['width'],
            'pattern' => $data['pattern'] ?? 'NEW',
            'price' => $data['price'],
            'stock' => $data['stock'],
        ]);

        return response()->json([
            'message' => 'Product saved.',
            'categories' => $this->catalog->categories(),
            'catalog' => $this->catalog->catalog(),
        ], 201);
    }
}
