<?php
// database/migrations/004_create_medecins_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('medecins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('specialite_id')->constrained('specialites');
            $table->string('numero_ordre');
            $table->text('diplomes')->nullable();
            $table->integer('experience_annees')->default(0);
            $table->text('presentation')->nullable();
            $table->string('cabinet_nom')->nullable();
            $table->text('cabinet_adresse')->nullable();
            $table->json('horaires_travail')->nullable(); // {"lundi": {"debut": "09:00", "fin": "17:00"}}
            $table->integer('duree_consultation')->default(30); // en minutes
            $table->decimal('prix_consultation', 10, 2)->default(0);
            $table->boolean('accepte_paiement_ligne')->default(true);
            $table->boolean('disponible')->default(true);
            $table->timestamps();

            $table->index(['specialite_id', 'disponible']);
            $table->unique('numero_ordre');
        });
    }

    public function down()
    {
        Schema::dropIfExists('medecins');
    }
};
