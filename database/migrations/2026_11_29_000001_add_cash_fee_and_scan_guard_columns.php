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
        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'cash_fee_fixed')) {
                $table->unsignedBigInteger('cash_fee_fixed')->default(0)->after('fee');
            }
            if (! Schema::hasColumn('events', 'cash_fee_percent')) {
                $table->decimal('cash_fee_percent', 5, 2)->default(0)->after('cash_fee_fixed');
            }
        });

        Schema::table('carts', function (Blueprint $table) {
            if (! Schema::hasColumn('carts', 'cash_fee_amount')) {
                $table->unsignedBigInteger('cash_fee_amount')->default(0)->after('internet_fee');
            }
            if (! Schema::hasColumn('carts', 'cash_fee_settled')) {
                $table->boolean('cash_fee_settled')->default(false)->after('cash_fee_amount');
            }
            if (! Schema::hasColumn('carts', 'cash_scan_allowed_at')) {
                $table->timestamp('cash_scan_allowed_at')->nullable()->after('cash_fee_settled');
            }
            if (! Schema::hasColumn('carts', 'cash_scan_allowed_by')) {
                $table->string('cash_scan_allowed_by')->nullable()->after('cash_scan_allowed_at');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('events', 'cash_fee_fixed')) {
                $columns[] = 'cash_fee_fixed';
            }
            if (Schema::hasColumn('events', 'cash_fee_percent')) {
                $columns[] = 'cash_fee_percent';
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });

        Schema::table('carts', function (Blueprint $table) {
            $columns = [];
            if (Schema::hasColumn('carts', 'cash_fee_amount')) {
                $columns[] = 'cash_fee_amount';
            }
            if (Schema::hasColumn('carts', 'cash_fee_settled')) {
                $columns[] = 'cash_fee_settled';
            }
            if (Schema::hasColumn('carts', 'cash_scan_allowed_at')) {
                $columns[] = 'cash_scan_allowed_at';
            }
            if (Schema::hasColumn('carts', 'cash_scan_allowed_by')) {
                $columns[] = 'cash_scan_allowed_by';
            }
            if (! empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
