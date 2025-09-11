<?php
// File: app/Http/Controllers/Api/V1/ChatbotController.php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\GroqService;
use App\Services\TransactionService; // <-- IMPORT TransactionService
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ChatbotController extends Controller
{
    public function handleMessage(Request $request, GroqService $groq, TransactionService $transactionService) // <-- Inject TransactionService
    {
        $validated = $request->validate([
            'sender' => 'required|string',
            'message' => 'required|string',
        ]);

        $aiResponse = $groq->analyze($validated['message']);

        if (!$aiResponse) {
            return response()->json(['reply' => 'Maaf, AI sedang sibuk. Coba lagi nanti.'], 500);
        }

        // Serahkan pemrosesan dan penyimpanan ke TransactionService
        $replyMessage = $transactionService->process($aiResponse, $validated['sender']);

        // Kembalikan pesan konfirmasi
        return response()->json([
            'status' => 'success',
            'reply' => $replyMessage,
        ]);
    }
}
