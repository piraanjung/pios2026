<?php

namespace App\Http\Controllers;

use App\Models\KeptKaya\KpShopCategory;
use App\Models\KeptKaya\KpShopProduct;
use App\Models\KeptKaya\KpShopOrder;
use App\Models\KeptKaya\KpShopOrderDetail;
use App\Models\KeptKaya\KpUserWastePreference;
use App\Models\User;
use App\Services\RecycleWalletService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

class KpMemberShopController extends Controller
{
    /**
     * Display a list of products available for purchase.
     */
    public function index(Request $request)
    {

        $user = User::find(Auth::id());

        $request->session()->put('user_from_line', 1);
        // ManagesTenantConnection::configConnection(session('db_conn'));
        $pref = optional($user)->wastePreference;
        if (!$pref) {
            return redirect()->route('accessmenu')
                ->with('warning', 'บัญชีนี้ยังไม่ได้ลงทะเบียนธนาคารขยะ');
        }
        $member = KpBankAccount::with('user')
            ->where('user_id', $pref->user_id)->where('entity_type', 'recycle_bank')->first();
        $products = KpShopProduct::where('status', 'active')->paginate(12);
        $product_categorys = KpShopCategory::all();
        return view('keptkayas.shop.index', compact('products', 'member', 'product_categorys'));
    }

    /**
     * Add a product to the member's shopping cart.
     */
    public function addToCart(Request $request)
    {


        $request->validate([
            'product_id' => 'required|exists:kp_shop_products,id',
            'payment_method' => 'required',
            'quantity' => 'required|integer|min:1',
        ]);

        $product = KpShopProduct::find($request->product_id);
        $quantity = $request->quantity;

        if ($product->stock < $quantity) {
            return back()->with('error', 'สินค้าไม่เพียงพอในสต็อก');
        }

        $cart = Session::get('shop_cart', []);
        $payment_method = $request->payment_method;
        $point_price = $payment_method == 'points' ? $product->point_price * $quantity : 0;
        $cash_price = $payment_method != 'points' ? $product->cash_price * $quantity : 0;
        $cartItem = [
            'product_id' => $product->id,
            'product_name' => $product->product_name,
            'point_price' => $product->point_price,
            'cash_price' => $product->cash_price,
            'image_path' => $product->image_path,
            'points' => [
                'quantity' => $payment_method == 'points' ? $quantity : 0,
                'total_points' => $point_price,
                'total_cash' => 0,
            ],
            'cash' => [
                'quantity' =>  $payment_method == 'cash' ? $quantity : 0,
                'total_points' => 0,
                'total_cash' => $cash_price,
            ]

        ];

        // Check if item already exists in cart, then update quantity
        if (isset($cart[$product->id])) {
            $cart[$product->id][$payment_method]['quantity'] += $quantity;
            $cart[$product->id][$payment_method]['total_points'] += $payment_method == 'points' ? $product->point_price * $quantity : 0;
            $cart[$product->id][$payment_method]['total_cash'] += $payment_method != 'points' ? $product->cash_price * $quantity : 0;
        } else {
            $cart[$product->id] = $cartItem;
        }

        Session::put('shop_cart', $cart);

        return back()->with('success', 'เพิ่มสินค้าลงในรถเข็นแล้ว');
    }

    /**
     * Display the shopping cart.
     */
    public function showCart()
    {
        $cart = Session::get('shop_cart', []);
        $user = Auth::user();

        $totalPoints = collect($cart)->sum('total_points');
        $totalCash = collect($cart)->sum('total_cash');

        return view('keptkayas.shop.cart', compact('cart', 'user', 'totalPoints', 'totalCash'));
    }

