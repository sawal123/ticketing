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
        if (Schema::hasTable('provinsis') && ! Schema::hasColumn('provinsis', 'code')) {
            Schema::table('provinsis', function (Blueprint $table) {
                $table->string('code', 10)->nullable()->unique()->after('id');
            });
        }

        if (! Schema::hasTable('regencies')) {
            Schema::create('regencies', function (Blueprint $table) {
                $table->id();
                $table->string('province_code', 10)->index();
                $table->string('code', 10)->unique();
                $table->string('name', 150)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('districts')) {
            Schema::create('districts', function (Blueprint $table) {
                $table->id();
                $table->string('regency_code', 10)->index();
                $table->string('code', 15)->unique();
                $table->string('name', 150)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('villages')) {
            Schema::create('villages', function (Blueprint $table) {
                $table->id();
                $table->string('district_code', 15)->index();
                $table->string('code', 20)->unique();
                $table->string('name', 150)->index();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'province_code')) {
                    $table->string('province_code', 10)->nullable()->index()->after('kota');
                }
                if (! Schema::hasColumn('users', 'province_name')) {
                    $table->string('province_name', 100)->nullable()->after('province_code');
                }
                if (! Schema::hasColumn('users', 'regency_code')) {
                    $table->string('regency_code', 10)->nullable()->index()->after('province_name');
                }
                if (! Schema::hasColumn('users', 'regency_name')) {
                    $table->string('regency_name', 150)->nullable()->after('regency_code');
                }
                if (! Schema::hasColumn('users', 'district_code')) {
                    $table->string('district_code', 15)->nullable()->index()->after('regency_name');
                }
                if (! Schema::hasColumn('users', 'district_name')) {
                    $table->string('district_name', 150)->nullable()->after('district_code');
                }
                if (! Schema::hasColumn('users', 'village_code')) {
                    $table->string('village_code', 20)->nullable()->index()->after('district_name');
                }
                if (! Schema::hasColumn('users', 'village_name')) {
                    $table->string('village_name', 150)->nullable()->after('village_code');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('users')) {
            $columns = array_values(array_filter([
                'province_code',
                'province_name',
                'regency_code',
                'regency_name',
                'district_code',
                'district_name',
                'village_code',
                'village_name',
            ], fn (string $column): bool => Schema::hasColumn('users', $column)));

            if ($columns !== []) {
                Schema::table('users', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }

        Schema::dropIfExists('villages');
        Schema::dropIfExists('districts');
        Schema::dropIfExists('regencies');

        if (Schema::hasTable('provinsis') && Schema::hasColumn('provinsis', 'code')) {
            Schema::table('provinsis', function (Blueprint $table) {
                $table->dropUnique(['code']);
                $table->dropColumn('code');
            });
        }
    }
};
