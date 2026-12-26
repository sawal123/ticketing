<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        Schema::table('events', function (Blueprint $table) {
            if (! Schema::hasColumn('events', 'venue_province_code')) {
                $table->string('venue_province_code', 10)->nullable()->index()->after('venue_province');
            }
            if (! Schema::hasColumn('events', 'venue_regency_code')) {
                $table->string('venue_regency_code', 10)->nullable()->index()->after('venue_province_code');
            }
            if (! Schema::hasColumn('events', 'venue_district_code')) {
                $table->string('venue_district_code', 15)->nullable()->index()->after('venue_regency_code');
            }
            if (! Schema::hasColumn('events', 'venue_district')) {
                $table->string('venue_district', 150)->nullable()->after('venue_district_code');
            }
            if (! Schema::hasColumn('events', 'venue_village_code')) {
                $table->string('venue_village_code', 20)->nullable()->index()->after('venue_district');
            }
            if (! Schema::hasColumn('events', 'venue_village')) {
                $table->string('venue_village', 150)->nullable()->after('venue_village_code');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('events')) {
            return;
        }

        $columns = array_values(array_filter([
            'venue_province_code',
            'venue_regency_code',
            'venue_district_code',
            'venue_district',
            'venue_village_code',
            'venue_village',
        ], fn (string $column): bool => Schema::hasColumn('events', $column)));

        if ($columns !== []) {
            Schema::table('events', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
