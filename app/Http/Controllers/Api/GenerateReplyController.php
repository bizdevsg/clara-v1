<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AIServiceException;
use App\Http\Controllers\Controller;
use App\Http\Requests\GenerateReplyRequest;
use App\Services\AIService;
use Illuminate\Http\JsonResponse;

class GenerateReplyController extends Controller
{
    public function __invoke(GenerateReplyRequest $request, AIService $aiService): JsonResponse
    {
        try {
            $result = $aiService->generateReply(
                message: $request->string('message')->toString(),
                conversation: $request->conversation(),
                ipAddress: $request->ip() ?? 'unknown',
            );
        } catch (AIServiceException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->status);
        }

        return response()->json([
            'success' => true,
            'reply' => $result->reply,
            'model' => $result->model,
            'tokens' => $result->tokens,
        ]);
    }
}
