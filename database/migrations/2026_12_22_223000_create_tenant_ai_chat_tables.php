<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_ai_conversations', function (Blueprint $table) {
            $table->id();
            $table->string('uid', 64)->unique();
            $table->string('user_uid', 100)->index();
            $table->string('title', 160)->default('Obrolan Baru');
            $table->timestamp('last_message_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('tenant_ai_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conversation_id')
                ->constrained('tenant_ai_conversations')
                ->cascadeOnDelete();
            $table->string('role', 24);
            $table->longText('content');
            $table->string('provider', 32)->nullable();
            $table->string('model', 80)->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_ai_messages');
        Schema::dropIfExists('tenant_ai_conversations');
    }
};
