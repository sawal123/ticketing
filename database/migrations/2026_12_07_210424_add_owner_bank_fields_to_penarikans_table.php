<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penarikans', function (Blueprint $table) {
            if (! Schema::hasColumn('penarikans', 'owner_bank_name')) {
                $table->string('owner_bank_name', 100)->nullable()->after('bank_account_number');
            }
            if (! Schema::hasColumn('penarikans', 'owner_bank_account_number')) {
                $table->string('owner_bank_account_number', 100)->nullable()->after('owner_bank_name');
            }
            if (! Schema::hasColumn('penarikans', 'owner_bank_account_holder')) {
                $table->string('owner_bank_account_holder', 255)->nullable()->after('owner_bank_account_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('penarikans', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('penarikans', 'owner_bank_name') ? 'owner_bank_name' : null,
                Schema::hasColumn('penarikans', 'owner_bank_account_number') ? 'owner_bank_account_number' : null,
                Schema::hasColumn('penarikans', 'owner_bank_account_holder') ? 'owner_bank_account_holder' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
