<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'seat_map_enabled')) {
            Schema::table('events', function (Blueprint $table) {
                $table->boolean('seat_map_enabled')->default(false)->after('registration_mode');
            });
        }

        if (! Schema::hasTable('event_seats')) {
            Schema::create('event_seats', function (Blueprint $table) {
                $table->id();
                $table->string('event_uid')->index();
                $table->unsignedBigInteger('harga_id')->nullable()->index();
                $table->string('section', 60);
                $table->string('row_label', 16);
                $table->unsignedInteger('seat_number');
                $table->string('seat_code', 48);
                $table->unsignedSmallInteger('pos_x')->default(1);
                $table->unsignedSmallInteger('pos_y')->default(1);
                $table->string('status', 20)->default('available')->index();
                $table->string('cart_uid')->nullable()->index();
                $table->timestamp('reserved_until')->nullable();
                $table->timestamps();

                $table->unique(['event_uid', 'seat_code']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('event_seats');

        if (Schema::hasTable('events') && Schema::hasColumn('events', 'seat_map_enabled')) {
            Schema::table('events', function (Blueprint $table) {
                $table->dropColumn('seat_map_enabled');
            });
        }
    }
};
