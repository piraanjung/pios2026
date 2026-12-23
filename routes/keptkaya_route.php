<?php

use App\Http\Controllers\EmissionFactorController;
use App\Http\Controllers\AnnualTrash\AnnualBatchController;
use App\Http\Controllers\KeptKaya\BarcodeController;
use App\Http\Controllers\KeptKaya\DashboardController;
use App\Http\Controllers\KeptKaya\KpPurchaseShopController;
use App\Http\Controllers\KeptKaya\KpTbankPriceController;
use App\Http\Controllers\KeptKaya\KpUserGroupController;
use App\Http\Controllers\KeptKaya\CartController;
use App\Http\Controllers\AnnualTrash\KorKor3Controller;
use App\Http\Controllers\Keptkayas\KpRecycleClassifyController;
use App\Http\Controllers\KeptKaya\KpPurchaseController;
use App\Http\Controllers\KeptKaya\KpSellController;
use App\Http\Controllers\KeptKaya\RecycleWasteStaffCotroller;
use App\Http\Controllers\KeptKaya\KpTbankItemsController;
use App\Http\Controllers\KeptKaya\KpTbankItemsGroupsController;
use App\Http\Controllers\KeptKaya\KpTbankUnitsController;
use App\Http\Controllers\KeptKaya\UserWasteController;
use App\Http\Controllers\KpMemberShopController;
use App\Http\Controllers\KpShopProductController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AnnualTrash\AnnualReportController;
use App\Http\Controllers\AnnualTrash\AnnualTrashPayratePerMonthController;
use App\Http\Controllers\AnnualTrash\AnnualTrashController;
use App\Http\Controllers\AnnualTrash\AnnualTrashMemberController;
use App\Http\Controllers\AnnualTrash\AnnualTrashSubscriptionController;
use App\Http\Controllers\AnnualTrash\AnnualTrashFieldController;
use App\Http\Controllers\KeptKaya\BinsController;
use App\Http\Controllers\KeptKaya\HistoryController;
use App\Http\Controllers\KeptKaya\ImpactController;
use App\Http\Controllers\KeptKaya\KpSettingController;
use App\Http\Controllers\KeptKaya\KpWithdrawBatchController;
use App\Http\Controllers\KeptKaya\PointController;
use App\Http\Controllers\KeptKaya\RecycleBankController;
use App\Http\Controllers\KeptKaya\WithdrawController;
use App\Http\Controllers\Kiosk\KioskController;
use App\Http\Controllers\Kiosk\KioskSensorController;

