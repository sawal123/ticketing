<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('uid')->unique();
            $table->string('organizer_name', 150);
            $table->string('pic_name', 150);
            $table->string('email', 191)->index();
            $table->string('phone', 30);
            $table->string('event_name', 200);
            $table->string('event_category', 80);
            $table->date('event_date')->nullable();
            $table->string('city', 120);
            $table->unsignedInteger('estimated_tickets')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->string('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('created_user_uid')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organizer_applications');
    }
};
