<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->json('permissions');
            $t->timestamps();
        });
        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained()->restrictOnDelete();
            $t->boolean('active')->default(true);
            $t->text('app_authentication_secret')->nullable();
            $t->text('app_authentication_recovery_codes')->nullable();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('key')->unique();
            $t->json('value');
            $t->timestamps();
        });
        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('seed_key')->nullable()->unique();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('type')->index();
            $t->unsignedInteger('price')->default(0);
            $t->text('description')->nullable();
            $t->json('benefits')->nullable();
            $t->json('requirements')->nullable();
            $t->unsignedSmallInteger('max_posters');
            $t->unsignedSmallInteger('publication_count');
            $t->boolean('allow_schedule_request')->default(false);
            $t->boolean('requires_verification')->default(true);
            $t->boolean('includes_insight')->default(false);
            $t->unsignedSmallInteger('insight_due_hours')->default(48);
            $t->unsignedSmallInteger('max_insight_files')->default(5);
            $t->string('tax_mode')->default('inherit');
            $t->string('tax_name')->nullable();
            $t->unsignedSmallInteger('tax_bps')->default(0);
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(false);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
        foreach (['vouchers', 'promotions'] as $table) {
            Schema::create($table, function (Blueprint $t) use ($table) {
                $t->id();
                $t->string('name');
                $t->string('type');
                $t->unsignedInteger('value');
                $t->unsignedInteger('max_discount')->nullable();
                $t->unsignedInteger('minimum_purchase')->default(0);
                $t->unsignedSmallInteger('minimum_quantity')->default(1);
                $t->unsignedInteger('usage_limit')->nullable();
                $t->unsignedInteger('usage_limit_per_customer')->nullable();
                $t->timestamp('starts_at')->nullable();
                $t->timestamp('expires_at')->nullable();
                $t->boolean('is_active')->default(false);
                $t->boolean('is_public')->default(false);
                $t->json('eligible_packages')->nullable();
                if ($table === 'vouchers') {
                    $t->string('code')->unique();
                    $t->string('eligible_email')->nullable();
                    $t->string('eligible_whatsapp')->nullable();
                } else {
                    $t->text('description')->nullable();
                    $t->string('label')->nullable();
                    $t->string('banner')->nullable();
                    $t->unsignedSmallInteger('priority')->default(0);
                    $t->boolean('allow_voucher')->default(false);
                    $t->boolean('allow_stacking')->default(false);
                    $t->boolean('new_customers_only')->default(false);
                    $t->json('bundle')->nullable();
                }
                $t->timestamps();
            });
        }
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('email')->unique();
            $t->string('name');
            $t->string('whatsapp')->index();
            $t->timestamps();
        });
        Schema::create('sequences', function (Blueprint $t) {
            $t->string('name')->primary();
            $t->unsignedBigInteger('value')->default(0);
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('code')->unique();
            $t->uuid('checkout_key')->unique();
            $t->string('checkout_fingerprint', 64);
            $t->unsignedInteger('access_version')->default(1);
            $t->string('type')->index();
            $t->string('status')->index();
            $t->string('payment_status')->index();
            $t->json('customer_snapshot');
            $t->json('totals');
            $t->json('voucher_snapshot')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('package_id')->constrained()->restrictOnDelete();
            $t->json('package_snapshot');
            $t->string('event_name');
            $t->date('event_date')->nullable();
            $t->text('event_notes')->nullable();
            $t->json('pricing');
            $t->string('verification_status')->index();
            $t->json('verification_data')->nullable();
            $t->string('material_status')->index();
            $t->text('caption')->nullable();
            $t->text('customer_notes')->nullable();
            $t->text('review_notes')->nullable();
            $t->string('status')->index();
            $t->timestamps();
        });
        Schema::create('publications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('sequence');
            $t->unique(['order_item_id', 'sequence']);
            $t->timestamp('requested_at')->nullable();
            $t->timestamp('scheduled_at')->nullable();
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamp('insight_due_at')->nullable()->index();
            $t->string('status');
            $t->index(['status', 'scheduled_at']);
            $t->string('insight_status')->index();
            $t->string('instagram_url')->nullable();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $t->text('admin_notes')->nullable();
            $t->text('request_notes')->nullable();
            $t->timestamps();
        });
        Schema::create('publication_insights', function (Blueprint $t) {
            $t->id();
            $t->foreignId('publication_id')->constrained()->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->date('captured_on');
            $t->json('metrics')->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('released_at')->nullable();
            $t->timestamps();
        });
        Schema::create('media_files', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $t->foreignId('publication_insight_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('path')->unique();
            $t->string('preview_path')->nullable();
            $t->string('name');
            $t->unsignedInteger('position')->default(0);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('payment_attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->uuid('reference')->unique();
            $t->string('request_id')->nullable()->unique();
            $t->string('payment_id')->nullable()->unique();
            $t->string('status')->index();
            $t->string('channel');
            $t->string('mode');
            $t->unsignedInteger('amount');
            $t->string('currency', 3)->default('IDR');
            $t->text('actions')->nullable();
            $t->timestamps();
        });
        Schema::create('refunds', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payment_attempt_id')->constrained()->restrictOnDelete();
            $t->uuid('reference')->unique();
            $t->string('provider_id')->nullable()->unique();
            $t->unsignedInteger('amount');
            $t->string('status')->index();
            $t->timestamps();
        });
        Schema::create('webhook_logs', function (Blueprint $t) {
            $t->id();
            $t->string('fingerprint')->unique();
            $t->string('event');
            $t->string('reference')->nullable();
            $t->timestamps();
        });
        Schema::create('discount_usages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->constrained()->restrictOnDelete();
            $t->string('kind');
            $t->unsignedBigInteger('discount_id');
            $t->string('status');
            $t->unsignedInteger('amount');
            $t->unique(['order_id', 'kind', 'discount_id']);
            $t->index(['kind', 'discount_id', 'status', 'customer_id']);
            $t->timestamps();
        });
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->unique()->constrained()->restrictOnDelete();
            $t->string('number')->unique();
            $t->string('status')->index();
            $t->json('issuer');
            $t->timestamps();
        });
        Schema::create('order_access_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->string('hash', 64)->unique();
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });
        Schema::create('activity_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('action')->index();
            $t->json('context')->nullable();
            $t->timestamps();
        });
        Schema::create('notification_logs', function (Blueprint $t) {
            $t->id();
            $t->string('event');
            $t->string('recipient');
            $t->string('dedupe_key')->unique();
            $t->string('status')->index();
            $t->timestamps();
        });
        Schema::create('content_entries', function (Blueprint $t) {
            $t->id();
            $t->string('seed_key')->nullable()->unique();
            $t->string('kind');
            $t->string('slug');
            $t->unique(['kind', 'slug']);
            $t->string('title');
            $t->string('category')->nullable();
            $t->text('body')->nullable();
            $t->string('image')->nullable();
            $t->string('url')->nullable();
            $t->boolean('published')->default(false);
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['content_entries', 'notification_logs', 'activity_logs', 'order_access_tokens', 'invoices', 'discount_usages', 'webhook_logs', 'refunds', 'payment_attempts', 'media_files', 'publication_insights', 'publications', 'order_items', 'orders', 'sequences', 'customers', 'promotions', 'vouchers', 'packages', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->dropColumn(['active', 'app_authentication_secret', 'app_authentication_recovery_codes']);
        });
        Schema::dropIfExists('roles');
    }
};
