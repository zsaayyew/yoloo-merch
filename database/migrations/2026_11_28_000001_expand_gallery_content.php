<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addCategorySlug = ! Schema::hasColumn('gallery_categories', 'slug');
        $addItemSlug = ! Schema::hasColumn('gallery_items', 'slug');
        $addItemStatus = ! Schema::hasColumn('gallery_items', 'status');
        Schema::table('gallery_categories', function (Blueprint $table) {
            if (! Schema::hasColumn('gallery_categories', 'name')) $table->string('name', 100)->default('Kategori');
            if (! Schema::hasColumn('gallery_categories', 'slug')) $table->string('slug', 120)->nullable();
            if (! Schema::hasColumn('gallery_categories', 'is_active')) $table->boolean('is_active')->default(true);
            if (! Schema::hasColumn('gallery_categories', 'sort_order')) $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('gallery_items', function (Blueprint $table) {
            if (! Schema::hasColumn('gallery_items', 'gallery_category_id')) $table->foreignId('gallery_category_id')->nullable()->constrained('gallery_categories')->nullOnDelete();
            if (! Schema::hasColumn('gallery_items', 'title')) $table->string('title', 180)->default('Karya');
            if (! Schema::hasColumn('gallery_items', 'slug')) $table->string('slug', 200)->nullable();
            if (! Schema::hasColumn('gallery_items', 'description')) $table->text('description')->nullable();
            if (! Schema::hasColumn('gallery_items', 'status')) $table->string('status', 20)->default('draft');
            if (! Schema::hasColumn('gallery_items', 'sort_order')) $table->unsignedInteger('sort_order')->default(0);
        });

        if ($addCategorySlug) Schema::table('gallery_categories', fn (Blueprint $table) => $table->unique('slug'));
        if ($addItemSlug) Schema::table('gallery_items', fn (Blueprint $table) => $table->unique('slug'));
        if ($addItemStatus) Schema::table('gallery_items', fn (Blueprint $table) => $table->index('status'));

        if (! Schema::hasTable('gallery_photos')) {
            Schema::create('gallery_photos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('gallery_item_id')->constrained('gallery_items')->cascadeOnDelete();
                $table->string('path', 2048);
                $table->string('alt_text', 180)->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gallery_photos');
        Schema::table('gallery_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('gallery_category_id');
            $table->dropUnique(['slug']);
            $table->dropIndex(['status']);
            $table->dropColumn(['title', 'slug', 'description', 'status', 'sort_order']);
        });
        Schema::table('gallery_categories', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropColumn(['name', 'slug', 'is_active', 'sort_order']);
        });
    }
};
