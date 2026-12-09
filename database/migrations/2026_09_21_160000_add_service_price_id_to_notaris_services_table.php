<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('notaris_services', function (Blueprint $table) {
            $table->unsignedBigInteger('service_price_id')->nullable()->after('base_price')
                ->comment('ID master price layanan space/VO jika layanan merupakan bundling');
            $table->decimal('notaris_fee', 15, 2)->nullable()->after('service_price_id')
                ->comment('Porsi biaya jasa murni notaris untuk paket bundling');

            $table->foreign('service_price_id')
                ->references('id')
                ->on('service_prices')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_services', function (Blueprint $table) {
            $table->dropForeign(['service_price_id']);
            $table->dropColumn(['service_price_id', 'notaris_fee']);
        });
    }
};
