<?php

namespace App\Http\Controllers;

use App\Models\Sku;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function adjust(Request $request, string $code): JsonResponse
    {
        $sku = Sku::query()->where('code', $code)->firstOrFail();

        $data = $request->validate([
            'stock' => ['required', 'numeric', 'min:0'],
        ]);

        $sku->update(['stock' => $data['stock']]);

        return response()->json([
            'code' => $sku->code,
            'stock' => (float) $sku->stock,
        ]);
    }
}
