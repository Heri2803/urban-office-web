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
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            $table->string('snap_token', 255)->nullable()->after('midtrans_order_id');
            $table->string('redirect_url', 500)->nullable()->after('snap_token');
            $table->timestamp('expired_at')->nullable()->after('redirect_url');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notaris_service_requests', function (Blueprint $table) {
            $table->dropColumn(['snap_token', 'redirect_url', 'expired_at']);
        });
    }
};