Route::prefix('keptkayas')->name('keptkayas.')->group(function () {
    Route::middleware(['auth'])->group(function () {
        Route::get('/unknown-review', function () {
            return view('keptkayas.unknown_review');
        })->name('kiosk.unknown.review');

        // System Settings
        Route::get('/settings', [KpSettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [KpSettingController::class, 'update'])->name('settings.update');

        Route::get('/batches/{show_div?}', [KpWithdrawBatchController::class, 'index'])->name('batches.index');
        Route::post('/batches/create', [KpWithdrawBatchController::class, 'createBatch'])->name('batches.create');
        Route::get('/batches/{id}', [KpWithdrawBatchController::class, 'show'])->name('batches.show');
        Route::get('/batches/{id}/print', [KpWithdrawBatchController::class, 'printReport'])->name('batches.print');
        Route::post('/batches/{id}/status', [KpWithdrawBatchController::class, 'updateStatus'])->name('batches.update_status');
        Route::get('/batches/{id}/print-view', [KpWithdrawBatchController::class, 'printReport'])->name('batches.print_view');
        Route::post('/batches/{id}/approve-step', [KpWithdrawBatchController::class, 'approveStep'])->name('batches.approve_step');
    });

    Route::get('/history/{pref_id}', [HistoryController::class, 'index'])->name('history');
    Route::get('/impact/{pref_id}', [ImpactController::class, 'index'])->name('impact');
    Route::get('/withdraw/create/{user_id?}', [WithdrawController::class, 'create'])->name('withdraw.create');
    Route::post('/withdraw/store', [WithdrawController::class, 'storeRequest'])->name('withdraw.store');
    Route::get('/withdraw/success/{id}', [WithdrawController::class, 'showSuccess'])->name('withdraw.success');
    Route::get('/withdraw/{id}/print-slip', [WithdrawController::class, 'printSlip'])->name('withdraw.print_slip');

    Route::get('/transfer-points/{pref_id}', [PointController::class, 'create'])->name('transfer_points');
    Route::post('/transfer-points', [PointController::class, 'transfer'])->name('transfer_points.store');
});

Route::middleware(['auth'])->prefix('keptkayas')->name('keptkayas.')->group(function () {
    Route::prefix('/recycle-bank')->name('recycle-bank.')->group(function () {

    Route::get('/members', [RecycleBankController::class, 'index'])->name('members.index');
    Route::get('/members/create', [RecycleBankController::class, 'create'])->name('members.create');
    Route::post('/members/bulk-store', [RecycleBankController::class, 'bulkStore'])->name('members.bulkStore');
    Route::get('/{userId}/history', [RecycleBankController::class, 'history'])->name('history');
});
    Route::resource('kiosks', KioskController::class)->except(['show']);
    Route::get('/kiosks/dashboard', [KioskController::class, 'mapDashboard'])->name('kiosks.dashboard');
    Route::get('/kiosks/noscreen/login', [KioskController::class, 'login'])->name('kiosks.noscreen.login');
    Route::post('/kiosks/noscreen/userMatchKiosk', [KioskController::class, 'userMatchKiosk']);
    // หน้า Monitor ควบคุมตู้
    Route::get('/kiosks/noscreen/monitor', [KioskController::class, 'monitor'])->name('kiosk.monitor');

    Route::get('/kiosks/sensors/alerts', [KioskSensorController::class, 'sensorAlerts'])->name('kiosks.sensors.alerts');
    Route::prefix('/kiosks/{kiosk_id}/sensors')->name('kiosks.sensors.')->group(function () {
    Route::get('/', [KioskSensorController::class, 'index'])->name('index');
    Route::post('/', [KioskSensorController::class, 'store'])->name('store');
    Route::post('/seed-defaults', [KioskSensorController::class, 'seedDefaults'])->name('seed_defaults');
    Route::put('/{id}', [KioskSensorController::class, 'update'])->name('update');
    Route::delete('/{id}', [KioskSensorController::class, 'destroy'])->name('destroy');
});

    // Route สำหรับกด Disconnect
    Route::post('/kiosks/noscreen/disconnect', [KioskController::class, 'disconnect'])->name('kiosk.disconnect');
    Route::post('/kiosks/noscreen/save-transaction', [KioskController::class, 'storeTransaction']);

    Route::get('/korkor3', [KorKor3Controller::class, 'index'])->name('korkor3.index');
    Route::get('/korkor3/export', [KorKor3Controller::class, 'exportKorKor3'])->name('korkor3.export');
    Route::prefix('/reports')->name('reports.')->group(function () {
        Route::get('/', [AnnualReportController::class, 'index'])->name('index');
        Route::get('/daily-collection', [AnnualReportController::class, 'dailyCollection'])->name('daily_collection');
        Route::get('/generate', [AnnualReportController::class, 'generate'])->name('generate');
    });

    // 1. Dashboard (ย้ายเข้ามาใน Group ตัดคำว่า keptkayas/ ออก เพราะมี prefix แล้ว)
    // URL: /keptkayas/dashboard/{type} -> Name: keptkayas.dashboard
    Route::get('dashboard/{keptkayatype?}', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Main Module Routes
    Route::get('recycle_classify/index', [KpRecycleClassifyController::class, 'index'])->name('recycle_classify');

    Route::get('scanner', function () {
        return view('keptkayas.barcode.scanner');
    });

    Route::resource('/purchase-shops', KpPurchaseShopController::class)->except(['show'])->parameters(['purchase-shops' => 'shop']); // middleware auth ซ้ำซ้อน ลบออกได้เพราะ Group มีแล้ว

    Route::post('barcode/search', [BarcodeController::class, 'search'])->name('barcode.search');
    Route::resource('shop-products', KpShopProductController::class);

    // 3. Shop Routes
    Route::prefix('shop')->name('shop.')->group(function () {
        Route::get('/', [KpMemberShopController::class, 'index'])->name('index');
        Route::get('cart', [KpMemberShopController::class, 'showCart'])->name('cart');
        Route::get('order-history', [KpMemberShopController::class, 'orderHistory'])->name('order_history');
        // Actions
        Route::post('add-to-cart', [KpMemberShopController::class, 'addToCart'])->name('add_to_cart');
        Route::post('place-order', [KpMemberShopController::class, 'placeOrder'])->name('place_order');
        Route::delete('remove-from-cart/{productId}', [KpMemberShopController::class, 'removeFromCart'])->name('remove_from_cart');
    });

    // 4. Staff Routes
    Route::prefix('/staffs')->name('staffs.')->group(function () {
        Route::prefix('/mobile')->name('mobile.')->group(function () {
            Route::resource('/recycle', RecycleWasteStaffCotroller::class)->except(['create', 'store', 'show', 'edit', 'update', 'destroy']);
        });
    });

    Route::prefix('/emission-factors')->name('emission.')->group(function () {
        Route::get('/', [EmissionFactorController::class, 'index'])->name('index');
        Route::get('/create', [EmissionFactorController::class, 'create'])->name('create');
        Route::post('/', [EmissionFactorController::class, 'store'])->name('store');
        Route::get('/{id}/edit', [EmissionFactorController::class, 'edit'])->name('edit');
        Route::put('/{id}', [EmissionFactorController::class, 'update'])->name('update');
        Route::delete('/{id}', [EmissionFactorController::class, 'destroy'])->name('destroy');
        Route::get('/export', [EmissionFactorController::class, 'export'])->name('export');
        Route::post('/import', [EmissionFactorController::class, 'import'])->name('import');
    });

    Route::resource('annual_batch', AnnualBatchController::class)->except(['create', 'show', 'edit', 'update']);

    // 5. User & Waste Bin Management
    Route::resource('users', UserWasteController::class)->except(['show']);
    Route::get('/waste_bin_users', [UserWasteController::class, 'waste_bin_users'])->name('waste_bin_users');
    Route::get('/users/search/{query}', [UserWasteController::class, 'search'])->name('users.search');
    Route::post('/waste-service-preferences', [UserWasteController::class, 'updateWasteServicePreferences'])->name('updateWasteServicePreferences');

    // 6. Purchase System
    Route::prefix('purchase/')->name('purchase.')->group(function () {

        // ระบบเลือกและจัดการเขตรับซื้อ
        Route::match(['get', 'post'], 'select-route', [KpPurchaseController::class, 'selectRoute'])->name('select_route');
        Route::get('routes-manage', [KpPurchaseController::class, 'routeIndex'])->name('routes.index');
        Route::post('routes-save', [KpPurchaseController::class, 'routeSave'])->name('routes.save');
        Route::delete('routes-delete/{id}', [KpPurchaseController::class, 'routeDelete'])->name('routes.delete');

        // ระบบรับซื้อขยะหน้างาน
        Route::get('select_user', [KpPurchaseController::class, 'select_user'])->name('select_user');
        Route::get('start_purchase/{user_id}', [KpPurchaseController::class, 'startPurchase'])->name('start_purchase');
        Route::get('form/{user_id}', [KpPurchaseController::class, 'showPurchaseForm'])->name('form');

        // ตะกร้าและคิดเงิน
        Route::post('add_to_cart', [KpPurchaseController::class, 'addToCart'])->name('add_to_cart');
        Route::delete('remove-from-cart/{index}', [KpPurchaseController::class, 'removeFromCart'])->name('remove_from_cart');
        Route::get('cart', [KpPurchaseController::class, 'showCart'])->name('cart');
        Route::post('save-transaction', [KpPurchaseController::class, 'saveTransaction'])->name('save_transaction');

        // ใบเสร็จและประวัติ
        Route::get('receipt/{transaction_id}', [KpPurchaseController::class, 'showReceipt'])->name('receipt');
        Route::get('history/{user_id}', [KpPurchaseController::class, 'showPurchaseHistory'])->name('history');
        Route::get('connect_bluethooth', [KpPurchaseController::class, 'connect_bluethooth'])->name('connect_bluethooth');

        // AJAX & API
        Route::get('get-units/{itemId}', [KpPurchaseController::class, 'getUnitsForItem'])->name('get_units');
        Route::post('save_transaction_machine', [KpPurchaseController::class, 'saveTransactionForMachine'])->name('save_transaction_machine');
    });

    // 7. Sell System
    Route::prefix('sell/')->name('sell.')->group(function () {
        Route::get('form', [KpSellController::class, 'showSellForm'])->name('form');
        Route::post('store', [KpSellController::class, 'storeSellTransaction'])->name('store');
        Route::get('history', [KpSellController::class, 'showSellHistory'])->name('history');
        Route::get('receipt/{transaction}', [KpSellController::class, 'showReceipt'])->name('receipt');
        Route::delete('/users/{transaction}', [KpSellController::class, 'destroy'])->name('destroy');
    });

    Route::get('bins/preview-codes', [BinsController::class, 'previewCodes'])->name('bins.preview_codes');
    Route::get('bins/user-options', [BinsController::class, 'userOptions'])->name('bins.user_options');
    Route::post('bins/{bin}/bind-user', [BinsController::class, 'bindUser'])->name('bins.bind_user');
    Route::resource('bins', BinsController::class);

    // 8. Waste Bins Specifics
    Route::prefix('/{w_user}/waste-bins')->name('waste_bins.')->group(function () {
        Route::get('/', [AnnualTrashController::class, 'index'])->name('index');
        Route::get('/create', [AnnualTrashController::class, 'create'])->name('create');
        Route::post('/', [AnnualTrashController::class, 'store'])->name('store');
        Route::get('/{waste_bin}', [AnnualTrashController::class, 'show'])->name('show');
        Route::get('/{waste_bin}/edit', [AnnualTrashController::class, 'edit'])->name('edit');
    });
    // หมายเหตุ: Routes ข้างล่างนี้อยู่นอก prefix /{w_user}/waste-bins แต่อยู่ใน keptkayas group
    Route::put('waste-bins/{waste_bin}', [AnnualTrashController::class, 'update'])->name('waste_bins.update');
    Route::post('waste-bins/{waste_bin}/position', [AnnualTrashController::class, 'updatePosition'])->name('waste_bins.update_position');
    Route::delete('waste-bins/{waste_bin}', [AnnualTrashController::class, 'destroy'])->name('waste_bins.destroy');
    Route::get('waste-bins/map/bin-options', [AnnualTrashController::class, 'binOptions'])->name('waste_bins.map.options');
    Route::post('waste-bins/map', [AnnualTrashController::class, 'storeFromMap'])->name('waste_bins.map.store');
    Route::get('waste-bins/map', [AnnualTrashController::class, 'map'])->name('waste_bins.map');
    Route::get('waste-bins/viewmap', [AnnualTrashController::class, 'viewmap'])->name('waste_bins.viewmap');
    Route::get('annual-trash/bins/{bin}/qr', [AnnualTrashFieldController::class, 'qr'])->name('annual_trash.bins.qr');
    Route::get('annual-trash/bins/{bin}/field', [AnnualTrashFieldController::class, 'show'])->name('annual_trash.collection.show');
    Route::post('annual-trash/bins/{bin}/field', [AnnualTrashFieldController::class, 'store'])->name('annual_trash.collection.store');

    // 9. Annual Payments

    Route::resource('annual-members', AnnualTrashMemberController::class)->except(['show']);
    Route::prefix('annual-payments')->name('annual_payments.')->group(function () {
        Route::get('/payment-months', [AnnualTrashSubscriptionController::class, 'paymentMonthOptions'])->name('payment_months');
        Route::post('/payment-qr', [AnnualTrashSubscriptionController::class, 'paymentQr'])->name('payment_qr');
        Route::post('/bulk-payments', [AnnualTrashSubscriptionController::class, 'storeBulkPayment'])->name('bulk_payments');
        Route::get('/bulk-receipt', [AnnualTrashSubscriptionController::class, 'printBulkReceipt'])->name('bulk_receipt');
        Route::post('/bins/{bin}/create-subscription', [AnnualTrashSubscriptionController::class, 'createSubscriptionForBin'])->name('create_subscription_for_bin');
        Route::get('/', [AnnualTrashSubscriptionController::class, 'index'])->name('index');
        Route::get('/invoice', [AnnualTrashSubscriptionController::class, 'invoice'])->name('invoice');
        Route::get('/{wasteBinSubscription}', [AnnualTrashSubscriptionController::class, 'show'])->name('show');
        Route::get('print/{wasteBinSubscription}', [AnnualTrashSubscriptionController::class, 'printReceipt'])->name('print');
        Route::get('printReceipt/{wasteBinSubscription}', [AnnualTrashSubscriptionController::class, 'printReceipt'])->name('printReceipt');
        Route::post('/{wasteBinSubscription}/payments', [AnnualTrashSubscriptionController::class, 'storePayment'])->name('store_payment');
        Route::post('print-selected-invoices', [AnnualTrashSubscriptionController::class, 'printSelectedInvoices'])->name('print_selected_invoices');
        Route::post('/create-subscription', [AnnualTrashSubscriptionController::class, 'createSubscription'])->name('create_subscription');
        Route::post('/history', [AnnualTrashSubscriptionController::class, 'history'])->name('history');
    });

    Route::resource('wbin_payrate_per_months', AnnualTrashPayratePerMonthController::class)->except(['show']);

    // 10. Tbank System
    Route::prefix('/tbank/')->name('tbank.')->group(function () {

        Route::resource('items_group', KpTbankItemsGroupsController::class)->except(['show', 'edit', 'update', 'destroy']);
        Route::resource('units', KpTbankUnitsController::class);

        Route::get('cart/cartLists/{user_id}', [CartController::class, 'cartLists'])->name('cart.cart_lists');
        Route::get('cart/add_to_cart/{id}/{amount}', [CartController::class, 'addToCart'])->name('cart.add_to_cart');
        Route::resource('cart', CartController::class)->except(['store', 'show', 'edit', 'update', 'destroy']);

        Route::get('prices/export', [KpTbankPriceController::class, 'export'])->name('prices.export');
        Route::post('prices/import', [KpTbankPriceController::class, 'import'])->name('prices.import');
        Route::get('/prices/bulk-edit', [KpTbankPriceController::class, 'bulkEdit'])->name('prices.bulk_edit');
        Route::post('/prices/bulk-update', [KpTbankPriceController::class, 'bulkUpdate'])->name('prices.bulk_update');
        Route::resource('prices', KpTbankPriceController::class)->except(['show']);


        Route::prefix('items/')->name('items.')->group(function () {

            Route::get('export', [KpTbankItemsController::class, 'exportTemplate'])->name('export');
            Route::post('import', [KpTbankItemsController::class, 'import'])->name('import');

            Route::get('buyItems/{user_id?}', [KpTbankItemsController::class, 'buyItems'])->name('buy_items');
            Route::get('search_items/{itemscode}', [KpTbankItemsController::class, 'search_items'])->name('search_items');
            Route::get('generate-code/{group_id}', [KpTbankItemsController::class, 'generateCode'])->name('generate_code');

            Route::get('trash', [KpTbankItemsController::class, 'trash'])->name('trash');
            Route::get('{id}/restore', [KpTbankItemsController::class, 'restore'])->name('restore');
            Route::delete('{id}/force-delete', [KpTbankItemsController::class, 'forceDelete'])->name('forceDelete');

            Route::controller(KpTbankItemsController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{id}', 'show')->name('show');
                Route::get('/{id}/edit', 'edit')->name('edit');
                Route::put('/{id}', 'update')->name('update');
                Route::delete('/{id}', 'destroy')->name('destroy');
                // restore is already defined above as a GET route (items.restore); removed duplicate name.
            });




            Route::get('pending-ef', [KpTbankItemsController::class, 'pendingEf'])->name('pendingEf');
            Route::post('update-ef-bulk', [KpTbankItemsController::class, 'updateEfBulk'])->name('updateEfBulk');
        });
    });

    // 11. User Groups
    Route::prefix('kp_usergroup')->name('kp_usergroup.')->group(function () {
        Route::get('/{usergroup_id}/infos', [KpUserGroupController::class, 'infos'])->name('usergroup.infos');
        Route::resource('/', KpUserGroupController::class)->except(['show'])->parameters(['' => 'kp_usergroup']);
    });
}); // End Main Group
