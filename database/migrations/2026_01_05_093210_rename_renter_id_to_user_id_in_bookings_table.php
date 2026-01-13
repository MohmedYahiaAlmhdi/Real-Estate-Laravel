<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
public function up()
{
    Schema::table('bookings', function (Blueprint $table) {
        $table->renameColumn('renter_id', 'user_id');
    });
}

public function down()
{
    Schema::table('bookings', function (Blueprint $table) {
        $table->renameColumn('user_id', 'renter_id');
    });
}
};
