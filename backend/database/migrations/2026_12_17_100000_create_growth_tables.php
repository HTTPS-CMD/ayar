<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Sell to Ayar": a customer offers their metal; staff call back, assay and settle.
        Schema::create('sell_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('mobile', 15);
            $table->string('metal', 10);                     // silver, gold
            $table->string('form', 12);                      // bar, shot, scrap, jewelry, other
            $table->decimal('weight_grams', 12, 3);          // approximate, as told by the customer
            $table->string('purity', 20)->nullable();        // as told; unknown is fine
            $table->string('city', 60)->nullable();
            $table->string('note', 1000)->nullable();
            $table->string('status', 12)->default('new');
            $table->text('admin_note')->nullable();
            $table->unsignedBigInteger('quoted_rate')->nullable(); // per-gram rate at the time of the request
            $table->ipAddress('ip')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        // One-shot SMS when an instrument crosses a target.
        Schema::create('price_alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('instrument_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 5);                  // above, below
            $table->decimal('target_price', 20, 4);
            $table->decimal('price_at_creation', 20, 4);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('triggered_at')->nullable();
            $table->decimal('triggered_price', 20, 4)->nullable();
            $table->timestamps();
            $table->index(['is_active', 'instrument_id']);
        });

        Schema::create('post_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('title');
            $table->string('excerpt', 400)->nullable();
            $table->longText('body');
            $table->string('cover')->nullable();
            $table->foreignId('category_id')->nullable()->constrained('post_categories')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 10)->default('draft');  // draft, published
            $table->timestampTz('published_at')->nullable();
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->json('related_instruments')->nullable(); // slugs shown as live prices beside the article
            $table->timestamps();
            $table->index(['status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
        Schema::dropIfExists('post_categories');
        Schema::dropIfExists('price_alerts');
        Schema::dropIfExists('sell_requests');
    }
};
