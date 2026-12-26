<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('hargas')) {
            Schema::table('hargas', function (Blueprint $table) {
                if (! Schema::hasColumn('hargas', 'is_bundle')) {
                    $table->boolean('is_bundle')->default(false)->after('description');
                    $table->unsignedInteger('bundle_size')->default(1)->after('is_bundle');
                    $table->unsignedBigInteger('bundle_normal_price')->nullable()->after('bundle_size');
                }

                if (! Schema::hasColumn('hargas', 'early_bird_enabled')) {
                    $table->boolean('early_bird_enabled')->default(false)->after('bundle_normal_price');
                    $table->unsignedBigInteger('early_bird_price')->nullable()->after('early_bird_enabled');
                    $table->unsignedInteger('early_bird_quota')->nullable()->after('early_bird_price');
                    $table->timestamp('early_bird_ends_at')->nullable()->after('early_bird_quota');
                }

                if (! Schema::hasColumn('hargas', 'flash_sale_enabled')) {
                    $table->boolean('flash_sale_enabled')->default(false)->after('early_bird_ends_at');
                    $table->unsignedBigInteger('flash_sale_price')->nullable()->after('flash_sale_enabled');
                    $table->timestamp('flash_sale_starts_at')->nullable()->after('flash_sale_price');
                    $table->timestamp('flash_sale_ends_at')->nullable()->after('flash_sale_starts_at');
                    $table->unsignedInteger('flash_sale_quota')->nullable()->after('flash_sale_ends_at');
                    $table->unsignedInteger('flash_sale_claimed_qty')->default(0)->after('flash_sale_quota');
                }
            });
        }

        if (Schema::hasTable('harga_carts')) {
            Schema::table('harga_carts', function (Blueprint $table) {
                if (! Schema::hasColumn('harga_carts', 'pricing_tier')) {
                    $table->string('pricing_tier', 32)->nullable()->after('kategori_harga');
                }
                if (! Schema::hasColumn('harga_carts', 'bundle_size')) {
                    $table->unsignedInteger('bundle_size')->default(1)->after('pricing_tier');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('harga_carts')) {
            Schema::table('harga_carts', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    Schema::hasColumn('harga_carts', 'pricing_tier') ? 'pricing_tier' : null,
                    Schema::hasColumn('harga_carts', 'bundle_size') ? 'bundle_size' : null,
                ]));
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('hargas')) {
            Schema::table('hargas', function (Blueprint $table) {
                $columns = array_values(array_filter([
                    Schema::hasColumn('hargas', 'is_bundle') ? 'is_bundle' : null,
                    Schema::hasColumn('hargas', 'bundle_size') ? 'bundle_size' : null,
                    Schema::hasColumn('hargas', 'bundle_normal_price') ? 'bundle_normal_price' : null,
                    Schema::hasColumn('hargas', 'early_bird_enabled') ? 'early_bird_enabled' : null,
                    Schema::hasColumn('hargas', 'early_bird_price') ? 'early_bird_price' : null,
                    Schema::hasColumn('hargas', 'early_bird_quota') ? 'early_bird_quota' : null,
                    Schema::hasColumn('hargas', 'early_bird_ends_at') ? 'early_bird_ends_at' : null,
                    Schema::hasColumn('hargas', 'flash_sale_enabled') ? 'flash_sale_enabled' : null,
                    Schema::hasColumn('hargas', 'flash_sale_price') ? 'flash_sale_price' : null,
                    Schema::hasColumn('hargas', 'flash_sale_starts_at') ? 'flash_sale_starts_at' : null,
                    Schema::hasColumn('hargas', 'flash_sale_ends_at') ? 'flash_sale_ends_at' : null,
                    Schema::hasColumn('hargas', 'flash_sale_quota') ? 'flash_sale_quota' : null,
                    Schema::hasColumn('hargas', 'flash_sale_claimed_qty') ? 'flash_sale_claimed_qty' : null,
                ]));
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
