<?php

use App\Http\Controllers\Admin\{
    FaqController,
    NdrController,
    SeoController,
    BlogController,
    BrandController,
    OrderController,
    CouponController,
    LogoutController,
    RefundController,
    ProductController,
    CountryController,
    PaymentController,
    TaxClassController,
    HomePageController,
    RedirectController,
    CustomerController,
    CategoryController,
    HomeCardController,
    TaxReportController,
    AboutPageController,
    SystemLogController,
    DashboardController,
    HomeStoryController,
    NdrReportController,
    AttributeController,
    PageBannerController,
    HomeBannerController,
    StoredCartController,
    CreditNoteController,
    CollectionController,
    HomeSectionController,
    DynamicPageController,
    FaqCategoryController,
    StockAlertsController,
    ProductDealController,
    SalesReportController,
    OrderReportController,
    OrderReturnController,
    BulkEnquiryController,
    QuantityDealController,
    ShippingRateController,
    AdminSettingController,
    ReturnReasonController,
    AnnouncementController,
    CouponReportController,
    NotificationController,
    ProductImportController,
    CustomizationController,
    ProductReportController,
    CertificationController,
    CouponEnquiryController,
    AffiliateLinkController,
    EmailTemplateController,
    ProfileSettingController,
    AttributeValueController,
    CustomerReportController,
    ContactEnquiryController,
    StockManagementController,
    GiftingOccasionController,
    CustomerAddressController,
    CancelledRefundController,
    CustomerWishlistController,
    CancelledInvoiceController,
    CategoryAttributeController,
    PartnerApplicationController,
};

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CartController;
use App\Http\Controllers\FrontController;
use App\Http\Controllers\RegionController;
use App\Http\Controllers\PincodeController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\UserOrderController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\ProductReviewController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\CashfreeWebhookController;

Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');

