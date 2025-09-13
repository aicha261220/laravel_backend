<?php
// database/migrations/002_create_specialites_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('specialites', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->string('icone')->nullable();
            $table->decimal('prix_consultation', 10, 2)->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index('nom');
        });
    }
    public function down()
    {
        Schema::dropIfExists('specialites');
    }
};
