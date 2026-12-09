<?php
namespace App\Http\Controllers;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $items = $request->user()->cartItems()->with('product')->get();
        $request->session()->put('checkout_token', $request->session()->get('checkout_token', (string) Str::uuid()));
        return view('store.cart', ['items' => $items, 'total' => $items->sum(fn ($i) => $i->quantity * $i->product->price)]);
    }
    public function add(Request $request, Product $product, Cart $cart): RedirectResponse
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:10']]);
        $cart->add($request->user(), [$product->id => $data['quantity']]);
        return redirect()->route('cart')->with('success', 'Тауар себетке қосылды.');
    }
    public function update(Request $request, CartItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:10']]);
        DB::transaction(function () use ($request, $item, $data) {
            User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $current = $request->user()->cartItems()->whereKey($item->id)->firstOrFail();
            $product = Product::lockForUpdate()->findOrFail($current->product_id);
            if ($data['quantity'] > $product->stock || (!$product->active && $data['quantity'] > 0)) {
                throw ValidationException::withMessages(['cart' => 'Бұл тауар қоймада жеткіліксіз немесе сатылымнан алынған.']);
            }
            if ($data['quantity'] === 0) $current->delete();
            else $current->update(['quantity' => $data['quantity']]);
        }, 3);
        return redirect()->route('cart')->with('success', 'Себет жаңартылды.');
    }
}
