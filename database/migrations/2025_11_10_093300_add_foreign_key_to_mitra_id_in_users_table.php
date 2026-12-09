<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (Schema::getForeignKeys('users') as $foreign) {
            if ($foreign['columns'] === ['mitra_id'] && $foreign['foreign_table'] === 'mitra'
                && $foreign['foreign_columns'] === ['id']) {
                return;
            }
        }
        if (!Schema::hasColumn('users', 'mitra_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('mitra_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('mitra')
                    ->cascadeOnDelete();
            });

            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Pastikan mitra_id ada dan bertipe sama dengan id di tabel mitras
            $table->unsignedBigInteger('mitra_id')->nullable()->change();
            
            // Tambahkan foreign key constraint
            $table->foreign('mitra_id')
                  ->references('id')
                  ->on('mitra')
                  ->onDelete('cascade');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('users', 'mitra_id')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('mitra_id');
        });
    }
};
