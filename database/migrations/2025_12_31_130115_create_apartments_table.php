<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('apartments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('owner_id')
                ->constrained('users')
                ->onDelete('cascade');

            $table->string('title_ar');
            $table->string('title_en');

            $table->string('governorate');
            $table->string('city');
            
            $table->double('latitude')->nullable();
            $table->double('longitude')->nullable();

            $table->string('type')->default('apartment');
            
            $table->decimal('price', 12, 2); 
            
            $table->integer('rooms_count');
            
            $table->float('rating')->default(0); 

            $table->text('facilities')->nullable();

            $table->text('description_ar');
            $table->text('description_en');

            $table->string('image'); 

            $table->boolean('is_approved')->default(false);

            $table->timestamps();

        });
    }

    public function down(): void
    {
        Schema::dropIfExists('apartments');
    }
};