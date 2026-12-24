<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\InsightController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PeopleController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SeoPageController;
use App\Http\Controllers\Admin\WordController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\ShopController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots']);
Route::get('/feed/products.xml', [SeoController::class, 'feed'])->name('feed');
Route::get('/{key}.txt', [SeoController::class, 'indexKey'])->where('key', '[a-f0-9]{32}');
Route::get('/app/config.json', [ShopController::class, 'appConfig'])->name('app.config');

Route::middleware('track')->group(function () {
    // Shop
    Route::controller(ShopController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('/just-for-you', 'justForYou')->name('just-for-you');
        Route::get('/collections/{slug}', 'collection')->name('collection');
        Route::get('/offer-zone', 'offers')->name('offers');
        Route::get('/products', 'products')->name('products');
        Route::get('/products/{slug}', 'product')->name('product');
        Route::get('/combos', 'combos')->name('combos');
        Route::get('/brands', 'brands')->name('brands');
        Route::get('/brand/{slug}', 'brand')->name('brand');
        Route::get('/search', 'search')->name('search');
        Route::get('/search/suggest', 'suggest')->middleware('throttle:120,1')->name('suggest');
        Route::get('/page/{slug}', 'page')->name('page');
        Route::get('/blog', 'blog')->name('blog');
        Route::get('/blog/{slug}', 'post')->name('post');
    });

    // Cart and checkout
    Route::controller(CartController::class)->group(function () {
        Route::get('/cart', 'show')->name('cart');
        Route::post('/cart', 'update')->name('cart.update');
        Route::delete('/cart/{product}', 'destroy')->whereNumber('product')->name('cart.destroy');
        Route::post('/coupon', 'applyCoupon')->middleware('throttle:20,1')->name('coupon.apply');
        Route::delete('/coupon', 'removeCoupon')->name('coupon.remove');
    });
    Route::controller(CheckoutController::class)->group(function () {
        Route::get('/checkout', 'show')->name('checkout');
        Route::post('/checkout', 'store')->middleware('throttle:10,1')->name('checkout.store');
        Route::middleware('signed')->group(function () {
            Route::get('/order/{order}/confirmed', 'confirmed')->name('order.confirmed');
            Route::get('/order/{order}/invoice.pdf', 'invoice')->name('order.invoice');
            Route::get('/order/{order}/pay', 'pay')->name('order.pay');
            Route::post('/order/{order}/bkash', 'submitManual')->middleware('throttle:10,1')->name('order.bkash');
            Route::post('/order/{order}/online', 'startOnline')->middleware('throttle:10,1')->name('order.online');
        });
        Route::post('/payment/online/{result}', 'paymentReturn')->whereIn('result', ['success', 'fail', 'cancel', 'ipn'])->name('payment.return');
        Route::match(['get', 'post'], '/payment/{gateway}/{attempt}/{result}', 'gatewayBack')->whereIn('result', ['success', 'fail', 'cancel', 'return'])->middleware('throttle:60,1')->name('payment.back');
    });

    // Tracking, messages and reviews
    Route::controller(TrackController::class)->group(function () {
        Route::get('/track/order', 'show')->middleware('throttle:60,1')->name('track');
        Route::post('/visit/{visit}', 'beat')->whereNumber('visit')->name('visit.beat');
        Route::post('/message', 'message')->middleware('throttle:5,1')->name('message');
        Route::post('/products/{product}/reviews', 'review')->middleware('throttle:5,1')->name('review');
    });

    // Sign in
    Route::controller(AuthController::class)->group(function () {
        Route::middleware('guest')->group(function () {
            Route::get('/login', 'showLogin')->name('login');
            Route::post('/login', 'login');
            Route::get('/register', 'showRegister')->name('register');
            Route::post('/register', 'register')->middleware('throttle:10,1');
            Route::post('/otp/send', 'sendOtp')->name('otp.send');
            Route::get('/otp', 'showOtp')->name('otp');
            Route::post('/otp', 'verifyOtp')->middleware('throttle:10,1');
            Route::view('/forgot-password', 'auth.forgot')->name('password.request');
            Route::post('/forgot-password', 'forgot')->middleware('throttle:5,1')->name('password.email');
            Route::get('/forgot-password/code', 'showCode')->name('password.code');
            Route::post('/forgot-password/code', 'resetByCode')->middleware('throttle:10,1');
            Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
            Route::post('/reset-password', 'reset')->middleware('throttle:5,1')->name('password.update');
            Route::get('/auth/google', 'google')->name('google');
            Route::get('/auth/google/callback', 'googleCallback')->name('google.callback');
        });
        Route::post('/logout', 'logout')->middleware('auth')->name('logout');
    });

    Route::middleware('auth')->controller(LocationController::class)->prefix('my/location')->group(function () {
        Route::get('/', 'show')->name('location');
        Route::post('/', 'store');
        Route::post('/skip', 'skip')->name('location.skip');
        Route::delete('/', 'destroy')->name('location.delete');
    });

    // Customer account
    Route::middleware('auth')->controller(AccountController::class)->group(function () {
        Route::get('/home', 'dashboard')->name('account');
        Route::get('/my/orders', 'orders')->name('account.orders');
        Route::get('/my/referral', 'referral')->name('account.referral');
        Route::get('/my/wishlists', 'wishlist')->name('account.wishlist');
        Route::post('/my/wishlists/{product}', 'toggleWish')->name('wish.toggle');
        Route::delete('/my/wishlists', 'clearWishlist')->name('wish.clear');
        Route::get('/promo/coupons', 'coupons')->name('account.coupons');
        Route::get('/user/address', 'addresses')->name('account.addresses');
        Route::post('/user/address', 'saveAddress');
        Route::delete('/user/address/{id}', 'deleteAddress')->name('address.delete');
        Route::get('/my/payments', 'payments')->name('account.payments');
        Route::get('/my/reviews', 'reviews')->name('account.reviews');
        Route::get('/support/tickets', 'tickets')->name('account.tickets');
        Route::post('/support/tickets', 'saveTicket');
        Route::post('/support/tickets/{id}', 'replyTicket')->name('ticket.reply');
        Route::get('/manage/profile', 'profile')->name('account.profile');
        Route::post('/manage/profile', 'saveProfile');
        Route::post('/manage/contact', 'saveContact')->name('account.contact');
        Route::get('/special-day', 'specialDays')->name('account.special');
        Route::post('/special-day', 'saveSpecialDay');
        Route::delete('/special-day/{id}', 'deleteSpecialDay')->name('special.delete');
        Route::get('/change/password', 'password')->name('account.password');
        Route::post('/change/password', 'savePassword');
        Route::get('/become/agent', 'agent')->name('account.agent');
        Route::post('/become/agent', 'saveAgent');
        Route::delete('/my/account', 'destroy')->name('account.delete');
    });
});

