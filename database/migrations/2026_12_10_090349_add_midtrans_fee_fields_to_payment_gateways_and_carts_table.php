<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            if (! Schema::hasColumn('payment_gateways', 'midtrans_fee_fixed')) {
                $table->decimal('midtrans_fee_fixed', 15, 2)->default(0)->after('default_fee_percent');
            }
            if (! Schema::hasColumn('payment_gateways', 'midtrans_fee_percent')) {
                $table->decimal('midtrans_fee_percent', 8, 4)->default(0)->after('midtrans_fee_fixed');
            }
        });

        Schema::table('carts', function (Blueprint $table) {
            if (! Schema::hasColumn('carts', 'midtrans_fee_amount')) {
                $table->unsignedBigInteger('midtrans_fee_amount')->default(0)->after('internet_fee');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payment_gateways', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('payment_gateways', 'midtrans_fee_fixed') ? 'midtrans_fee_fixed' : null,
                Schema::hasColumn('payment_gateways', 'midtrans_fee_percent') ? 'midtrans_fee_percent' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('carts', function (Blueprint $table) {
            if (Schema::hasColumn('carts', 'midtrans_fee_amount')) {
                $table->dropColumn('midtrans_fee_amount');
            }
        });
    }
};
