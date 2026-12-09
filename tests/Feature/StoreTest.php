<?php
namespace Tests\Feature;
use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use App\Models\CartItem;
use App\Services\PcBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); $this->seed(); }
    private function user(string $email='student@example.test'): User
    {
        return User::create(['name'=>'Студент','email'=>$email,'password'=>'Riglab12345']);
    }
    private function parts(): array
    {
        $slugs=['ryzen-5-7600','rtx-4060','msi-b650m-p','fury-ddr5-32','nvme-1tb','air-tower-120','airflow-m','power-650'];
        return Product::whereIn('slug',$slugs)->get()->pluck('id','category')->all();
    }
    private function checkout(string $token): array
    {
        return ['customer_name'=>'Үлгі студент','phone'=>'+7 700 000 00 00','city'=>'Алматы','address'=>'Оқу мекенжайы, 1','checkout_token'=>$token];
    }
    public function test_public_catalog_search_and_product_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('RIGLAB')->assertSee('ПК құрастыру');
        $this->get('/catalog?category=cpu&q=Ryzen&sort=price_asc')->assertOk()->assertSee('AMD Ryzen 5 7600')->assertDontSee('Intel Core i5-12400F');
        $this->get('/products/ryzen-5-7600')->assertOk()->assertSee('AM5');
        $this->get('/builder')->assertOk()->assertSee('0 / 8');
        $this->get('/catalog?page=2')->assertOk();
        $this->get('/products/missing')->assertNotFound();
    }
    public function test_registration_login_logout_and_duplicate_email(): void
    {
        $this->get('/register')->assertOk(); $this->get('/login')->assertOk();
        $data=['name'=>'Студент','email'=>'STUDENT@example.test','password'=>'Riglab12345','password_confirmation'=>'wrong'];
        $this->post('/register',$data)->assertSessionHasErrors('password');
        $data['password_confirmation']='Riglab12345';
        $this->post('/register',$data)->assertRedirect(route('account'));
        $user=User::firstOrFail(); $this->assertTrue(Hash::check('Riglab12345',$user->password));
        $this->assertSame('student@example.test',$user->email);
        $this->get('/account')->assertOk()->assertSee('Студент');
        $this->post('/logout')->assertRedirect(route('login')); $this->assertGuest();
        $this->post('/register',$data)->assertSessionHasErrors('email');
        $this->post('/login',['email'=>'student@example.test','password'=>'wrong'])->assertSessionHasErrors('email');
        $this->post('/login',['email'=>'student@example.test','password'=>'Riglab12345'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
    public function test_private_actions_require_login_and_forms_require_csrf(): void
    {
        $this->get('/account')->assertRedirect(route('login')); $this->get('/cart')->assertRedirect(route('login'));
        $this->post('/cart/products/ryzen-5-7600',['quantity'=>1])->assertRedirect(route('login'));
        $this->post('/builds',['name'=>'ПК','parts'=>$this->parts()])->assertRedirect(route('login'));
        $this->app['env']='local';
        $this->post('/login',['email'=>'a@example.test','password'=>'wrong'])->assertStatus(419);
    }
    public function test_builder_accepts_complete_build_and_reports_socket_memory_and_size_mismatches(): void
    {
        $parts=$this->parts();
        $builder=app(PcBuilder::class);
        $this->assertSame([], $builder->inspect($parts,true)['issues']);
        $this->get('/builder?'.http_build_query(['parts'=>$parts]))->assertOk()->assertSee('Негізгі тексерулерден өтті');
        $parts['motherboard']=Product::where('slug','msi-b760m-p-ddr4')->value('id');
        $issues=$builder->inspect($parts,true)['issues']; $this->assertCount(2,$issues);
        $parts=$this->parts();$parts['case']=Product::where('slug','compact-m')->value('id');$parts['gpu']=Product::where('slug','rtx-4070-super')->value('id');$parts['cooler']=Product::where('slug','dual-tower-140')->value('id');$parts['psu']=Product::where('slug','power-500')->value('id');
        $this->assertCount(3,$builder->inspect($parts,true)['issues']);
    }
    public function test_saved_builds_are_private_and_invalid_builds_are_rejected(): void
    {
        $owner=$this->user();$this->actingAs($owner);
        $this->post('/builds',['name'=>'Менің ПК-м','parts'=>$this->parts()])->assertRedirect(route('account'));
        $build=$owner->builds()->firstOrFail();$this->get('/builds/'.$build->id)->assertRedirect();
        $this->post('/builds',['name'=>'Жарты ПК','parts'=>[]])->assertSessionHasErrors('parts');
        $this->post('/builder/cart',['parts'=>['cpu'=>Product::where('category','gpu')->value('id')]])->assertSessionHasErrors('parts');
        $this->actingAs($this->user('other@example.test'));
        $this->get('/builds/'.$build->id)->assertNotFound();
        $this->post('/builds/'.$build->id.'/delete')->assertNotFound();
        $this->get('/account')->assertOk()->assertDontSee('Менің ПК-м');
        $this->assertDatabaseCount('builds',1);
    }
    public function test_cart_validates_quantity_checks_ownership_and_can_remove_items(): void
    {
        $owner=$this->user();$this->actingAs($owner);
        $this->post('/cart/products/ryzen-5-7600',['quantity'=>-1])->assertSessionHasErrors('quantity');
        $this->post('/cart/products/ryzen-5-7600',['quantity'=>2])->assertRedirect(route('cart'));
        $item=$owner->cartItems()->firstOrFail();$this->assertSame(2,$item->quantity);
        $this->get('/cart')->assertOk()->assertSee('AMD Ryzen 5 7600');
        $this->post('/cart/items/'.$item->id,['quantity'=>3])->assertRedirect();
        $this->assertSame(3,$item->fresh()->quantity);
        $this->actingAs($this->user('other@example.test'));
        $this->post('/cart/items/'.$item->id,['quantity'=>0])->assertNotFound();
        $this->actingAs($owner);
        $this->post('/cart/items/'.$item->id,['quantity'=>0])->assertRedirect();
        $this->assertDatabaseCount('cart_items',0);
    }
    public function test_build_cart_addition_is_atomic_when_an_existing_item_hits_limit(): void
    {
        $u=$this->user();$this->actingAs($u);$parts=$this->parts();
        $this->post('/cart/products/power-650',['quantity'=>10])->assertRedirect();
        $this->post('/builder/cart',['parts'=>$parts])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('cart_items',1);
        $this->assertSame(10,$u->cartItems()->first()->quantity);
    }
    public function test_checkout_uses_server_prices_is_idempotent_and_orders_remain_private(): void
    {
        $u=$this->user();$this->actingAs($u);
        $this->post('/cart/products/ryzen-5-7600',['quantity'=>2])->assertRedirect();
        $token=(string)Str::uuid();$fields=$this->checkout($token)+['total'=>1,'user_id'=>999];
        $this->withSession(['checkout_token'=>$token])->post('/orders',$fields)->assertRedirect();
        $order=Order::firstOrFail();$this->assertEquals(189800,$order->total);
        $this->assertSame($u->id,$order->user_id);$this->assertDatabaseCount('cart_items',0);
        $this->assertSame(18,Product::where('slug','ryzen-5-7600')->first()->stock);
        $this->post('/orders',$fields)->assertRedirect(route('orders.show',$order));
        $this->assertDatabaseCount('orders',1);$this->assertSame(18,Product::where('slug','ryzen-5-7600')->first()->stock);
        Product::where('slug','ryzen-5-7600')->update(['price'=>1]);
        $this->get('/orders/'.$order->id)->assertOk()->assertSee('189 800');
        $this->actingAs($this->user('other@example.test'));
        $this->get('/orders/'.$order->id)->assertNotFound();
    }
    public function test_stock_failure_rolls_back_order_and_preserves_cart(): void
    {
        $u=$this->user();$this->actingAs($u);
        $this->post('/cart/products/ryzen-5-7600',['quantity'=>2])->assertRedirect();
        $this->post('/cart/products/nvme-1tb',['quantity'=>2])->assertRedirect();
        Product::where('slug','nvme-1tb')->update(['stock'=>1]);
        $token=(string)Str::uuid();
        $this->withSession(['checkout_token'=>$token])->post('/orders',$this->checkout($token))->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders',0);$this->assertDatabaseCount('cart_items',2);
        $this->assertSame(20,Product::where('slug','ryzen-5-7600')->first()->stock);
    }
    public function test_seeding_does_not_reset_stock_or_prices_after_an_order(): void
    {
        Product::where('slug','ryzen-5-7600')->update(['stock'=>3,'price'=>777]);
        $this->seed(); $this->assertDatabaseCount('products',16);
        $this->assertDatabaseHas('products',['slug'=>'ryzen-5-7600','stock'=>3,'price'=>777]);
    }
}
