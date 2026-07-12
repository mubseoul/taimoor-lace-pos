<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Customer::query()->orderBy('name')->get(['id', 'name', 'phone', 'orders_count', 'total_spent'])
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
        ]);

        $customer = Customer::query()->create([
            'name' => $data['name'],
            'phone' => $data['phone'] ?? null,
            'orders_count' => 0,
            'total_spent' => 0,
            'last_visit_at' => now(),
        ]);

        return response()->json($customer, 201);
    }
}
