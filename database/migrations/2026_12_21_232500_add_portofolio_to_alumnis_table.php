<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alumnis', function (Blueprint $table) {
            if (! Schema::hasColumn('alumnis', 'portofolio_path')) {
                $table->string('portofolio_path')->nullable()->after('pengalaman');
            }
            if (! Schema::hasColumn('alumnis', 'portofolio_asli')) {
                $table->string('portofolio_asli')->nullable()->after('portofolio_path');
            }
        });
    }

    public function down(): void
    {
        Schema::table('alumnis', function (Blueprint $table) {
            foreach (['portofolio_asli', 'portofolio_path'] as $col) {
                if (Schema::hasColumn('alumnis', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
