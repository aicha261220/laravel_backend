<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Services\ChatIAService;
use Illuminate\Http\Request;

class ChatIAController extends Controller
{
    protected $chatIAService;

    public function __construct(ChatIAService $chatIAService)
    {
        $this->chatIAService = $chatIAService;
    }

    public function discuter(Request $request)
    {
        $request->validate([
            'message' => 'required|string|max:1000'
        ]);

        try {
            $reponse = $this->chatIAService->genererReponse($request->message);

            return response()->json([
                'success' => true,
                'reponse' => $reponse
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur du service IA',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