// Admin panel. "admin" lets staff in, "can:" checks what the main admin allowed the person's role to do.
Route::get('/manager', [AuthController::class, 'showPanelLogin'])->name('manager');
Route::get('/seller', [AuthController::class, 'showPanelLogin'])->name('seller');
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showPanelLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'adminLogin'])->middleware('guest');

    Route::middleware('admin')->group(function () {
        Route::get('/', [InsightController::class, 'dashboard'])->name('dashboard');
        Route::get('/pulse', [InsightController::class, 'pulse'])->name('pulse');
        Route::controller(StaffController::class)->group(function () {
            Route::get('/me', 'me')->name('me');
            Route::put('/me', 'saveMe')->name('me.save');
            Route::middleware('can:staff')->group(function () {
                Route::get('/staff', 'index')->name('staff');
                Route::post('/staff', 'store')->name('staff.add');
                Route::post('/staff/permissions', 'permissions')->name('staff.permissions');
                Route::put('/staff/{user}', 'update')->name('staff.update');
                Route::post('/staff/{user}/block', 'toggle')->name('staff.block');
                Route::delete('/staff/{user}', 'destroy')->name('staff.remove');
            });
        });
        Route::controller(InsightController::class)->group(function () {
            Route::get('/visitors', 'visitors')->middleware('can:visitors')->name('visitors');
            Route::get('/seo', 'seo')->middleware('can:seo')->name('seo');
            Route::post('/demo', 'demo')->middleware('can:settings')->name('demo');
            Route::middleware('can:fraud')->group(function () {
                Route::get('/fake-orders', 'fraud')->name('fraud');
                Route::post('/blocks', 'block')->name('block');
                Route::delete('/blocks/{block}', 'unblock')->name('unblock');
            });
        });
        Route::middleware('can:website')->controller(WordController::class)->group(function () {
            Route::get('/words', 'index')->name('words');
            Route::post('/words', 'save')->name('words.save');
        });
        Route::middleware('can:seo')->controller(SeoPageController::class)->prefix('seo')->name('seo.')->group(function () {
            Route::get('/pages', 'index')->name('pages');
            Route::post('/pages', 'update')->name('pages.save');
            Route::post('/descriptions', 'fill')->name('fill');
            Route::post('/tell', 'tell')->middleware('throttle:6,1')->name('tell');
            Route::delete('/missing', 'forget')->name('missing.clear');
        });
        Route::controller(OrderController::class)->group(function () {
            Route::get('/orders', 'index')->middleware('can:orders.view')->name('orders.index');
            Route::get('/orders/export', 'export')->middleware('can:orders.export')->name('orders.export');
            Route::post('/orders/bulk', 'bulk')->middleware('can:orders.manage')->name('orders.bulk');
            Route::get('/orders/{order}', 'show')->middleware('can:orders.view')->name('orders.show');
            Route::put('/orders/{order}', 'update')->middleware('can:orders.edit')->name('orders.update');
            Route::post('/orders/{order}/status', 'status')->middleware('can:orders.manage')->name('orders.status');
            Route::post('/orders/{order}/event', 'event')->middleware('can:orders.manage')->name('orders.event');
            Route::post('/orders/{order}/message', 'message')->middleware('can:customers.message')->name('orders.message');
            Route::post('/orders/{order}/fraud', 'fraud')->middleware('can:fraud')->name('orders.fraud');
            Route::post('/orders/{order}/payment', 'addPayment')->middleware('can:orders.payments')->name('orders.payment');
            Route::post('/orders/{order}/payment/check', 'checkPayment')->middleware('can:orders.payments')->name('orders.payment.check');
            Route::get('/payments/{payment}/receipt', 'receipt')->middleware('can:orders.payments')->name('payments.receipt');
            Route::post('/payments/{payment}', 'decidePayment')->middleware('can:orders.payments')->name('payments.decide');
        });
        Route::get('/orders/{order}/invoice.pdf', [CheckoutController::class, 'invoice'])->middleware('can:orders.view')->name('orders.invoice');
        Route::resource('products', ProductController::class)->except(['show', 'destroy'])->middleware('can:products.manage');
        Route::patch('/products/{product}/quick', [ProductController::class, 'quick'])->middleware('can:products.manage')->name('products.quick');
        Route::delete('/products/{product}', [ProductController::class, 'destroy'])->middleware('can:products.delete')->name('products.destroy');
        Route::controller(PeopleController::class)->group(function () {
            Route::get('/customers', 'customers')->middleware('can:customers.view')->name('customers');
            Route::post('/customers/message', 'messageMany')->middleware('can:customers.message')->name('customers.message.many');
            Route::get('/customers/{user}', 'customer')->middleware('can:customers.view')->name('customers.show');
            Route::post('/customers/{user}/block', 'toggleCustomer')->middleware('can:customers.block')->name('customers.block');
            Route::post('/customers/{user}/message', 'messageCustomer')->middleware('can:customers.message')->name('customers.message');
            Route::post('/customers/{user}/password', 'sendPassword')->middleware('can:customers.message')->name('customers.password');
            Route::delete('/customers/{user}', 'deleteCustomer')->middleware('can:customers.delete')->name('customers.delete');
            Route::middleware('can:reviews')->group(function () {
                Route::get('/reviews', 'reviews')->name('reviews');
                Route::post('/reviews/{review}', 'approveReview')->name('reviews.approve');
                Route::delete('/reviews/{review}', 'deleteReview')->name('reviews.delete');
            });
            Route::middleware('can:support')->group(function () {
                Route::get('/messages', 'tickets')->name('tickets');
                Route::get('/messages/{ticket}', 'ticket')->name('tickets.show');
                Route::post('/messages/{ticket}', 'replyTicket')->name('tickets.reply');
            });
        });
        Route::middleware('can:settings')->controller(SettingController::class)->group(function () {
            Route::get('/settings/{tab?}', 'edit')->name('settings');
            Route::get('/payment-company', 'company')->name('settings.company');
            Route::post('/settings/{tab}', 'update')->name('settings.update');
            Route::post('/settings/test/{what}', 'test')->middleware('throttle:20,1')->name('settings.test');
        });

        // Simple lists. Which permission a list needs is written in AdminResources.
        Route::controller(ResourceController::class)->prefix('manage/{resource}')->middleware('list')->name('resource.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::get('/create', 'create')->name('create');
            Route::get('/{id}', 'edit')->whereNumber('id')->name('edit');
            Route::put('/{id}', 'update')->whereNumber('id')->name('update');
            Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        });
    });
});

Route::fallback([ShopController::class, 'missing']);
