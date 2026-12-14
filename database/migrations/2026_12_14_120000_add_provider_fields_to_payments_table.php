<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->string('provider', 30)->nullable()->after('method');
            $table->string('provider_token', 120)->nullable()->index()->after('provider');
            $table->string('provider_payment_id', 120)->nullable()->after('provider_token');
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['provider_token']);
            $table->dropColumn(['provider', 'provider_token', 'provider_payment_id']);
        });
    }
};
