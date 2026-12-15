<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Customers sign in with their mobile only; email and password stay for admins.
        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
            $table->string('password')->nullable()->change();
            $table->string('name')->nullable()->change();
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_fa');
            $table->string('country_fa')->nullable();
            $table->string('logo')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_fa');
            $table->string('metal', 10);                       // silver, gold
            $table->foreignId('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('weight_grams', 12, 3);
            $table->decimal('purity', 6, 1);                   // 999.9, 995, 750 …
            $table->string('make', 10);                        // cast, minted, shot
            $table->decimal('wage_pct', 7, 4)->default(0);     // m: making charge, 0.03 = 3%
            $table->unsignedBigInteger('fixed_fee')->default(0); // F: packaging etc., toman
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_sample')->default(false);      // placeholder until the real catalogue is entered
            $table->string('badge_fa')->nullable();
            $table->text('description')->nullable();
            $table->json('specs')->nullable();
            $table->json('images')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->index(['is_active', 'metal']);
        });

        // A customer's cart priced and frozen for a few minutes while they pay.
        Schema::create('price_locks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->json('items');
            $table->unsignedBigInteger('total');
            $table->timestampTz('expires_at');
            $table->timestampTz('used_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->uuid('price_lock_id')->nullable();
            $table->string('status', 20)->default('pending_payment');
            $table->unsignedBigInteger('total');
            $table->string('delivery_method', 10);              // pickup, post
            $table->string('recipient_name');
            $table->string('recipient_mobile', 15);
            $table->string('national_code', 10);
            $table->text('address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('note', 500)->nullable();
            $table->timestampTz('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        // The price at the moment of purchase is kept for ever, with the reference 999.9 rate.
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name_fa');
            $table->unsignedInteger('quantity');
            $table->decimal('weight_grams', 12, 3);
            $table->decimal('purity', 6, 1);
            $table->string('base_slug');
            $table->unsignedBigInteger('base_rate');           // rate per gram of the base instrument
            $table->unsignedBigInteger('reference_999_rate')->nullable(); // silver 999.9 / gold 24 at purchase
            $table->decimal('wage_pct', 7, 4);
            $table->unsignedBigInteger('fixed_fee');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedBigInteger('line_total');
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 20);
            $table->unsignedBigInteger('amount');
            $table->string('transaction_id')->nullable()->index(); // gateway authority / trackId
            $table->string('reference_id')->nullable();            // کد پیگیری shown to the customer
            $table->string('card_pan')->nullable();
            $table->string('status', 10)->default('pending');      // pending, paid, failed
            $table->text('error')->nullable();
            $table->timestampTz('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('price_locks');
        Schema::dropIfExists('products');
        Schema::dropIfExists('brands');
    }
};
