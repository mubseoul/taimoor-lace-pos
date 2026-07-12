<?php

namespace App\Http\Controllers;

use App\Models\ShopSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(ShopSetting::current());
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shop_name' => ['sometimes', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:40'],
            'tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'low_stock_threshold' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $settings = ShopSetting::current();
        $settings->update($data);

        return response()->json($settings->fresh());
    }
}