Route::middleware('maintenance.mode')->group(function () {

    Route::post('/set-country', [RegionController::class, 'set'])->name('region.set');

    Route::controller(FrontController::class)->group(function () {
        Route::get('/', 'home')->name('home');
        Route::get('/products', 'products')->name('products');
        Route::get('/product/{slug}', 'product')->name('product.show');
        Route::get('/category/{slug}', 'category')->name('category.show');
        Route::get('/search/suggest', 'searchSuggest')->name('search.suggest');

        Route::get('/faqs', 'faqs')->name('faqs');
        Route::get('/blogs', 'blogs')->name('blogs');
        Route::get('/blog/{slug}', 'blogDetail')->name('blog.show');
        Route::get('/page/{slug}', 'page')->name('page.show');
        Route::get('/about', 'about')->name('about');
        Route::get('/certifications', 'certifications')->name('certifications');
        Route::get('/contact', 'contact')->name('contact');

        Route::post('/newsletter/subscribe', 'subscribe')->middleware('throttle:10,1')->name('newsletter.subscribe');
        Route::post('/bulk-enquiry', 'bulkEnquiryStore')->middleware('throttle:5,1')->name('bulk-enquiry.store');
        Route::post('/contact-enquiry', 'contactEnquiryStore')->middleware('throttle:5,1')->name('contact-enquiry.store');
        Route::post('/partner-application', 'partnerApplicationStore')->middleware('throttle:5,1')->name('partner-application.store');
    });

    Route::get('/pincode/check', [PincodeController::class, 'check'])->middleware('throttle:30,1')->name('pincode.check');

    // cart routes
    Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
    Route::get('/cart', [CartController::class, 'cart'])->name('cart');
    Route::delete('/cart/remove/{id}', [CartController::class, 'remove'])->name('cart.remove');
    Route::post('/cart/update-quantity', [CartController::class, 'updateQuantity'])->name('cart.update');
    Route::post('/cart/apply-coupon', [CartController::class, 'applyCoupon'])->name('cart.apply.coupon');
    Route::post('/cart/remove-coupon', [CartController::class, 'removeCoupon'])->name('cart.remove.coupon');

    // checkout routes
    Route::get('/checkout', [CheckoutController::class, 'checkout'])->name('checkout');
    Route::post('/checkout/guest-address', [CheckoutController::class, 'guestAddress'])->middleware('throttle:20,1')->name('checkout.guest-address');
    Route::get('/payment', [CheckoutController::class, 'payment'])->name('payment');
    Route::post('/checkout/ajax-login', [CustomerAuthController::class, 'ajaxLogin'])->middleware('throttle:10,1')->name('checkout.ajax-login');
    Route::post('/checkout/ajax-register', [CustomerAuthController::class, 'ajaxRegister'])->middleware('throttle:10,1')->name('checkout.ajax-register');
    Route::post('/checkout/track-step', [CheckoutController::class, 'trackStep'])->middleware('throttle:30,1')->name('checkout.track-step');
    Route::get('/states/{state}/cities', [CheckoutController::class, 'cities'])->name('state.cities');
    Route::get('/countries/{iso}/states', [CheckoutController::class, 'countryStates'])->name('country.states');
    Route::post('/checkout/shipping-method', [CheckoutController::class, 'setShippingMethod'])->middleware('throttle:30,1')->name('checkout.shipping-method');

    Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->middleware('throttle:60,1')->name('wishlist.toggle');

    // customer login routes
    Route::get('/user/google', [CustomerAuthController::class, 'redirectToGoogle'])->name('user.google.login');
    Route::get('/user/google/callback', [CustomerAuthController::class, 'handleGoogleCallback']);
    Route::get('/user/register', [CustomerAuthController::class, 'registerForm'])->name('user.register');
    Route::post('/user/register', [CustomerAuthController::class, 'register'])->name('user.register.store');
    Route::get('/user/login', [CustomerAuthController::class, 'loginForm'])->name('user.login');
    Route::post('/user/login', [CustomerAuthController::class, 'login'])->name('user.login.store');

    // Yeh sab login ke baad hi
    Route::middleware('customer')->group(function () {

        Route::get('/dashboard', [UserDashboardController::class, 'index'])->name('dashboard');
        Route::post('/profile/update', [UserDashboardController::class, 'updateProfile'])->name('profile.update');
        Route::post('/profile/address', [UserDashboardController::class, 'storeAddress'])->name('profile.address.store');
        Route::put('/profile/address/{id}', [UserDashboardController::class, 'updateAddress'])->name('profile.address.update');
        Route::delete('/profile/address/{id}', [UserDashboardController::class, 'destroyAddress'])->name('profile.address.destroy');
        Route::get('/orders/{order}/invoice', [UserDashboardController::class, 'invoice'])->name('user.orders.invoice');
        Route::get('/orders/{order}/invoice/download', [UserDashboardController::class, 'invoiceDownload'])->name('user.orders.invoice.download');
        Route::post('/product/{product}/review', [ProductReviewController::class, 'store'])->middleware(['throttle:5,1'])->name('product.review.store');
        Route::post('/address/store', [CheckoutController::class, 'storeAddress'])->name('address.store');
        Route::put('/address/{id}', [CheckoutController::class, 'updateAddress'])->name('address.update');
        Route::delete('/wishlist/{product}', [UserDashboardController::class, 'removeWishlist'])->name('profile.wishlist.remove');
        Route::post('/checkout/change-default-address', [CheckoutController::class, 'changeDefaultAddress'])->name('checkout.change-default-address');
        Route::post('/checkout/place-order', [CheckoutController::class, 'placeOrder'])->name('checkout.place-order');

        Route::get('/order-success/{order}', [CheckoutController::class, 'orderSuccess'])->name('order.success');
        Route::post('/user/logout', [CustomerAuthController::class, 'logout'])->name('user.logout');

        Route::post('/payment/razorpay/success', [CheckoutController::class, 'razorpaySuccess'])->name('checkout.razorpay.success');
        Route::post('/payment/cashfree/verify', [CheckoutController::class, 'cashfreeVerify'])->name('checkout.cashfree.verify');
        Route::get('/payment/cashfree/return', [CheckoutController::class, 'cashfreeReturn'])->name('checkout.cashfree.return');
        Route::get('/checkout/payment-status/{id}', [CheckoutController::class, 'paymentStatus'])->name('checkout.payment-status');

        Route::get('/my-orders/{order}', fn() => redirect(route('dashboard') . '#tab-3'))->name('user.order-detail');
        Route::post('/orders/{order}/cancel', [UserOrderController::class, 'cancel'])->middleware('throttle:10,1')->name('user.orders.cancel');
        Route::post('/orders/{order}/return', [UserOrderController::class, 'submitReturn'])->middleware('throttle:10,1')->name('user.orders.return');

    });

});

