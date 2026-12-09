<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class AddSuperadminRoleToUsersTable extends Migration
{
    /**
     * Run the migrations - TAMBAHKAN 'superadmin' ke ENUM
     */
    public function up()
    {
        // Preserve roles introduced by later/manual deployments, such as finance.
        $column = DB::selectOne("SHOW COLUMNS FROM `users` LIKE 'role'");
        $type = $column->Type;
        if (!str_starts_with($type, 'enum(')) {
            throw new RuntimeException('Expected users.role to be an enum');
        }
        if (str_contains($type, "'superadmin'")) {
            return;
        }
        $type = substr($type, 0, -1) . ",'superadmin')";
        DB::statement("ALTER TABLE `users` MODIFY COLUMN `role` {$type} NOT NULL DEFAULT 'customer'");
    }

    /**
     * Reverse - KEMBALIKAN ke 3 values saja
     */
    public function down()
    {
        DB::statement("ALTER TABLE `users` 
            MODIFY COLUMN `role` 
            ENUM('customer', 'mitra', 'admin') 
            NOT NULL DEFAULT 'customer'");
    }
}
