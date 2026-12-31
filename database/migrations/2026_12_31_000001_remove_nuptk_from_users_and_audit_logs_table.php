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
        if (Schema::hasColumn('users', 'nuptk')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropUnique(['nuptk']);
                $table->dropColumn('nuptk');
            });
        }

        Schema::table('audit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_logs', 'actor_email')) {
                $table->string('actor_email')->nullable()->after('user_id');
            }

            if (Schema::hasColumn('audit_logs', 'actor_nuptk')) {
                $table->dropColumn('actor_nuptk');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('users', 'nuptk')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->string('nuptk', 32)->nullable()->unique()->after('name');
            });
        }

        Schema::table('audit_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('audit_logs', 'actor_nuptk')) {
                $table->string('actor_nuptk', 32)->nullable()->after('user_id');
            }

            if (Schema::hasColumn('audit_logs', 'actor_email')) {
                $table->dropColumn('actor_email');
            }
        });
    }
};
