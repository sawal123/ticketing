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
        if (Schema::hasTable('partners')) {
            Schema::table('partners', function (Blueprint $table) {
                if (! Schema::hasColumn('partners', 'access_token')) {
                    $table->string('access_token', 64)->nullable()->unique()->after('status');
                }
                if (! Schema::hasColumn('partners', 'bank_name')) {
                    $table->string('bank_name', 100)->nullable()->after('city');
                }
                if (! Schema::hasColumn('partners', 'bank_account_number')) {
                    $table->string('bank_account_number', 50)->nullable()->after('bank_name');
                }
                if (! Schema::hasColumn('partners', 'bank_account_name')) {
                    $table->string('bank_account_name', 150)->nullable()->after('bank_account_number');
                }
            });
        }

        if (Schema::hasTable('carts')) {
            Schema::table('carts', function (Blueprint $table) {
                if (! Schema::hasColumn('carts', 'partner_commission_settled')) {
                    $table->boolean('partner_commission_settled')->default(false)->after('partner_commission_amount');
                }
                if (! Schema::hasColumn('carts', 'partner_commission_settled_at')) {
                    $table->timestamp('partner_commission_settled_at')->nullable()->after('partner_commission_settled');
                }
                if (! Schema::hasColumn('carts', 'partner_commission_settled_by')) {
                    $table->string('partner_commission_settled_by', 100)->nullable()->after('partner_commission_settled_at');
                }
                if (! Schema::hasColumn('carts', 'partner_payout_reference')) {
                    $table->string('partner_payout_reference', 150)->nullable()->after('partner_commission_settled_by');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('partners')) {
            Schema::table('partners', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    Schema::hasColumn('partners', 'bank_account_name') ? 'bank_account_name' : null,
                    Schema::hasColumn('partners', 'bank_account_number') ? 'bank_account_number' : null,
                    Schema::hasColumn('partners', 'bank_name') ? 'bank_name' : null,
                    Schema::hasColumn('partners', 'access_token') ? 'access_token' : null,
                ]));

                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('carts')) {
            Schema::table('carts', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    Schema::hasColumn('carts', 'partner_payout_reference') ? 'partner_payout_reference' : null,
                    Schema::hasColumn('carts', 'partner_commission_settled_by') ? 'partner_commission_settled_by' : null,
                    Schema::hasColumn('carts', 'partner_commission_settled_at') ? 'partner_commission_settled_at' : null,
                    Schema::hasColumn('carts', 'partner_commission_settled') ? 'partner_commission_settled' : null,
                ]));

                if (! empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
