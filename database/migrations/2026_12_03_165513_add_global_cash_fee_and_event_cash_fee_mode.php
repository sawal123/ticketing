<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('landings')) {
            Schema::table('landings', function (Blueprint $table) {
                if (! Schema::hasColumn('landings', 'default_cash_fee_fixed')) {
                    $table->unsignedBigInteger('default_cash_fee_fixed')->default(0);
                }
                if (! Schema::hasColumn('landings', 'default_cash_fee_percent')) {
                    $table->decimal('default_cash_fee_percent', 5, 2)->default(0);
                }
                if (! Schema::hasColumn('landings', 'cash_payment_active')) {
                    $table->boolean('cash_payment_active')->default(true);
                }
            });
        }

        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (! Schema::hasColumn('events', 'cash_fee_mode')) {
                    $table->string('cash_fee_mode', 20)->default('global');
                }
            });

            DB::table('events')
                ->where(function ($query) {
                    $query->where('cash_fee_fixed', '>', 0)
                        ->orWhere('cash_fee_percent', '>', 0);
                })
                ->update(['cash_fee_mode' => 'manual']);
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'cash_fee_mode')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('cash_fee_mode');
            });
        }

        if (Schema::hasTable('landings')) {
            Schema::table('landings', function (Blueprint $table) {
                $dropColumns = array_values(array_filter([
                    Schema::hasColumn('landings', 'default_cash_fee_fixed') ? 'default_cash_fee_fixed' : null,
                    Schema::hasColumn('landings', 'default_cash_fee_percent') ? 'default_cash_fee_percent' : null,
                    Schema::hasColumn('landings', 'cash_payment_active') ? 'cash_payment_active' : null,
                ]));
                if ($dropColumns !== []) {
                    $table->dropColumn($dropColumns);
                }
            });
        }
    }
};
