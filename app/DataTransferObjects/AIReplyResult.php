<?php

namespace App\DataTransferObjects;

readonly class AIReplyResult
{
    public function __construct(
        public string $reply,
        public string $model,
        public int $tokens,
    ) {}
}
