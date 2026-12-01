<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('testimonials', function (Blueprint $table) {
            if (! Schema::hasColumn('testimonials', 'display_name')) $table->string('display_name', 120)->default('Pelanggan');
            if (! Schema::hasColumn('testimonials', 'ordered_product')) $table->string('ordered_product', 160)->nullable();
            if (! Schema::hasColumn('testimonials', 'review_text')) $table->text('review_text')->nullable();
            if (! Schema::hasColumn('testimonials', 'rating')) $table->unsignedTinyInteger('rating')->nullable();
            if (! Schema::hasColumn('testimonials', 'photo_path')) $table->string('photo_path')->nullable();
            if (! Schema::hasColumn('testimonials', 'photo_alt')) $table->string('photo_alt', 200)->nullable();
            if (! Schema::hasColumn('testimonials', 'consent_reference')) $table->string('consent_reference', 255)->nullable();
            if (! Schema::hasColumn('testimonials', 'consent_date')) $table->date('consent_date')->nullable();
            if (! Schema::hasColumn('testimonials', 'status')) $table->string('status', 20)->default('draft');
            if (! Schema::hasColumn('testimonials', 'sort_order')) $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('collaborations', function (Blueprint $table) {
            if (! Schema::hasColumn('collaborations', 'organization_name')) $table->string('organization_name', 180)->default('Kolaborator');
            if (! Schema::hasColumn('collaborations', 'merchandise_type')) $table->string('merchandise_type', 180)->nullable();
            if (! Schema::hasColumn('collaborations', 'short_description')) $table->text('short_description')->nullable();
            if (! Schema::hasColumn('collaborations', 'logo_path')) $table->string('logo_path')->nullable();
            if (! Schema::hasColumn('collaborations', 'result_images')) $table->json('result_images')->nullable();
            if (! Schema::hasColumn('collaborations', 'permission_reference')) $table->string('permission_reference', 255)->nullable();
            if (! Schema::hasColumn('collaborations', 'permission_date')) $table->date('permission_date')->nullable();
            if (! Schema::hasColumn('collaborations', 'status')) $table->string('status', 20)->default('draft');
            if (! Schema::hasColumn('collaborations', 'sort_order')) $table->unsignedInteger('sort_order')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('testimonials', fn (Blueprint $table) => $table->dropColumn(['display_name', 'ordered_product', 'review_text', 'rating', 'photo_path', 'photo_alt', 'consent_reference', 'consent_date', 'status', 'sort_order']));
        Schema::table('collaborations', fn (Blueprint $table) => $table->dropColumn(['organization_name', 'merchandise_type', 'short_description', 'logo_path', 'result_images', 'permission_reference', 'permission_date', 'status', 'sort_order']));
    }
};
