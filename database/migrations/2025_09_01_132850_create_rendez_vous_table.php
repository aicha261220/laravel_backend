<?php
// database/migrations/005_create_rendez_vous_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('rendez_vous', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('patients');
            $table->foreignId('medecin_id')->constrained('medecins');
            $table->datetime('date_heure');
            $table->integer('duree')->default(30); // en minutes
            $table->text('motif')->nullable();
            $table->enum('statut', ['en_attente', 'confirme', 'annule', 'termine'])->default('en_attente');
            $table->enum('type_paiement', ['en_ligne', 'au_cabinet'])->default('au_cabinet');
            $table->enum('statut_paiement', ['en_attente', 'paye', 'rembourse'])->default('en_attente');
            $table->decimal('montant', 10, 2)->default(0);
            $table->text('notes_medecin')->nullable();
            $table->timestamp('confirme_at')->nullable();
            $table->timestamp('annule_at')->nullable();
            $table->string('reference')->unique();
            $table->timestamps();

            $table->index(['patient_id', 'statut']);
            $table->index(['medecin_id', 'date_heure']);
            $table->index(['date_heure', 'statut']);
        });
    }


    public function down()
    {
        Schema::dropIfExists('rendez_vous');
    }
};
