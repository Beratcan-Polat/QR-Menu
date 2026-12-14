<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('security_mode', 30)->default('first_order_approval')->after('geofence_radius_meters');
            $table->boolean('require_host_approval')->default(false)->after('security_mode');
            $table->string('trusted_wifi_ip', 45)->nullable()->after('require_host_approval');
        });

        Schema::table('table_sessions', function (Blueprint $table) {
            $table->string('pin_code', 4)->nullable()->change();
            $table->timestamp('approved_at')->nullable()->after('opened_at');
        });

        Schema::table('table_session_guests', function (Blueprint $table) {
            $table->boolean('is_host')->default(false)->after('nickname');
            $table->string('approval_status', 20)->default('approved')->after('is_host');
        });
    }

    public function down(): void
    {
        Schema::table('table_session_guests', function (Blueprint $table) {
            $table->dropColumn(['is_host', 'approval_status']);
        });

        Schema::table('table_sessions', function (Blueprint $table) {
            $table->dropColumn('approved_at');
            $table->string('pin_code', 4)->nullable(false)->change();
        });

        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn(['security_mode', 'require_host_approval', 'trusted_wifi_ip']);
        });
    }
};
