<?php

namespace Database\Seeders;

use App\Models\Cashier;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Sku;
use Illuminate\Database\Seeder;

class PosSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedCashiers();
        $this->seedCatalog();
        $this->seedCustomers();
        $this->seedSales();
        \App\Models\ShopSetting::current();
    }

    private function seedCashiers(): void
    {
        foreach ([
            ['name' => 'Admin — Taimoor', 'pin' => '1234'],
            ['name' => 'Sara Ahmed', 'pin' => '5678'],
            ['name' => 'Ali Khan', 'pin' => '9999'],
        ] as $cashier) {
            Cashier::query()->create($cashier);
        }
    }

    private function seedCatalog(): void
    {
        $data = require database_path('seeders/data/catalog.php');

        foreach ($data['categories'] as $name) {
            Category::query()->firstOrCreate(['name' => $name]);
        }

        foreach ($data['products'] as $row) {
            $category = Category::query()->where('name', $row['category'])->firstOrFail();

            $product = Product::query()->create([
                'category_id' => $category->id,
                'slug' => $row['slug'],
                'name' => $row['name'],
                'swatch_color' => $row['color'],
            ]);

            foreach ($row['variations'] as $variationRow) {
                $variation = ProductVariation::query()->create([
                    'product_id' => $product->id,
                    'slug' => $variationRow['slug'],
                    'label' => $variationRow['label'],
                    'color' => $variationRow['color'],
                ]);

                foreach ($variationRow['items'] as $skuRow) {
                    Sku::query()->create([
                        'product_variation_id' => $variation->id,
                        'slug' => $skuRow['slug'],
                        'code' => $skuRow['code'],
                        'width' => $skuRow['width'],
                        'pattern' => $skuRow['pattern'],
                        'price' => $skuRow['price'],
                        'stock' => $skuRow['stock'],
                    ]);
                }
            }
        }
    }

    private function seedCustomers(): void
    {
        foreach ([
            ['name' => 'Fatima Boutique', 'phone' => '0300-1234567', 'orders_count' => 12, 'total_spent' => 84500, 'last_visit_at' => now()],
            ['name' => 'Ayesha Tailors', 'phone' => '0321-9876543', 'orders_count' => 8, 'total_spent' => 52300, 'last_visit_at' => now()->subDay()],
            ['name' => 'Walk-in Customer', 'phone' => null, 'orders_count' => 45, 'total_spent' => 128900, 'last_visit_at' => now()],
            ['name' => 'Nadia Embroidery', 'phone' => '0333-5551234', 'orders_count' => 5, 'total_spent' => 31200, 'last_visit_at' => now()->subDays(3)],
        ] as $customer) {
            Customer::query()->create($customer);
        }
    }

    private function seedSales(): void
    {
        $cashier = Cashier::query()->first();
        $skuMap = Sku::query()->pluck('id', 'code');

        $rows = [
            ['receipt_no' => '#1042', 'when' => now()->setTime(14, 32), 'items' => 3, 'meters' => 4.5, 'total' => 3850],
            ['receipt_no' => '#1041', 'when' => now()->setTime(13, 15), 'items' => 1, 'meters' => 2.0, 'total' => 1700],
            ['receipt_no' => '#1040', 'when' => now()->setTime(11, 48), 'items' => 5, 'meters' => 8.0, 'total' => 6240],
            ['receipt_no' => '#1039', 'when' => now()->subDay()->setTime(16, 20), 'items' => 2, 'meters' => 3.5, 'total' => 2980],
        ];

        foreach ($rows as $row) {
            $tax = (int) round($row['total'] * 0.05 / 1.05);
            $subtotal = $row['total'] - $tax;

            $sale = Sale::query()->create([
                'receipt_no' => $row['receipt_no'],
                'cashier_id' => $cashier?->id,
                'customer_id' => Customer::query()->inRandomOrder()->value('id'),
                'items_count' => $row['items'],
                'meters' => $row['meters'],
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $row['total'],
                'payment_method' => 'Cash',
                'created_at' => $row['when'],
                'updated_at' => $row['when'],
            ]);

            $sampleSku = Sku::query()->with('variation.product')->find($skuMap->get('GL-WF-15'));
            if ($sampleSku) {
                SaleItem::query()->create([
                    'sale_id' => $sale->id,
                    'sku_id' => $sampleSku->id,
                    'sku_code' => $sampleSku->code,
                    'name' => "{$sampleSku->variation->product->name} — {$sampleSku->variation->label}",
                    'qty' => min(2.0, (float) $row['meters']),
                    'unit_price' => $sampleSku->price,
                    'line_total' => (int) round($sampleSku->price * min(2.0, (float) $row['meters'])),
                ]);
            }
        }
    }
}
