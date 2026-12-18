<?php

use App\Filament\Pages\Reports;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/', [StorefrontController::class, 'home'])->name('home');
Route::get('/packages', [StorefrontController::class, 'catalog'])->name('packages');
Route::get('/packages/{package:slug}', [StorefrontController::class, 'package'])->name('packages.show');
Route::get('/packages/{package:slug}/apply', [StorefrontController::class, 'application'])->name('packages.apply');
Route::get('/cart', [StorefrontController::class, 'checkout'])->name('cart');
Route::get('/checkout', [StorefrontController::class, 'checkout'])->name('checkout');
Route::post('/checkout', [StorefrontController::class, 'place'])->middleware('throttle:12,1')->name('checkout.place');
Route::post('/quote', [StorefrontController::class, 'quote'])->middleware('throttle:90,1')->name('checkout.quote');
Route::view('/track', 'site.track')->name('track');
Route::post('/track', [StorefrontController::class, 'track'])->middleware('throttle:5,10')->name('track.send');
Route::match(['get', 'post'], '/access/{token}', [StorefrontController::class, 'access'])->middleware('throttle:12,1')->name('order.access');
Route::prefix('/akun')->name('customer.')->controller(CustomerPortalController::class)->group(function () {
    Route::get('/', 'show')->name('account');
    Route::post('/tautan', 'send')->middleware('throttle:5,10')->name('send');
    Route::match(['get', 'post'], '/masuk/{token}', 'login')->where('token', '[A-Za-z0-9]{64}')->middleware('throttle:12,1')->name('login');
    Route::post('/keluar', 'logout')->name('logout');
});

Route::view('/contact', 'site.contact')->name('contact');
Route::get('/panduan', [StorefrontController::class, 'help'])->name('help');
Route::get('/panduan/{slug}', [StorefrontController::class, 'article'])->name('help.show');
Route::get('/terms', [StorefrontController::class, 'policy'])->name('terms');
Route::get('/privacy', [StorefrontController::class, 'policy'])->name('privacy');
Route::get('/sitemap.xml', [StorefrontController::class, 'sitemap'])->name('sitemap');

Route::redirect('/orders/{code}', '/track')->where('code', 'ILB-[A-Za-z0-9-]+');
Route::prefix('/orders/{order:portal_key}')->name('orders.')->controller(OrderController::class)->group(function () {
    Route::get('/', 'show')->name('show');
    Route::get('/status', 'status')->middleware('throttle:20,1,order-status')->name('status');
    Route::post('/pay', 'pay')->middleware('throttle:8,1,order-pay')->name('pay');
    Route::get('/qr', 'qr')->name('qr');
    Route::get('/invoice', 'invoice')->name('invoice');
    Route::get('/file/{file}', 'customerFile')->name('file');
    Route::get('/materials', 'show')->name('materials');
    Route::get('/publications', 'show')->name('publications');
    Route::get('/insights', 'show')->name('insights');
    Route::prefix('/items/{item}')->group(function () {
        Route::post('/content-mode', 'contentMode')->name('content-mode');
        Route::post('/draft', 'draft')->middleware('throttle:60,1')->name('draft');
        Route::post('/submit', 'submit')->name('submit');
        Route::post('/poster', 'upload')->middleware('throttle:30,1')->name('upload');
        Route::delete('/poster/{file}', 'delete')->name('delete');
        Route::post('/sort', 'sort')->name('sort');
        Route::post('/duplicate', 'duplicate')->middleware('throttle:10,1')->name('duplicate');
        Route::get('/posters.zip', 'customerZip')->middleware('throttle:10,1')->name('zip');
        foreach (['method', 'slides', 'sender', 'sent'] as $operation) {
            Route::post('/slots/{publication}/'.$operation, 'instagram')->middleware('throttle:90,1')->name('slot.'.$operation);
        }
        Route::post('/slots/{publication}/materials', 'publicationMaterials')->middleware('throttle:60,1')->name('slot.materials');
        Route::post('/slots/{publication}', 'schedule')->name('slot.save');
        Route::post('/slots/{publication}/availability', 'schedule')->middleware('throttle:40,1')->name('slot.check');
    });
});

Route::post('/webhooks/midtrans/{mode}', [OrderController::class, 'midtransWebhook'])->whereIn('mode', ['test', 'live'])->name('webhooks.midtrans');
Route::post('/webhooks/xendit/{mode}', [OrderController::class, 'webhook'])->whereIn('mode', ['test', 'live'])->name('webhooks.xendit');
Route::middleware(['auth', 'auth.session', 'admin.active'])->prefix('admin/secure')->controller(OrderController::class)->group(function () {
    Route::get('/files/{file}', 'adminFile')->name('admin.file');
    Route::get('/items/{item}/posters.zip', 'adminZip')->name('admin.zip');
    Route::get('/invoice-template', 'invoiceTemplate')->name('admin.invoice-template');
    Route::get('/invoices/{order:code}', 'invoice')->name('admin.invoice');
});

Route::get('/admin/secure/reports.csv', [Reports::class, 'download'])
    ->middleware(['auth', 'auth.session', 'admin.active'])->name('admin.reports.csv');
