<?php
namespace App\Http\Controllers;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'string', 'regex:/^[+0-9 ()-]{7,30}$/'],
            'city' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:255'],
            'checkout_token' => ['required', 'uuid'],
        ]);
        $order = DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $previous = $user->orders()->where('checkout_token', $data['checkout_token'])->first();
            if ($previous) return $previous;
            if (!hash_equals((string) $request->session()->get('checkout_token', ''), $data['checkout_token'])) {
                throw ValidationException::withMessages(['cart' => 'Тапсырыс формасын қайта ашып көріңіз.']);
            }
            $items = $user->cartItems()->orderBy('product_id')->get();
            if ($items->isEmpty()) throw ValidationException::withMessages(['cart' => 'Себет бос.']);
            $lines = []; $total = 0;
            foreach ($items as $item) {
                $product = Product::lockForUpdate()->findOrFail($item->product_id);
                if (!$product->active || $product->stock < $item->quantity) {
                    throw ValidationException::withMessages(['cart' => $product->name.' қоймада жеткіліксіз.']);
                }
                $lines[] = ['product_id' => $product->id, 'name' => $product->name, 'unit_price' => $product->price, 'quantity' => $item->quantity];
                $total += $product->price * $item->quantity;
                $product->decrement('stock', $item->quantity);
            }
            $order = $user->orders()->create($data + ['total' => $total, 'status' => 'new']);
            $order->items()->createMany($lines);
            $user->cartItems()->delete();
            return $order;
        }, 3);
        $request->session()->forget('checkout_token');
        return redirect()->route('orders.show', $order)->with('success', 'Тапсырысқа өтінім сақталды.');
    }
    public function show(Request $request, Order $order): View
    {
        abort_unless($order->user_id === $request->user()->id, 404);
        return view('store.order', ['order' => $order->load('items')]);
    }
}
