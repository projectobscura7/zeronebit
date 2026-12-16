<?php

namespace App\Ai\Contracts;

interface PromptInterface
{
    /** The content type this prompt generates (camera_review, lens_review, etc.) */
    public function type(): string;

    /** Current prompt version for tracking */
    public function version(): string;

    /** System prompt (instructions, rules, format requirements) */
    public function systemPrompt(array $context = []): string;

    /** User prompt (the actual task with product data) */
    public function userPrompt(array $data): string;

    /** Expected JSON schema for validation */
    public function jsonSchema(): array;
}
