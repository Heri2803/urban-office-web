<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Schema::getForeignKeys('transactions') as $foreign) {
            if ($foreign['columns'] === ['city_id'] && $foreign['foreign_table'] === 'citys'
                && $foreign['foreign_columns'] === ['id']) {
                return;
            }
        }
        Schema::table('transactions', function (Blueprint $table) {
            // Pastikan kolomnya ada sebelum menambahkan relasi
            if (Schema::hasColumn('transactions', 'city_id')) {
                $table->unsignedBigInteger('city_id')->nullable()->change();
                $table->foreign('city_id')->references('id')->on('citys')->onDelete('set null');
            }

        });
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'city_id')) {
                $table->dropForeign(['city_id']);
            }


        });
    }
};
