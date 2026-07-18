<?php

namespace App\Http\Controllers;

use App\Models\ShopSetting;
use App\Services\ShopCatalogService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ShopController extends Controller
{
    private const PER_PAGE = 12;

    public function __construct(
        private ShopCatalogService $catalog,
    ) {}

    public function index(Request $request): View
    {
        $settings = ShopSetting::current();
        $allCards = $this->catalog->cards();
        $facets = $this->catalog->facets($allCards);

        $filters = [
            'categories' => array_values(array_filter((array) $request->input('categories', []))),
            'colors' => array_values(array_filter((array) $request->input('colors', []))),
            'widths' => array_values(array_filter((array) $request->input('widths', []))),
            'q' => trim($request->string('q')->toString()),
            'sort' => $request->string('sort')->toString() ?: 'featured',
        ];

        $filtered = $this->catalog->filter($allCards, $filters);
        $sorted = $this->catalog->sort($filtered, $filters['sort']);

        $page = max(1, $request->integer('page', 1));
        $total = count($sorted);
        $items = array_slice($sorted, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

        $products = new LengthAwarePaginator(
            $items,
            $total,
            self::PER_PAGE,
            $page,
            ['path' => route('shop'), 'query' => $request->query()]
        );

        $from = $total ? (($page - 1) * self::PER_PAGE) + 1 : 0;
        $to = min($page * self::PER_PAGE, $total);

        return view('pages.shop', [
            'settings' => $settings,
            'products' => $products,
            'facets' => $facets,
            'filters' => $filters,
            'totalProducts' => count($allCards),
            'showingFrom' => $from,
            'showingTo' => $to,
            'filteredTotal' => $total,
        ]);
    }

    public function show(string $product, string $variation): View
    {
        $settings = ShopSetting::current();
        $item = $this->catalog->find($product, $variation);

        abort_if(! $item, 404);

        return view('pages.shop-product', [
            'settings' => $settings,
            'product' => $item,
            'related' => $this->catalog->related($product, $variation),
        ]);
    }
}
