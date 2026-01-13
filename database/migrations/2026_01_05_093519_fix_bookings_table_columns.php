<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'renter_id')) {
                $table->renameColumn('renter_id', 'user_id');
            } 
            elseif (!Schema::hasColumn('bookings', 'user_id')) {
                $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            }

            if (!Schema::hasColumn('bookings', 'account_number')) {
                $table->string('account_number')->nullable()->after('end_date');
            }
            
            if (!Schema::hasColumn('bookings', 'user_location')) {
                $table->string('user_location')->nullable();
            }
            if (!Schema::hasColumn('bookings', 'latitude')) {
                $table->decimal('latitude', 10, 8)->nullable();
            }
            if (!Schema::hasColumn('bookings', 'longitude')) {
                $table->decimal('longitude', 11, 8)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('bookings', function (Blueprint $table) {
            if (Schema::hasColumn('bookings', 'user_id')) {
                $table->renameColumn('user_id', 'renter_id');
            }
            $table->dropColumn(['account_number', 'user_location', 'latitude', 'longitude']);
        });
    }
};