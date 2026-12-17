<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->date('mou_mulai')->nullable()->after('mou_nomor');
            $table->string('mou_file_path')->nullable()->after('mou_berakhir');
            $table->string('mou_pkl_nomor', 120)->nullable()->after('mou_file_path');
            $table->date('mou_pkl_mulai')->nullable()->after('mou_pkl_nomor');
            $table->date('mou_pkl_berakhir')->nullable()->after('mou_pkl_mulai');
            $table->string('mou_pkl_file_path')->nullable()->after('mou_pkl_berakhir');
            $table->text('mou_catatan')->nullable()->after('mou_pkl_file_path');
        });
    }

    public function down(): void
    {
        Schema::table('perusahaans', function (Blueprint $table) {
            $table->dropColumn([
                'mou_mulai',
                'mou_file_path',
                'mou_pkl_nomor',
                'mou_pkl_mulai',
                'mou_pkl_berakhir',
                'mou_pkl_file_path',
                'mou_catatan',
            ]);
        });
    }
};
