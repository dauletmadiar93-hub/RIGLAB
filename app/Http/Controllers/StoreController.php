<?php
namespace App\Http\Controllers;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreController extends Controller
{
    public function home(): View
    {
        return view('store.home', ['products' => Product::available()->where('featured', true)->take(4)->get()]);
    }
    public function catalog(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(CATEGORIES))],
            'sort' => ['nullable', \Illuminate\Validation\Rule::in(['featured','price_asc','price_desc'])],
        ]);
        $query = Product::available();
        if (!empty($filters['q'])) $query->where(fn ($q) => $q->where('name', 'like', '%'.$filters['q'].'%')->orWhere('brand', 'like', '%'.$filters['q'].'%'));
        if (!empty($filters['category'])) $query->where('category', $filters['category']);
        $sort = $filters['sort'] ?? 'featured';
        if ($sort === 'featured') $query->orderByDesc('featured')->orderBy('id');
        else $query->orderBy('price', $sort === 'price_asc' ? 'asc' : 'desc')->orderBy('id');
        return view('store.catalog', ['products' => $query->paginate(12)->withQueryString(), 'filters' => $filters]);
    }
    public function product(Product $product): View
    {
        abort_unless($product->active, 404);
        return view('store.product', compact('product'));
    }
    public function account(Request $request): View
    {
        return view('store.account', ['orders' => $request->user()->orders()->with('items')->latest()->paginate(8), 'builds' => $request->user()->builds()->latest()->get()]);
    }
}
