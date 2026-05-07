<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GenerateReplyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:5000'],
            'conversation' => ['nullable', 'array', 'max:50'],
            'conversation.*.role' => ['required_with:conversation', 'string', 'in:user,assistant'],
            'conversation.*.content' => ['required_with:conversation', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<int, array{role: string, content: string}>
     */
    public function conversation(): array
    {
        $conversation = $this->validated('conversation', []);

        return collect($conversation)
            ->map(fn (array $item): array => [
                'role' => $item['role'],
                'content' => trim($item['content']),
            ])
            ->filter(fn (array $item): bool => $item['content'] !== '')
            ->values()
            ->all();
    }
}
