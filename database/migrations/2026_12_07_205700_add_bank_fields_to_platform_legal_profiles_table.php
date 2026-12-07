<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('platform_legal_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('platform_legal_profiles', 'bank_name')) {
                $table->string('bank_name', 100)->nullable()->after('website');
            }
            if (! Schema::hasColumn('platform_legal_profiles', 'bank_account_number')) {
                $table->string('bank_account_number', 100)->nullable()->after('bank_name');
            }
            if (! Schema::hasColumn('platform_legal_profiles', 'bank_account_holder')) {
                $table->string('bank_account_holder', 255)->nullable()->after('bank_account_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('platform_legal_profiles', function (Blueprint $table) {
            $columns = array_values(array_filter([
                Schema::hasColumn('platform_legal_profiles', 'bank_name') ? 'bank_name' : null,
                Schema::hasColumn('platform_legal_profiles', 'bank_account_number') ? 'bank_account_number' : null,
                Schema::hasColumn('platform_legal_profiles', 'bank_account_holder') ? 'bank_account_holder' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
