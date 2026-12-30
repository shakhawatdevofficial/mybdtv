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
        Schema::create('moneybag_settings', function (Blueprint $table) {
            $table->id();
            $table->string('base_url');
            $table->text('api_key');
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        // Every payment so far went through Dgepay.
        Schema::table('payments', function (Blueprint $table) {
            $table->string('gateway', 20)->default('dgepay')->after('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropColumn('gateway');
        });

        Schema::dropIfExists('moneybag_settings');
    }
};
