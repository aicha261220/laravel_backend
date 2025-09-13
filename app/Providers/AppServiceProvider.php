<?php
// app/Providers/AppServiceProvider.php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Enregistrer les services personnalisés
        $this->app->singleton(\App\Services\StripeService::class, function ($app) {
            return new \App\Services\StripeService();
        });

        $this->app->singleton(\App\Services\QRCodeService::class, function ($app) {
            return new \App\Services\QRCodeService();
        });

        $this->app->bind(\App\Services\PDFService::class, function ($app) {
            return new \App\Services\PDFService($app->make(\App\Services\QRCodeService::class));
        });

        $this->app->singleton(\App\Services\ChatIAService::class, function ($app) {
            return new \App\Services\ChatIAService();
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Configuration de la longueur des clés par défaut pour les anciennes versions de MySQL
        Schema::defaultStringLength(191);

        // Configuration Sanctum
        Sanctum::usePersonalAccessTokenModel(\Laravel\Sanctum\PersonalAccessToken::class);

        // Configuration des observateurs de modèles
        $this->registerModelObservers();

        // Configuration des validateurs personnalisés
        $this->registerCustomValidators();

        // Configuration des macros
        $this->registerMacros();
    }

    /**
     * Enregistrer les observateurs de modèles
     */
    private function registerModelObservers(): void
    {
        // Observer pour les rendez-vous
        \App\Models\RendezVous::observe(\App\Observers\RendezVousObserver::class);

        // Observer pour les paiements
        \App\Models\Paiement::observe(\App\Observers\PaiementObserver::class);
    }

    /**
     * Enregistrer les validateurs personnalisés
     */
    private function registerCustomValidators(): void
    {
        // Validateur pour vérifier si un créneau est disponible
        \Validator::extend('available_slot', function ($attribute, $value, $parameters, $validator) {
            if (count($parameters) !== 1) {
                return false;
            }

            $medecinId = $parameters[0];
            $dateTime = \Carbon\Carbon::parse($value);

            $medecin = \App\Models\Medecin::find($medecinId);

            return $medecin && $medecin->estDisponible(
                    $dateTime->toDateString(),
                    $dateTime->toTimeString()
                );
        });

        \Validator::replacer('available_slot', function ($message, $attribute, $rule, $parameters) {
            return 'Ce créneau n\'est pas disponible.';
        });

        // Validateur pour vérifier le numéro de téléphone sénégalais
        \Validator::extend('senegal_phone', function ($attribute, $value, $parameters, $validator) {
            return preg_match('/^(\+221|221)?[0-9]{9}$/', $value);
        });

        \Validator::replacer('senegal_phone', function ($message, $attribute, $rule, $parameters) {
            return 'Le numéro de téléphone doit être un numéro sénégalais valide.';
        });
    }

    /**
     * Enregistrer les macros utiles
     */
    private function registerMacros(): void
    {
        // Macro pour formater les montants en FCFA
        \Illuminate\Support\Collection::macro('formatCurrency', function ($column = 'montant') {
            return $this->map(function ($item) use ($column) {
                if (is_array($item)) {
                    $item[$column . '_formatte'] = number_format($item[$column], 0, ',', ' ') . ' FCFA';
                } elseif (is_object($item)) {
                    $item->{$column . '_formatte'} = number_format($item->$column, 0, ',', ' ') . ' FCFA';
                }
                return $item;
            });
        });

        // Macro pour formater les dates en français
        \Carbon\Carbon::macro('toFrenchDate', function () {
            return $this->locale('fr')->isoFormat('dddd D MMMM YYYY');
        });

        \Carbon\Carbon::macro('toFrenchDateTime', function () {
            return $this->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm');
        });
    }
}
