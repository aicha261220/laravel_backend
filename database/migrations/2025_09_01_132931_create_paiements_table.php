<?php
// database/migrations/006_create_paiements_table.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rendez_vous_id')->constrained('rendez_vous');
            $table->foreignId('patient_id')->constrained('patients');
            $table->decimal('montant', 10, 2);
            $table->enum('methode', ['stripe', 'especes', 'carte', 'cheque', 'virement']);
            $table->enum('statut', ['en_attente', 'reussi', 'echoue', 'rembourse']);
            $table->string('transaction_id')->nullable(); // ID Stripe ou autre
            $table->json('donnees_paiement')->nullable(); // Données supplémentaires
            $table->timestamp('paye_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['rendez_vous_id', 'statut']);
            $table->index(['patient_id', 'statut']);
        });
    }
    public function down()
    {
        Schema::dropIfExists('paiements');
    }
};