Route::post('/razorpay/webhook', [RazorpayWebhookController::class, 'handle'])->name('razorpay.webhook');
Route::post('/cashfree/webhook', [CashfreeWebhookController::class, 'handle'])->name('cashfree.webhook');


// Admin Routes list
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.post');
});
Route::get('/get-cities', [AdminSettingController::class, 'getCities'])->name('get-cities');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::middleware(['auth', 'admin.timeout'])->group(function () {

        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::resource('/profile-setting', ProfileSettingController::class);
        Route::post('/resetpassword', [ProfileSettingController::class, 'resetPassword'])->name('reset.password');

        Route::resource('brands', BrandController::class);

        // category routes
        Route::get('categories/import', [CategoryController::class, 'import'])->name('categories.import');
        Route::post('categories/import', [CategoryController::class, 'importStore'])->name('categories.import.store');
        Route::get('categories/import/sample', [CategoryController::class, 'downloadSample'])->name('categories.import.sample');
        Route::post('categories/upload-images', [CategoryController::class, 'uploadImagesZip'])->name('categories.images.upload');
        Route::get('categories/import/parent-reference', [CategoryController::class, 'downloadParentCategoryReference'])->name('categories.parent.reference');
        Route::resource('categories', CategoryController::class);

        // occasion routes
        Route::get('gifting-occasions/import', [GiftingOccasionController::class, 'import'])->name('gifting-occasions.import');
        Route::post('gifting-occasions/import', [GiftingOccasionController::class, 'importStore'])->name('gifting-occasions.import.store');
        Route::get('gifting-occasions/import/sample', [GiftingOccasionController::class, 'downloadSample'])->name('gifting-occasions.import.sample');
        Route::post('gifting-occasions/upload-images', [GiftingOccasionController::class, 'uploadImagesZip'])->name('gifting-occasions.images.upload');
        Route::resource('gifting-occasions', GiftingOccasionController::class);

        Route::controller(ProductImportController::class)->prefix('products')->name('products.')->group(function () {
            Route::get('import', 'index')->name('import');
            Route::get('import/sample', 'sample')->name('import.sample');
            Route::get('import/reference/{type}', 'reference')->name('reference');
            Route::post('import/images', 'uploadImages')->name('images.upload');
            Route::post('import', 'store')->name('import.store');
        });

        Route::get('products/subcategories/{category}', [ProductController::class, 'subcategories'])->name('products.subcategories');
        Route::get('products/category-attributes/{category}', [ProductController::class, 'categoryAttributes'])->name('products.category-attributes');
        Route::resource('products', ProductController::class)->names('products');

        Route::resource('customizations', CustomizationController::class);

        Route::resource('pages', DynamicPageController::class)->names('pages');

        Route::resource('faq-categories', FaqCategoryController::class)->except(['show']);
        Route::resource('faqs', FaqController::class)->names('faqs');

        Route::resource('blogs', BlogController::class)->names('blogs');

        Route::resource('affiliate-links', AffiliateLinkController::class)->except('show')->names('affiliate-links');

        Route::get('settings/countries', [CountryController::class, 'index'])->name('countries.index');
        Route::post('settings/countries', [CountryController::class, 'update'])->name('countries.update');
        Route::post('settings/countries/rates', [CountryController::class, 'refreshRates'])->name('countries.rates');

        Route::get('shipping-rates', [ShippingRateController::class, 'index'])->name('shipping-rates.index');
        Route::post('shipping-rates', [ShippingRateController::class, 'update'])->name('shipping-rates.update');

        Route::get('tax-classes', [TaxClassController::class, 'index'])->name('tax-classes.index');
        Route::post('tax-classes', [TaxClassController::class, 'update'])->name('tax-classes.update');
        Route::delete('tax-classes/{taxClass}', [TaxClassController::class, 'destroy'])->name('tax-classes.destroy');

        Route::get('bulk-enquiries/export', [BulkEnquiryController::class, 'export'])->name('bulk-enquiries.export');
        Route::delete('bulk-enquiries/bulk-delete', [BulkEnquiryController::class, 'bulkDelete'])->name('bulk-enquiries.bulk-delete');
        Route::get('bulk-enquiries', [BulkEnquiryController::class, 'index'])->name('bulk-enquiries.index');
        Route::get('bulk-enquiries/{bulkEnquiry}', [BulkEnquiryController::class, 'show'])->name('bulk-enquiries.show');
        Route::put('bulk-enquiries/{bulkEnquiry}', [BulkEnquiryController::class, 'update'])->name('bulk-enquiries.update');
        Route::delete('bulk-enquiries/{bulkEnquiry}', [BulkEnquiryController::class, 'destroy'])->name('bulk-enquiries.destroy');

        Route::get('contact-enquiries', [ContactEnquiryController::class, 'index'])->name('contact-enquiries.index');
        Route::get('contact-enquiries/export', [ContactEnquiryController::class, 'export'])->name('contact-enquiries.export');
        Route::delete('contact-enquiries/bulk-delete', [ContactEnquiryController::class, 'bulkDelete'])->name('contact-enquiries.bulk-delete');
        Route::get('contact-enquiries/{contact_enquiry}', [ContactEnquiryController::class, 'show'])->name('contact-enquiries.show');
        Route::delete('contact-enquiries/{contact_enquiry}', [ContactEnquiryController::class, 'destroy'])->name('contact-enquiries.destroy');

        Route::get('partner-applications', [PartnerApplicationController::class, 'index'])->name('partner-applications.index');
        Route::get('partner-applications/export', [PartnerApplicationController::class, 'export'])->name('partner-applications.export');
        Route::delete('partner-applications/bulk-delete', [PartnerApplicationController::class, 'bulkDelete'])->name('partner-applications.bulk-delete');
        Route::get('partner-applications/{partner_application}', [PartnerApplicationController::class, 'show'])->name('partner-applications.show');
        Route::delete('partner-applications/{partner_application}', [PartnerApplicationController::class, 'destroy'])->name('partner-applications.destroy');

        Route::resource('coupon-enquiries', CouponEnquiryController::class);
        Route::delete('coupon-enquiries/bulk-delete', [CouponEnquiryController::class, 'bulkDelete'])->name('coupon-enquiries.bulk-delete');
        Route::get('coupon-enquiries-export', [CouponEnquiryController::class, 'export'])->name('coupon-enquiries.export');

        Route::resource('quantity-deals', QuantityDealController::class)->except(['show']);

        Route::get('/logout', [LogoutController::class, 'logout']);

        Route::get('/home', [HomePageController::class, 'index'])->name('home.index');
        Route::resource('home-banners', HomeBannerController::class)->except(['show']);

        Route::get('home-story', [HomeStoryController::class, 'edit'])->name('home-story.edit');
        Route::put('home-story', [HomeStoryController::class, 'update'])->name('home-story.update');

        Route::get('home-sections/{key}', [HomeSectionController::class, 'edit'])
            ->where('key', 'craft|craft_feature|why|affiliate|recent|marketplace|reviews|reels|offers|newsletter')->name('home-sections.edit');
        Route::put('home-sections/{key}', [HomeSectionController::class, 'update'])
            ->where('key', 'craft|craft_feature|why|affiliate|recent|marketplace|reviews|reels|offers|newsletter')->name('home-sections.update');

        Route::controller(HomeCardController::class)
            ->prefix('home-cards/{section}')
            ->where(['section' => 'craft|why|marketplace|reel|offer|promise'])
            ->name('home-cards.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{card}/edit', 'edit')->name('edit');
                Route::put('{card}', 'update')->name('update');
                Route::delete('{card}', 'destroy')->name('destroy');
            });

        Route::prefix('about-page')->name('about.')->controller(AboutPageController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('sections/{key}', 'edit')->name('edit');
            Route::put('sections/{key}', 'update')->name('update');
            Route::get('sections/{key}/items', 'items')->name('items');
            Route::post('sections/{key}/items', 'itemStore')->name('items.store');
            Route::put('items/{item}', 'itemUpdate')->name('items.update');
            Route::delete('items/{item}', 'itemDestroy')->name('items.destroy');
        });

        Route::get('certifications', [CertificationController::class, 'index'])->name('certifications.index');
        Route::post('certifications', [CertificationController::class, 'store'])->name('certifications.store');
        Route::put('certifications/{certification}', [CertificationController::class, 'update'])->name('certifications.update');
        Route::delete('certifications/{certification}', [CertificationController::class, 'destroy'])->name('certifications.destroy');

        Route::resource('page-banners', PageBannerController::class)->only(['index', 'edit', 'update'])->names('page-banners');

        Route::resource('product-deals', ProductDealController::class)->except(['show']);

        Route::get('/seo', [SeoController::class, 'index'])->name('seo.index');
        Route::put('/seo/{id}', [SeoController::class, 'update'])->name('seo.update');

        Route::resource('collections', CollectionController::class);

        Route::resource('attributes', AttributeController::class);
        Route::resource('attribute-values', AttributeValueController::class);

        Route::resource('category-attributes', CategoryAttributeController::class);

        Route::resource('announcements', AnnouncementController::class);

        Route::post('coupons/{coupon}/share', [CouponController::class, 'share'])->name('coupons.share');
        Route::resource('coupons', CouponController::class);


        Route::get('orders/print-labels', [OrderController::class, 'printLabels'])->name('orders.print-labels');
        Route::post('orders/preview-labels', [OrderController::class, 'previewLabels'])->name('orders.preview-labels');
        Route::post('orders/generate-labels', [OrderController::class, 'generateLabels'])->name('orders.generate-labels');

        // Orders routes
        Route::get('orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/export', [OrderController::class, 'export'])->name('orders.export');
        Route::get('orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.updateStatus');
        Route::get('orders/{order}/invoice', [OrderController::class, 'invoice'])->name('orders.invoice');
        Route::get('orders/{order}/invoice/download', [OrderController::class, 'invoiceDownload'])->name('orders.invoice.download');
        Route::post('orders/{order}/generate-invoice', [OrderController::class, 'generateInvoice'])->name('orders.generate-invoice');
        Route::post('orders/{order}/update-payment', [OrderController::class, 'updatePayment'])->name('orders.update-payment');
        Route::post('orders/{order}/mark-ndr', [NdrController::class, 'markNdr'])->name('orders.mark-ndr');

        // Credit Notes (keyed by completed RefundTransaction id)
        Route::get('credit-notes/{refund}', [CreditNoteController::class, 'show'])->name('credit-notes.show');
        Route::get('credit-notes/{refund}/download', [CreditNoteController::class, 'download'])->name('credit-notes.download');

        // Payments routes
        Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('payments/export', [PaymentController::class, 'export'])->name('payments.export');

        // Customer Address Book
        Route::get('customers/addresses', [CustomerAddressController::class, 'index'])->name('customers.addresses.index');
        Route::delete('customers/addresses/{address}', [CustomerAddressController::class, 'destroy'])->name('customers.addresses.destroy');
        Route::get('customers/addresses/export', [CustomerAddressController::class, 'export'])->name('customers.addresses.export');

        // Customers routes
        Route::get('customers/customer-wishlist', [CustomerWishlistController::class, 'index'])->name('customers.customer-wishlist');
        Route::get('customers/{customer}/wishlist-detail', [CustomerWishlistController::class, 'show'])
            ->name('customers.customer-wishlist-detail');
        Route::delete('customers/{customer}/wishlist/clear', [CustomerWishlistController::class, 'clearWishlist'])
            ->name('customers.wishlist.clear');
        Route::delete('/wishlist/{wishlistId}', [\App\Http\Controllers\Admin\CustomerWishlistController::class, 'removeItem']);


        Route::get('customers', [CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy');
        Route::get('customers/export', [CustomerController::class, 'export'])->name('customers.export');

        Route::get('stored-carts', [StoredCartController::class, 'index'])->name('stored-carts.index');
        Route::delete('stored-carts/{cart}', [StoredCartController::class, 'destroy'])->name('stored-carts.destroy');
        Route::get('stored-carts/export', [StoredCartController::class, 'export'])->name('stored-carts.export');
        Route::get('stored-carts/{cart}', [StoredCartController::class, 'show'])->whereNumber('cart')->name('stored-carts.show');

        Route::resource('return-reasons', ReturnReasonController::class)->names('return-reasons');

        Route::get('cancelled-refunds', [CancelledRefundController::class, 'index'])->name('cancelled-refunds.index');
        Route::post('cancelled-refunds/{order}/refund', [CancelledRefundController::class, 'refund'])->name('cancelled-refunds.refund');

        Route::get('cancelled-invoices', [CancelledInvoiceController::class, 'index'])->name('cancelled-invoices.index');

        Route::get('order-returns', [OrderReturnController::class, 'index'])->name('order-returns.index');
        Route::get('order-returns/export', [OrderReturnController::class, 'export'])->name('order-returns.export');
        Route::get('order-returns/{orderReturn}', [OrderReturnController::class, 'show'])->name('order-returns.show');
        Route::patch('order-returns/{orderReturn}/approve', [OrderReturnController::class, 'approve'])->name('order-returns.approve');
        Route::patch('order-returns/{orderReturn}/reject', [OrderReturnController::class, 'reject'])->name('order-returns.reject');
        Route::post('order-returns/{orderReturn}/refund', [OrderReturnController::class, 'refund'])->name('order-returns.refund');
        Route::patch('order-returns/{orderReturn}/mark-refund-failed', [OrderReturnController::class, 'markRefundFailed'])->name('order-returns.mark-refund-failed');

        Route::get('refunds', [RefundController::class, 'index'])->name('refunds.index');
        Route::get('refunds/export', [RefundController::class, 'export'])->name('refunds.export');


        Route::prefix('ndr')->name('ndr.')->group(function () {
            Route::get('/', [NdrController::class, 'index'])->name('index');
            Route::get('/export', [NdrController::class, 'export'])->name('export');
            Route::get('/{ndr}', [NdrController::class, 'show'])->name('show');
            Route::patch('/{ndr}/reattempt', [NdrController::class, 'reattempt'])->name('reattempt');
            Route::patch('/{ndr}/mark-delivered', [NdrController::class, 'markDelivered'])->name('mark-delivered');
            Route::patch('/{ndr}/mark-rto', [NdrController::class, 'markRto'])->name('mark-rto');
            Route::patch('/{ndr}/cancel', [NdrController::class, 'cancel'])->name('cancel');
        });


        // Stock Management routes
        Route::get('stock', [StockManagementController::class, 'index'])->name('stock.index');
        Route::get('stock/export', [StockManagementController::class, 'export'])->name('stock.export');
        Route::post('stock/bulk-update', [StockManagementController::class, 'bulkUpdate'])->name('stock.bulk-update');
        Route::post('stock/add-entry', [StockManagementController::class, 'addStockEntry'])->name('stock.add-entry');
        Route::post('stock/{product}/update', [StockManagementController::class, 'updateStock'])->name('stock.update');
        Route::post('stock/{product}/restock', [StockManagementController::class, 'restock'])->name('stock.restock');
        Route::get('stock/{product}/history', [StockManagementController::class, 'history'])->name('stock.history');
        Route::get('stock/bulk-update/template', [StockManagementController::class, 'downloadTemplate'])->name('stock.bulk-update.template');
        Route::post('stock/variant/{variant}/update', [StockManagementController::class, 'updateVariantStock'])->name('stock.variant.update');
        Route::post('stock/variant/{variant}/restock', [StockManagementController::class, 'restockVariant'])->name('stock.variant.restock');
        Route::get('stock/variant/{variant}/history', [StockManagementController::class, 'historyVariant'])->name('stock.variant.history');
        Route::get('stock/alerts', [StockAlertsController::class, 'index'])->name('stock.alerts');
        Route::post('stock/alerts/{product}/restock', [StockAlertsController::class, 'restock'])->name('stock.alerts.restock');
        Route::post('stock/alerts/settings/thresholds', [StockAlertsController::class, 'updateThresholds'])->name('stock.alerts.thresholds');
        Route::post('stock/alerts/settings/notifications', [StockAlertsController::class, 'updateNotifications'])->name('stock.alerts.notifications');
        Route::get('stock/alerts/export', [StockAlertsController::class, 'export'])->name('stock.alerts.export');
        Route::post('stock/alerts/restock-all-critical', [StockAlertsController::class, 'restockAllCritical'])->name('stock.alerts.restock.all');
        Route::post('stock/alerts/variant/{variant}/restock', [StockAlertsController::class, 'restockVariant'])->name('stock.alerts.variant.restock');

        Route::get('/reviews', [App\Http\Controllers\Admin\ProductReviewController::class, 'index'])->name('reviews.index');
        Route::get('/reviews/{review}', [App\Http\Controllers\Admin\ProductReviewController::class, 'show'])->name('reviews.show');
        Route::patch('/reviews/{review}/approve', [App\Http\Controllers\Admin\ProductReviewController::class, 'approve'])->name('reviews.approve');
        Route::patch('/reviews/{review}/reject', [App\Http\Controllers\Admin\ProductReviewController::class, 'reject'])->name('reviews.reject');
        Route::delete('/reviews/{review}', [App\Http\Controllers\Admin\ProductReviewController::class, 'destroy'])->name('reviews.destroy');
        Route::get('/reviews/export/csv', [App\Http\Controllers\Admin\ProductReviewController::class, 'export'])->name('reviews.export');

        // Admin Settings routes
        Route::get('/admin-setting', [AdminSettingController::class, 'index'])->name('admin-setting.index');
        Route::post('/invoice-settings', [AdminSettingController::class, 'invoiceSettingStore'])->name('invoice-settings.store');
        Route::post('/smtp-settings/store', [AdminSettingController::class, 'smtpSettingStore'])->name('smtp-settings.store');
        Route::post('/payment-settings/store', [AdminSettingController::class, 'paymentSettingStore'])->name('payment-settings.store');
        Route::post('/settings/general', [AdminSettingController::class, 'generalSettingStore'])->name('settings.general.store');
        Route::post('/settings/courier/store', [AdminSettingController::class, 'courierStore'])->name('couriers.store');
        Route::delete('/settings/courier/{courier}', [AdminSettingController::class, 'courierDelete'])->name('couriers.delete');
        Route::post('admin-setting/google-setting', [AdminSettingController::class, 'googleSettingStore'])->name('admin-setting.google-setting');
        Route::post('/admin-setting/shipping', [AdminSettingController::class, 'shippingSettingStore'])->name('admin-setting.shipping.store');

        Route::get('/security/system-logs', [SystemLogController::class, 'index'])->name('security.system-logs');

        Route::get('/settings/email-templates', [EmailTemplateController::class, 'index'])->name('settings.email-templates.index');
        Route::post('settings/email-templates/test', [EmailTemplateController::class, 'sendTest'])->name('settings.email-templates.test');
        Route::post('settings/email-templates/{eventKey}', [EmailTemplateController::class, 'save'])->name('settings.email-templates.save');

        Route::prefix('notifications')->name('notifications.')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('index');
            Route::post('/read-all', [NotificationController::class, 'markAllRead'])->name('read-all');
            Route::delete('/clear-read', [NotificationController::class, 'clearRead'])->name('clear-read');
            Route::post('/{notification}/read', [NotificationController::class, 'markRead'])->name('read');
            Route::delete('/{notification}', [NotificationController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('redirect-settings')->name('redirect-settings.')->group(function () {
            Route::get('/', [RedirectController::class, 'index'])->name('index');
            Route::post('/', [RedirectController::class, 'store'])->name('store');
            Route::put('/{redirect}', [RedirectController::class, 'update'])->name('update');
            Route::delete('/{redirect}', [RedirectController::class, 'destroy'])->name('destroy');
            Route::post('/bulk-delete', [RedirectController::class, 'bulkDestroy'])->name('bulk-delete');
            Route::post('/bulk-toggle', [RedirectController::class, 'bulkToggle'])->name('bulk-toggle');
            Route::post('/{redirect}/toggle', [RedirectController::class, 'toggleStatus'])->name('toggle');
            Route::get('/export', [RedirectController::class, 'exportCsv'])->name('export');
            Route::get('/template', [RedirectController::class, 'downloadTemplate'])->name('template');
            Route::post('/import', [RedirectController::class, 'importCsv'])->name('import');
        });


        // Reports routes
        Route::get('/reports/sales', [SalesReportController::class, 'index'])->name('reports.sales');
        Route::get('/reports/sales/export', [SalesReportController::class, 'export'])->name('reports.sales.export');
        Route::get('/reports/products', [ProductReportController::class, 'index'])->name('reports.products');
        Route::get('reports/products/export/csv', [ProductReportController::class, 'exportCsv'])->name('reports.products.export.csv');
        Route::get('reports/products/export/pdf', [ProductReportController::class, 'exportPdf'])->name('reports.products.export.pdf');
        Route::get('reports/customers', [CustomerReportController::class, 'index'])->name('reports.customers');
        Route::get('reports/customers/export/excel', [CustomerReportController::class, 'exportExcel'])->name('reports.customers.export.excel');
        Route::get('reports/customers/export/pdf', [CustomerReportController::class, 'exportPdf'])->name('reports.customers.export.pdf');
        Route::get('/reports/order-reports', [OrderReportController::class, 'index'])->name('reports.order-reports');
        Route::get('/reports/order-reports/export-excel', [OrderReportController::class, 'exportExcel'])->name('reports.order-reports.export-excel');
        Route::get('/reports/order-reports/export-pdf', [OrderReportController::class, 'exportPdf'])->name('reports.order-reports.export-pdf');
        Route::get('/reports/coupon-reports', [CouponReportController::class, 'index'])->name('reports.coupon-reports');
        Route::get('/reports/coupon-reports/export', [CouponReportController::class, 'export'])->name('reports.coupon-reports.export');
        Route::get('/reports/tax-reports', [TaxReportController::class, 'index'])->name('reports.tax-reports');
        Route::get('/reports/tax-reports/export-csv', [TaxReportController::class, 'exportCsv'])->name('reports.tax-reports.export-csv');
        Route::get('reports/tax-reports/export-credit-notes-csv', [TaxReportController::class, 'exportCreditNotesCsv'])->name('reports.tax-reports.export-credit-notes-csv');
        Route::get('reports/ndr', [NdrReportController::class, 'index'])->name('reports.ndr');
        Route::get('reports/ndr/export', [NdrReportController::class, 'export'])->name('reports.ndr.export');

    });
});


// ══════════════════════════════════════════════════
// FALLBACK ROUTE — must be the very last route registered.
// Only runs when NOTHING above matched (i.e. a genuine 404).
// Checks the redirects table before giving up with a real 404/410.
// ══════════════════════════════════════════════════
Route::fallback(function () {
    $path = '/' . ltrim(request()->path(), '/');

    $redirect = \App\Models\Redirect::active()->where('from_url', $path)->first();

    if ($redirect) {
        $redirect->increment('hits');

        if ($redirect->type === '410') {
            abort(410);
        }

        return redirect($redirect->to_url, (int) $redirect->type);
    }

    abort(404);
});
