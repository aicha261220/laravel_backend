<?php
// database/migrations/007_create_justificatifs_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('justificatifs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rendez_vous_id')->constrained('rendez_vous');
            $table->string('numero_justificatif')->unique();
            $table->string('chemin_fichier');
            $table->string('nom_fichier');
            $table->string('qr_code')->nullable();
            $table->boolean('envoye_email')->default(false);
            $table->timestamp('genere_at');
            $table->timestamps();

            $table->index('numero_justificatif');
            $table->index('rendez_vous_id');
        });
    }
    public function down()
    {
        Schema::dropIfExists('justificatifs');
    }
};
