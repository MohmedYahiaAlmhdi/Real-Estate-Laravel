<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up()
{
    Schema::table('bookings', function (Blueprint $table) {
        $table->string('user_location')->nullable()->after('status');
        $table->decimal('latitude', 10, 8)->nullable()->after('user_location');
        $table->decimal('longitude', 11, 8)->nullable()->after('latitude');
        
    });
}

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
        });
    }
};
