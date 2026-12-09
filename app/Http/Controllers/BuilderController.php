<?php
namespace App\Http\Controllers;
use App\Models\Build;
use App\Models\Product;
use App\Services\Cart;
use App\Services\PcBuilder;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BuilderController extends Controller
{
    private function parts(Request $request): array
    {
        $data = $request->validate(['parts' => ['nullable', 'array'], 'parts.*' => ['nullable', 'integer', 'min:1']]);
        return $data['parts'] ?? [];
    }
    public function show(Request $request, PcBuilder $builder): View
    {
        $parts = $this->parts($request);
        return view('store.builder', $builder->inspect($parts) + [
            'parts' => $parts, 'options' => Product::available()->where('stock', '>', 0)->orderBy('price')->get()->groupBy('category'),
        ]);
    }
    public function toCart(Request $request, PcBuilder $builder, Cart $cart): RedirectResponse
    {
        $result = $builder->requireComplete($this->parts($request));
        $cart->add($request->user(), array_fill_keys(array_map(fn ($p) => $p->id, $result['selected']), 1));
        return redirect()->route('cart')->with('success', 'ПК жинағы себетке қосылды.');
    }
    public function save(Request $request, PcBuilder $builder): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        $parts = $this->parts($request);
        $builder->requireComplete($parts);
        $request->user()->builds()->create(['name' => $data['name'], 'parts' => $parts]);
        return redirect()->route('account')->with('success', 'Жинақ сақталды.');
    }
    public function load(Request $request, Build $build): RedirectResponse
    {
        abort_unless($build->user_id === $request->user()->id, 404);
        return redirect()->route('builder', ['parts' => $build->parts]);
    }
    public function destroy(Request $request, Build $build): RedirectResponse
    {
        abort_unless($build->user_id === $request->user()->id, 404);
        $build->delete();
        return redirect()->route('account')->with('success', 'Жинақ жойылды.');
    }
}
