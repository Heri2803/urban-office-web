<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Buat tabel terpusat referral_codes
        if (!Schema::hasTable('referral_codes')) {
            Schema::create('referral_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique()->index();
                $table->string('referrer_type', 100);
                $table->unsignedBigInteger('referrer_id');
                $table->enum('commission_type', ['percentage', 'fixed'])->default('percentage');
                $table->decimal('commission_value', 8, 2)->default(5.00);
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('uses_count')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamp('valid_from')->nullable();
                $table->timestamp('valid_until')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['referrer_type', 'referrer_id'], 'idx_referral_codes_referrer');
            });
        }

        // 2. Backfill data referral yang ada saat ini dari tabel mitra
        if (Schema::hasTable('mitra')) {
            $mitras = DB::table('mitra')->get();
            foreach ($mitras as $m) {
                $code = !empty($m->referral_code) ? trim($m->referral_code) : ('REF-MITRA-' . $m->id);
                if (!DB::table('referral_codes')->where('code', $code)->exists()) {
                    DB::table('referral_codes')->insert([
                        'code'             => $code,
                        'referrer_type'    => 'App\\Models\\Mitra',
                        'referrer_id'      => $m->id,
                        'commission_type'  => 'percentage',
                        'commission_value' => $m->referral_commission_percentage ?? 5.00,
                        'is_active'        => true,
                        'notes'            => 'Migrasi otomatis dari tabel mitra',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }
        }

        // 3. Backfill data referral yang ada saat ini dari tabel notaris_profiles
        if (Schema::hasTable('notaris_profiles')) {
            $profiles = DB::table('notaris_profiles')->get();
            foreach ($profiles as $p) {
                $code = !empty($p->referral_code) ? trim($p->referral_code) : ('NOT-' . strtoupper(substr(md5($p->id . time()), 0, 6)));
                if (!DB::table('referral_codes')->where('code', $code)->exists()) {
                    DB::table('referral_codes')->insert([
                        'code'             => $code,
                        'referrer_type'    => 'App\\Models\\NotarisProfile',
                        'referrer_id'      => $p->id,
                        'commission_type'  => 'percentage',
                        'commission_value' => $p->referral_commission_percentage ?? 10.00,
                        'is_active'        => true,
                        'notes'            => 'Migrasi otomatis dari tabel notaris_profiles',
                        'created_at'       => now(),
                        'updated_at'       => now(),
                    ]);
                }
            }
        }

        // 4. Drop kolom lama di tabel mitra
        if (Schema::hasTable('mitra')) {
            $indexes = collect(DB::select('SHOW INDEX FROM `mitra`'))->pluck('Key_name')->all();
            
            Schema::table('mitra', function (Blueprint $table) use ($indexes) {
                if (in_array('mitra_referral_code_unique', $indexes, true)) {
                    $table->dropUnique('mitra_referral_code_unique');
                }
                if (Schema::hasColumn('mitra', 'referral_code')) {
                    $table->dropColumn('referral_code');
                }
                if (Schema::hasColumn('mitra', 'referral_commission_percentage')) {
                    $table->dropColumn('referral_commission_percentage');
                }
            });
        }

        // 5. Drop kolom lama di tabel notaris_profiles
        if (Schema::hasTable('notaris_profiles')) {
            $indexes = collect(DB::select('SHOW INDEX FROM `notaris_profiles`'))->pluck('Key_name')->all();

            Schema::table('notaris_profiles', function (Blueprint $table) use ($indexes) {
                if (in_array('idx_notaris_referral_code', $indexes, true)) {
                    $table->dropIndex('idx_notaris_referral_code');
                }
                if (in_array('referral_code', $indexes, true)) {
                    $table->dropUnique('referral_code');
                }
                if (Schema::hasColumn('notaris_profiles', 'referral_code')) {
                    $table->dropColumn('referral_code');
                }
                if (Schema::hasColumn('notaris_profiles', 'referral_commission_percentage')) {
                    $table->dropColumn('referral_commission_percentage');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Re-add columns to mitra
        if (Schema::hasTable('mitra')) {
            Schema::table('mitra', function (Blueprint $table) {
                if (!Schema::hasColumn('mitra', 'referral_code')) {
                    $table->string('referral_code', 50)->nullable()->unique();
                }
                if (!Schema::hasColumn('mitra', 'referral_commission_percentage')) {
                    $table->decimal('referral_commission_percentage', 5, 2)->default(5.00);
                }
            });
        }

        // Re-add columns to notaris_profiles
        if (Schema::hasTable('notaris_profiles')) {
            Schema::table('notaris_profiles', function (Blueprint $table) {
                if (!Schema::hasColumn('notaris_profiles', 'referral_code')) {
                    $table->string('referral_code', 50)->nullable()->unique();
                }
                if (!Schema::hasColumn('notaris_profiles', 'referral_commission_percentage')) {
                    $table->decimal('referral_commission_percentage', 5, 2)->default(10.00);
                }
            });
        }

        // Drop referral_codes table
        Schema::dropIfExists('referral_codes');
    }
};