    /**
     * Process the order from the shopping cart.
     */
    public function placeOrder(Request $request, RecycleWalletService $walletService)
    {
        $carts = Session::get('shop_cart', []);
        $user = User::with('wastePreference')->findOrFail(Auth::id());

        if (empty($user->zone_id)) {
            return redirect()->route('admin.register');
        }
        if (empty($carts)) {
            return redirect()->route('keptkayas.shop.index')->with('error', 'รถเข็นว่างเปล่า ไม่สามารถทำรายการได้');
        }

        $orgId = $walletService->resolveOrgId($user);
        $pref = $user->wastePreference ?? KpUserWastePreference::firstOrCreate(
            ['user_id' => $user->id],
            ['org_id_fk' => $orgId, 'zone_id' => $user->zone_id, 'subzone_id' => $user->subzone_id, 'address' => $user->address]
        );

        $totalPointsInCart = 0.0;
        $totalCashInCart = 0.0;
        foreach ($carts as $cart) {
            $totalPointsInCart += (float) ($cart['points']['total_points'] ?? 0);
            $totalCashInCart += (float) ($cart['cash']['total_cash'] ?? 0);
        }

        try {
            DB::transaction(function () use ($carts, $user, $pref, $orgId, $totalPointsInCart, $totalCashInCart, $walletService) {
                $orderType = $totalPointsInCart >= $totalCashInCart ? 'points' : 'cash';

                $order = KpShopOrder::create([
                    'order_no'        => 'ORD-' . Carbon::now()->format('YmdHis') . strtoupper(Str::random(4)),
                    'user_wpref_id'   => $pref->id,
                    'order_type'      => $orderType,
                    'points_per_unit' => 0,
                    'cash_per_unit'   => 0,
                    'total_points'    => $totalPointsInCart,
                    'total_cash'      => $totalCashInCart,
                    'order_status'    => 'pending',
                    'recorder_id'     => Auth::id(),
                ]);

                foreach ($carts as $cart) {
                    $product = KpShopProduct::where('id', $cart['product_id'])->lockForUpdate()->firstOrFail();

                    foreach (['cash', 'points'] as $itemType) {
                        $qty = (int) ($cart[$itemType]['quantity'] ?? 0);
                        if ($qty <= 0) {
                            continue;
                        }
                        if ($product->stock < $qty) {
                            throw new \RuntimeException("สินค้า \"{$product->product_name}\" มีสต็อกคงเหลือไม่เพียงพอ");
                        }

                        KpShopOrderDetail::create([
                            'kp_shop_order_id'   => $order->id,
                            'kp_shop_product_id' => $product->id,
                            'order_type'         => $itemType,
                            'quantity'           => $qty,
                            'points_at_purchase' => (float) ($cart[$itemType]['total_points'] ?? 0),
                            'cash_at_purchase'   => (float) ($cart[$itemType]['total_cash'] ?? 0),
                            'status'             => 'pending',
                        ]);

                        $product->stock -= $qty;
                        $product->save();
                    }
                }

                $walletService->debitForShopOrder(
                    (int) $user->id,
                    (int) $orgId,
                    $totalPointsInCart,
                    $totalCashInCart,
                    (int) $order->id,
                    (int) Auth::id(),
                    "สั่งซื้อสินค้า {$order->order_no}"
                );
            });

            Session::forget('shop_cart');
            return redirect()->route('keptkayas.shop.order_history')->with('success', 'คำสั่งซื้อถูกบันทึกเรียบร้อยแล้ว');
        } catch (\Throwable $e) {
            return back()->with('error', 'เกิดข้อผิดพลาดในการทำรายการ: ' . $e->getMessage());
        }
    }

    /**
     * Remove an item from the shopping cart.
     */
    public function removeFromCart($productId)
    {
        $cart = Session::get('shop_cart', []);
        if (isset($cart[$productId])) {
            unset($cart[$productId]);
            Session::put('shop_cart', $cart);
            return back()->with('success', 'ลบสินค้าออกจากรถเข็นแล้ว');
        }
        return back()->with('error', 'ไม่พบสินค้าที่ต้องการลบ');
    }

    /**
     * Display order history for the current user.
     */
    public function orderHistory()
    {
        $user = User::with('wastePreference')->find(Auth::id());
        if (!optional($user)->wastePreference) {
            return redirect()->route('accessmenu')
                ->with('warning', 'บัญชีนี้ยังไม่ได้ลงทะเบียนธนาคารขยะ');
        }
        $orders = KpShopOrder::where('user_wpref_id', $user->wastePreference->id)
            ->with('details.product')
            ->orderByDesc('created_at')
            ->get();

        return view('keptkayas.shop.order_history', compact('orders'));
    }
}
