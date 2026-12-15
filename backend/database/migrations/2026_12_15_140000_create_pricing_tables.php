<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('mobile', 15)->nullable()->unique()->after('email');
            $table->string('national_code', 10)->nullable()->after('mobile');
            $table->boolean('is_admin')->default(false)->after('password');
        });

        // Every price shown on the site.
        Schema::create('instruments', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name_fa');
            $table->string('tag_fa')->nullable();          // small label on the card, e.g. «آب‌شده»
            $table->string('group');                        // silver, gold, global, havaleh, shot, fx
            $table->string('unit');                         // irt, usd, ratio
            $table->unsignedTinyInteger('decimals')->default(0);
            $table->decimal('purity', 6, 1)->nullable();    // 999.9, 995, 750 ...
            $table->unsignedInteger('sort')->default(0);
            $table->boolean('is_visible')->default(true);
            $table->boolean('in_ticker')->default(false);
            $table->boolean('in_calculator')->default(false);
            $table->timestamps();
        });

        // External price APIs.
        Schema::create('price_sources', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();                // adapter key
            $table->string('name');
            $table->unsignedSmallInteger('priority')->default(10); // lower = preferred
            $table->boolean('is_enabled')->default(true);
            $table->boolean('via_relay')->default(false);   // fetch through the worker outside Iran
            $table->unsignedInteger('interval_seconds')->default(30);
            $table->unsignedInteger('stale_after_seconds')->default(180);
            $table->timestampTz('last_fetched_at')->nullable();
            $table->timestampTz('last_success_at')->nullable();
            $table->text('last_error')->nullable();
            $table->unsignedInteger('failures')->default(0);
            $table->timestamps();
        });

        // Every published price (only when it changes), for charts and audits.
        Schema::create('price_ticks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->string('origin', 40);                   // formula, override, source key
            $table->decimal('price', 20, 4);
            $table->timestampTz('at');
            $table->index(['instrument_id', 'at']);
        });

        Schema::create('candles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->string('interval', 4);                  // 1h, 1d
            $table->timestampTz('starts_at');
            $table->decimal('open', 20, 4);
            $table->decimal('high', 20, 4);
            $table->decimal('low', 20, 4);
            $table->decimal('close', 20, 4);
            $table->unique(['instrument_id', 'interval', 'starts_at']);
        });

        // Manual prices set by an admin. They win over the formula until expires_at (null = locked).
        Schema::create('price_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->decimal('price', 20, 4);
            $table->timestampTz('expires_at')->nullable();
            $table->string('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['instrument_id', 'expires_at']);
        });

        // Coefficients of the pricing engine (bubble, spreads, rounding, tolerances).
        Schema::create('pricing_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->decimal('value', 20, 6);
            $table->string('label_fa');
            $table->string('help_fa')->nullable();
            $table->string('group')->default('general');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        // Who changed which price, formula or source, and when.
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 20);
            $table->string('subject_type');
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('pricing_settings');
        Schema::dropIfExists('price_overrides');
        Schema::dropIfExists('candles');
        Schema::dropIfExists('price_ticks');
        Schema::dropIfExists('price_sources');
        Schema::dropIfExists('instruments');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['mobile', 'national_code', 'is_admin']));
    }
};
