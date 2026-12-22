<?php
use App\Controllers\{ShopController, CartController, CheckoutController, AuthController, AccountController, ApiController};
use App\Controllers\Admin as A;
use App\Core\AdminAuth;

/** @var App\Core\Router $router */

// ---------------- Storefront ----------------
$router->get('/', [ShopController::class, 'home']);
$router->get('/shop', [ShopController::class, 'catalog']);
$router->get('/category/{slug}', [ShopController::class, 'catalog']);
$router->get('/product/{slug}', [ShopController::class, 'product']);
$router->post('/product/{slug}/review', [ShopController::class, 'review']);
$router->get('/search/suggest', [ShopController::class, 'suggest']);
$router->get('/rates', [ShopController::class, 'rates']);
$router->get('/page/{slug}', [ShopController::class, 'page']);
$router->get('/contact', [ShopController::class, 'contactForm']);
$router->post('/contact', [ShopController::class, 'contactSend']);
$router->get('/lang/{code}', [ShopController::class, 'setLang']);
$router->get('/currency/{code}', [ShopController::class, 'setCurrency']);
$router->get('/offline', [ShopController::class, 'offline']);

$router->get('/cart', [CartController::class, 'show']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove/{id:\d+}', [CartController::class, 'remove']);
$router->post('/cart/coupon', [CartController::class, 'coupon']);

$router->get('/checkout', [CheckoutController::class, 'show']);
$router->post('/checkout', [CheckoutController::class, 'place']);
$router->get('/order/success/{number}', [CheckoutController::class, 'success']);

$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->post('/logout', [AuthController::class, 'logout']);
$router->get('/forgot-password', [AuthController::class, 'forgotForm']);
$router->post('/forgot-password', [AuthController::class, 'forgot']);
$router->get('/reset-password/{token}', [AuthController::class, 'resetForm']);
$router->post('/reset-password/{token}', [AuthController::class, 'reset']);

$router->get('/account', [AccountController::class, 'index']);
$router->get('/account/profile', [AccountController::class, 'profile']);
$router->post('/account/profile', [AccountController::class, 'updateProfile']);
$router->post('/account/password', [AccountController::class, 'updatePassword']);
$router->get('/account/orders', [AccountController::class, 'orders']);
$router->get('/account/orders/{number}', [AccountController::class, 'order']);
$router->post('/account/orders/{number}/cancel', [AccountController::class, 'cancelOrder']);
$router->get('/account/addresses', [AccountController::class, 'addresses']);
$router->post('/account/addresses', [AccountController::class, 'addAddress']);
$router->post('/account/addresses/{id:\d+}/delete', [AccountController::class, 'deleteAddress']);
$router->post('/account/addresses/{id:\d+}/default', [AccountController::class, 'defaultAddress']);
$router->get('/account/wishlist', [AccountController::class, 'wishlist']);
$router->post('/wishlist/toggle', [AccountController::class, 'toggleWishlist']);

// ---------------- JSON API (for the future mobile app) ----------------
$router->get('/api/v1/products', [ApiController::class, 'products']);
$router->get('/api/v1/products/{slug}', [ApiController::class, 'productShow']);
$router->get('/api/v1/categories', [ApiController::class, 'categories']);
$router->get('/api/v1/rates', [ShopController::class, 'ratesJson']);
$router->post('/api/v1/auth/login', [ApiController::class, 'login']);
$router->get('/api/v1/me', [ApiController::class, 'me']);
$router->get('/api/v1/orders', [ApiController::class, 'orders']);

// ---------------- Hidden back-office ----------------
// The prefix is a secret stored in the database (settings.admin_path); it is never linked from the storefront.
$p = AdminAuth::prefix();
$router->get($p, [A\AuthController::class, 'root']);
$router->get("$p/login", [A\AuthController::class, 'loginForm']);
$router->post("$p/login", [A\AuthController::class, 'login']);
$router->post("$p/logout", [A\AuthController::class, 'logout']);
$router->get("$p/dashboard", [A\DashboardController::class, 'index']);

$router->get("$p/products", [A\CatalogController::class, 'products']);
$router->get("$p/products/new", [A\CatalogController::class, 'productForm']);
$router->get("$p/products/{id:\d+}/edit", [A\CatalogController::class, 'productForm']);
$router->post("$p/products/save", [A\CatalogController::class, 'productSave']);
$router->post("$p/products/{id:\d+}/delete", [A\CatalogController::class, 'productDelete']);
$router->post("$p/products/image/{id:\d+}/delete", [A\CatalogController::class, 'imageDelete']);
$router->post("$p/products/image/{id:\d+}/primary", [A\CatalogController::class, 'imagePrimary']);
$router->get("$p/categories", [A\CatalogController::class, 'categories']);
$router->post("$p/categories/save", [A\CatalogController::class, 'categorySave']);
$router->post("$p/categories/{id:\d+}/delete", [A\CatalogController::class, 'categoryDelete']);

$router->get("$p/orders", [A\SalesController::class, 'orders']);
$router->get("$p/orders/{id:\d+}", [A\SalesController::class, 'orderShow']);
$router->post("$p/orders/{id:\d+}/status", [A\SalesController::class, 'orderStatus']);
$router->post("$p/orders/{id:\d+}/payment", [A\SalesController::class, 'orderPayment']);
$router->get("$p/customers", [A\SalesController::class, 'customers']);
$router->get("$p/customers/{id:\d+}", [A\SalesController::class, 'customerShow']);
$router->post("$p/customers/{id:\d+}/toggle", [A\SalesController::class, 'customerToggle']);
$router->get("$p/coupons", [A\SalesController::class, 'coupons']);
$router->post("$p/coupons/save", [A\SalesController::class, 'couponSave']);
$router->post("$p/coupons/{id:\d+}/delete", [A\SalesController::class, 'couponDelete']);

$router->get("$p/reviews", [A\ContentController::class, 'reviews']);
$router->post("$p/reviews/{id:\d+}/{action:[a-z]+}", [A\ContentController::class, 'reviewAction']);
$router->get("$p/messages", [A\ContentController::class, 'messages']);
$router->post("$p/messages/{id:\d+}/{action:[a-z]+}", [A\ContentController::class, 'messageAction']);
$router->get("$p/logs", [A\ContentController::class, 'logs']);

$router->get("$p/admins", [A\AdminUserController::class, 'index']);
$router->get("$p/admins/new", [A\AdminUserController::class, 'form']);
$router->get("$p/admins/{id:\d+}/edit", [A\AdminUserController::class, 'form']);
$router->post("$p/admins/save", [A\AdminUserController::class, 'save']);
$router->post("$p/admins/{id:\d+}/toggle", [A\AdminUserController::class, 'toggle']);
$router->post("$p/admins/{id:\d+}/delete", [A\AdminUserController::class, 'delete']);
$router->get("$p/profile", [A\AdminUserController::class, 'profile']);
$router->post("$p/profile", [A\AdminUserController::class, 'profileSave']);

$router->get("$p/settings", [A\SettingsController::class, 'settings']);
$router->post("$p/settings", [A\SettingsController::class, 'settingsSave']);
$router->get("$p/rates", [A\SettingsController::class, 'rates']);
$router->post("$p/rates", [A\SettingsController::class, 'ratesSave']);
$router->post("$p/rates/refresh", [A\SettingsController::class, 'ratesRefresh']);
$router->get("$p/shipping", [A\SettingsController::class, 'shipping']);
$router->post("$p/shipping", [A\SettingsController::class, 'shippingSave']);
