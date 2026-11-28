<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Tabel   : pricing_configurations
 * Domain  : PRD-04 ADM - Admin Dashboard & CMS (Taufik)
 * Catatan : `revision` adalah penanda versi baris yang selalu naik setiap kali
 *           konfigurasi disimpan (ADM-EC-005). updated_at tidak cukup karena
 *           dua admin yang menyimpan pada detik yang sama bisa punya nilai
 *           identik, sehingga konflik lolos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pricing_configurations', function (Blueprint $table) {
            $table->unsignedBigInteger('revision')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pricing_configurations', function (Blueprint $table) {
            $table->dropColumn('revision');
        });
    }
};
