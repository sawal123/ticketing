<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('landings')) {
            Schema::table('landings', function (Blueprint $table) {
                if (! Schema::hasColumn('landings', 'lite_mou_enabled')) {
                    $table->boolean('lite_mou_enabled')->default(true);
                }
                if (! Schema::hasColumn('landings', 'lite_mou_max_tickets')) {
                    $table->unsignedInteger('lite_mou_max_tickets')->default(100);
                }
            });
        }

        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                if (! Schema::hasColumn('events', 'mou_tier')) {
                    $table->string('mou_tier', 20)->default('full')->index();
                }
                if (! Schema::hasColumn('events', 'lite_max_tickets_override')) {
                    $table->unsignedInteger('lite_max_tickets_override')->nullable();
                }
                if (! Schema::hasColumn('events', 'lite_quota_override_reason')) {
                    $table->string('lite_quota_override_reason', 500)->nullable();
                }
                if (! Schema::hasColumn('events', 'lite_agreement_accepted_at')) {
                    $table->timestamp('lite_agreement_accepted_at')->nullable();
                }
                if (! Schema::hasColumn('events', 'lite_agreement_accepted_by')) {
                    $table->string('lite_agreement_accepted_by')->nullable();
                }
                if (! Schema::hasColumn('events', 'lite_agreement_ip')) {
                    $table->string('lite_agreement_ip', 45)->nullable();
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events')) {
            Schema::table('events', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('events', 'mou_tier') ? 'mou_tier' : null,
                    Schema::hasColumn('events', 'lite_max_tickets_override') ? 'lite_max_tickets_override' : null,
                    Schema::hasColumn('events', 'lite_quota_override_reason') ? 'lite_quota_override_reason' : null,
                    Schema::hasColumn('events', 'lite_agreement_accepted_at') ? 'lite_agreement_accepted_at' : null,
                    Schema::hasColumn('events', 'lite_agreement_accepted_by') ? 'lite_agreement_accepted_by' : null,
                    Schema::hasColumn('events', 'lite_agreement_ip') ? 'lite_agreement_ip' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }

        if (Schema::hasTable('landings')) {
            Schema::table('landings', function (Blueprint $table) {
                $cols = array_values(array_filter([
                    Schema::hasColumn('landings', 'lite_mou_enabled') ? 'lite_mou_enabled' : null,
                    Schema::hasColumn('landings', 'lite_mou_max_tickets') ? 'lite_mou_max_tickets' : null,
                ]));
                if ($cols !== []) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
