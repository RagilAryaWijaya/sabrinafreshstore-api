<?php

namespace App\Http\Controllers;

use App\Models\{Order, Product, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Hash};
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class ApiController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate(['name'=>'required|string|max:255','email'=>'required|email|unique:users','password'=>'required|confirmed|min:8','phone'=>'nullable|string|max:30','address'=>'nullable|string']);
        $user = User::create([...$data, 'password'=>Hash::make($data['password'])]);
        return response()->json(['token'=>$user->createToken('mobile')->plainTextToken,'user'=>$user], 201);
    }
    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string',
            'profile_photo' => 'nullable|string',
        ]);
        $user->update($data);
        return response()->json(['message' => 'Profile updated successfully', 'user' => $user]);
    }
    public function login(Request $request)
    {
        $data = $request->validate(['email'=>'required|email','password'=>'required']);
        $user = User::where('email', $data['email'])->first();
        abort_unless($user && Hash::check($data['password'], $user->password), 422, 'Email atau password salah.');
        return ['token'=>$user->createToken('mobile')->plainTextToken, 'user'=>$user];
    }
    public function products() { return Product::where('is_active', true)->orderBy('name')->paginate(50); }
    public function adminProducts() { return Product::orderByDesc('id')->paginate(50); }
    public function storeProduct(Request $request) { return response()->json(Product::create($this->productData($request)), 201); }
    public function updateProduct(Request $request, Product $product) { $product->update($this->productData($request)); return $product; }
    public function deleteProduct(Product $product) {
        $product->delete();
        return response()->noContent();
    }
    public function orders(Request $request) { return $request->user()->role === 'admin' ? Order::with(['items', 'user'])->latest()->paginate(50) : $request->user()->orders()->with('items')->latest()->paginate(50); }
    public function checkout(Request $request)
    {
        $user = $request->user();
        if (empty($user->address)) {
            return response()->json(['message' => 'tolong diisi dulu alamatnya ya'], 422);
        }
        $data = $request->validate(['address'=>'sometimes|required|string|max:1000','items'=>'required|array|min:1','items.*.product_id'=>'required|integer','items.*.quantity'=>'required|integer|min:1']);
        $address = $data['address'] ?? $user->address;
        return DB::transaction(function () use ($data, $request, $address, $user) {
            $products = Product::whereIn('id', collect($data['items'])->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');
            $subtotal = 0; $items = [];
            foreach ($data['items'] as $line) {
                $product = $products[$line['product_id']] ?? null;
                abort_unless($product && $product->is_active && $product->stock >= $line['quantity'], 422, 'Stok produk tidak cukup.');
                $subtotal += $product->price * $line['quantity']; $items[] = [$product, $line['quantity']];
            }
            $shippingCost = 0;
            if (str_contains($address, 'Ongkir: ')) {
                preg_match('/Ongkir: (\d+)/', $address, $matches);
                if ($matches) $shippingCost = (int)$matches[1];
            }
            $total = $subtotal + $shippingCost;
            $order = Order::create(['user_id'=>$user->id,'code'=>'SFF-'.strtoupper(Str::random(8)),'subtotal'=>$subtotal,'shipping_cost'=>$shippingCost,'total'=>$total,'shipping_address'=>$address]);
            foreach ($items as [$product, $quantity]) { $order->items()->create(['product_id'=>$product->id,'product_name'=>$product->name,'price'=>$product->price,'quantity'=>$quantity,'subtotal'=>$product->price * $quantity]); $product->decrement('stock', $quantity); }
            return response()->json($order->load('items'), 201);
        });
    }
    public function notification(Request $request)
    {
        $data = $request->validate(['order_id'=>'required|string','status_code'=>'required|string','gross_amount'=>'required','transaction_status'=>'required|string','signature_key'=>'required|string']);
        $signature = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].config('services.midtrans.server_key'));
        abort_unless(hash_equals($signature, $data['signature_key']), 403, 'Signature Midtrans tidak valid.');
        $order = Order::where('code', $data['order_id'])->firstOrFail();
        abort_unless((int) round((float) $data['gross_amount']) === $order->total, 422, 'Total pembayaran tidak sesuai.');
        $paid = in_array($data['transaction_status'], ['settlement', 'capture'], true);
        $order->update(['payment_status'=>$paid ? 'paid' : $data['transaction_status'], 'status'=>$paid ? 'paid' : $order->status]);
        return ['ok'=>true];
    }
    private function productData(Request $request): array { return $request->validate(['name'=>'required|string|max:255','category'=>'required|string|max:100','price'=>'required|integer|min:1','stock'=>'required|integer|min:0','description'=>'nullable|string','image_url'=>'nullable|string','is_active'=>'sometimes|boolean']); }
    private function midtrans(): void
    {
        Config::$serverKey = env('MIDTRANS_SERVER_KEY', config('services.midtrans.server_key'));
        Config::$isProduction = false;
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }
}
