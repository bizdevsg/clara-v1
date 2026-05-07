<?php

namespace App\Services;

use App\DataTransferObjects\AIReplyResult;
use App\Exceptions\AIServiceException;
use App\Models\AiLog;
use App\Models\AiSetting;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Throwable;

class AIService
{
    /**
     * @param  array<int, array{role: string, content: string}>  $conversation
     */
    public function generateReply(string $message, array $conversation, string $ipAddress): AIReplyResult
    {
        $settings = AiSetting::current();
        $apiKey = $settings->openai_api_key ?: config('services.openai.api_key');
        $model = $settings->ai_model ?: config('ai.defaults.model');

        if (! is_string($apiKey) || $apiKey === '') {
            $this->logAttempt(
                incomingMessage: $message,
                aiReply: null,
                model: $model,
                tokens: null,
                ipAddress: $ipAddress,
            );

            throw new AIServiceException('AI service is not configured yet.', 503);
        }

        try {
            $response = Http::baseUrl((string) config('services.openai.base_url'))
                ->timeout((int) config('services.openai.timeout'))
                ->acceptJson()
                ->asJson()
                ->withToken($apiKey)
                ->post('/chat/completions', [
                    'model' => $model,
                    'messages' => $this->buildMessages(
                        systemPrompt: $settings->system_prompt ?: config('ai.defaults.system_prompt'),
                        conversation: $conversation,
                        message: $message,
                    ),
                    'temperature' => (float) ($settings->temperature ?? config('ai.defaults.temperature')),
                    'max_completion_tokens' => (int) ($settings->max_tokens ?? config('ai.defaults.max_tokens')),
                ])
                ->throw()
                ->json();
        } catch (RequestException $exception) {
            $this->logAttempt(
                incomingMessage: $message,
                aiReply: null,
                model: $model,
                tokens: null,
                ipAddress: $ipAddress,
            );

            report($exception);

            throw new AIServiceException('Unable to reach the AI provider right now.', 502, $exception);
        } catch (Throwable $exception) {
            $this->logAttempt(
                incomingMessage: $message,
                aiReply: null,
                model: $model,
                tokens: null,
                ipAddress: $ipAddress,
            );

            report($exception);

            throw new AIServiceException('Unable to generate an AI reply right now.', 500, $exception);
        }

        $reply = $this->extractReply($response['choices'][0]['message']['content'] ?? null);
        $tokens = (int) data_get($response, 'usage.total_tokens', 0);
        $responseModel = (string) data_get($response, 'model', $model);

        if ($reply === '') {
            $this->logAttempt(
                incomingMessage: $message,
                aiReply: null,
                model: $responseModel,
                tokens: $tokens,
                ipAddress: $ipAddress,
            );

            throw new AIServiceException('AI provider returned an empty reply.', 502);
        }

        $this->logAttempt(
            incomingMessage: $message,
            aiReply: $reply,
            model: $responseModel,
            tokens: $tokens,
            ipAddress: $ipAddress,
        );

        return new AIReplyResult(
            reply: $reply,
            model: $responseModel,
            tokens: $tokens,
        );
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $conversation
     * @return array<int, array{role: string, content: string}>
     */
    protected function buildMessages(string $systemPrompt, array $conversation, string $message): array
    {
        $messages = [];

        if ($systemPrompt !== '') {
            $messages[] = [
                'role' => 'developer',
                'content' => $systemPrompt,
            ];
        }

        foreach ($conversation as $item) {
            $messages[] = [
                'role' => $item['role'],
                'content' => $item['content'],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $message,
        ];

        return $messages;
    }

    protected function extractReply(mixed $content): string
    {
        if (is_string($content)) {
            return trim($content);
        }

        if (! is_array($content)) {
            return '';
        }

        return collect($content)
            ->pluck('text')
            ->filter(fn (mixed $value): bool => is_string($value) && trim($value) !== '')
            ->implode("\n");
    }

    protected function logAttempt(
        string $incomingMessage,
        ?string $aiReply,
        string $model,
        ?int $tokens,
        string $ipAddress,
    ): void {
        AiLog::query()->create([
            'incoming_message' => $incomingMessage,
            'ai_reply' => $aiReply,
            'model' => $model,
            'tokens' => $tokens,
            'ip_address' => $ipAddress,
        ]);
    }
}
