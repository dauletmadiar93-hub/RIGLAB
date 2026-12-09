<?php
namespace App\Services;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Cart
{
    public function add(User $user, array $quantities): void
    {
        DB::transaction(function () use ($user, $quantities) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            ksort($quantities);
            foreach ($quantities as $id => $quantity) {
                $product = Product::available()->lockForUpdate()->findOrFail($id);
                $item = $user->cartItems()->where('product_id', $id)->first();
                $count = ($item?->quantity ?? 0) + $quantity;
                if ($count > min(10, $product->stock)) {
                    throw ValidationException::withMessages(['cart' => $product->name.' — қоймада жеткілікті дана жоқ немесе 10 дана шегінен асты.']);
                }
                $user->cartItems()->updateOrCreate(['product_id' => $id], ['quantity' => $count]);
            }
        }, 3);
    }
}
