<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class ChatIAService
{
    private $apiKey;
    private $baseUrl = 'https://api.openai.com/v1';

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key');
    }

    public function genererReponse($message)
    {
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->post($this->baseUrl . '/chat/completions', [
                'model' => 'gpt-3.5-turbo',
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => 'Tu es un assistant médical virtuel. Tu peux répondre à des questions générales sur la santé, mais tu ne peux pas faire de diagnostic médical. Encourage toujours les utilisateurs à consulter un professionnel de santé pour des problèmes spécifiques. Réponds en français de manière claire et bienveillante.'
                    ],
                    [
                        'role' => 'user',
                        'content' => $message
                    ]
                ],
                'max_tokens' => 500,
                'temperature' => 0.7
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['choices'][0]['message']['content'];
            } else {
                throw new \Exception('Erreur API OpenAI: ' . $response->body());
            }

        } catch (\Exception $e) {
            // Fallback avec réponses prédéfinies
            return $this->reponseParDefaut($message);
        }
    }

    private function reponseParDefaut($message)
    {
        $message = strtolower($message);

        if (str_contains($message, 'rendez-vous') || str_contains($message, 'rdv')) {
            return "Pour prendre un rendez-vous, vous pouvez rechercher un médecin par spécialité dans l'onglet 'Rechercher un médecin'. Sélectionnez ensuite un créneau disponible et choisissez votre mode de paiement.";
        }

        if (str_contains($message, 'paiement')) {
            return "Vous pouvez payer votre consultation en ligne par carte bancaire de manière sécurisée, ou choisir de payer directement au cabinet lors de votre rendez-vous.";
        }

        if (str_contains($message, 'annuler')) {
            return "Pour annuler un rendez-vous, rendez-vous dans votre historique de rendez-vous et cliquez sur le bouton 'Annuler' du rendez-vous concerné.";
        }

        if (str_contains($message, 'justificatif') || str_contains($message, 'pdf')) {
            return "Après votre rendez-vous confirmé, vous pouvez télécharger votre justificatif PDF depuis votre espace patient. Ce document contient tous les détails de votre consultation.";
        }

        if (str_contains($message, 'médecin') || str_contains($message, 'docteur')) {
            return "Vous pouvez rechercher des médecins par spécialité, nom ou ville. Consultez leurs profils pour voir leurs disponibilités et tarifs avant de prendre rendez-vous.";
        }

        return "Je suis là pour vous aider avec vos questions sur la plateforme de rendez-vous médicaux. Vous pouvez me demander comment prendre un rendez-vous, effectuer un paiement, ou toute autre question générale sur la santé. Pour des problèmes médicaux spécifiques, je vous encourage à consulter un professionnel de santé.";
    }
}
