<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Frontend\ChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function __construct(
        protected ChatbotService $chatbot,
    ) {}

    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:500'],
        ]);

        return response()->json(['status' => true] + $this->chatbot->reply($validated['message']));
    }

    public function history(): JsonResponse
    {
        return response()->json(['status' => true, 'messages' => $this->chatbot->history()]);
    }

    public function reset(): JsonResponse
    {
        $this->chatbot->reset();

        return response()->json(['status' => true]);
    }
}
