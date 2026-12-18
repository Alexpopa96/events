<?php

namespace App\Support\Assistant;

use Anthropic\Beta\Messages\BetaRawContentBlockDeltaEvent;
use Anthropic\Beta\Messages\BetaTextDelta;
use Anthropic\Beta\Messages\BetaToolUseBlock;
use Anthropic\Client;
use Anthropic\Lib\Streaming\MessageAccumulator;
use Closure;

class ClaudeModel implements Model
{
    public function turn(string $system, array $tools, array $messages, Closure $onText): array
    {
        $model = config('services.anthropic.model');
        // Server-side refusal fallback is not offered for Haiku.
        $fallback = str_contains($model, 'haiku') ? [] : [
            'fallbacks' => 'default',
            'betas' => ['server-side-fallback-2026-07-01'],
        ];

        $stream = (new Client(apiKey: config('services.anthropic.key')))->beta->messages->createStream(...[
            'model' => $model,
            'maxTokens' => 8000,
            'system' => $system,
            'tools' => $tools,
            'messages' => $messages,
            'outputConfig' => ['effort' => config('services.anthropic.effort')],
            'cacheControl' => ['type' => 'ephemeral'],
            ...$fallback,
        ]);

        $accumulator = MessageAccumulator::forBetaMessages();

        foreach ($stream as $event) {
            $accumulator->accumulate($event);

            if ($event instanceof BetaRawContentBlockDeltaEvent && $event->delta instanceof BetaTextDelta) {
                $onText($event->delta->text);
            }
        }

        $message = $accumulator->message();
        $calls = [];

        foreach ($message->content as $block) {
            if ($block instanceof BetaToolUseBlock) {
                $calls[] = ['id' => $block->id, 'name' => $block->name, 'input' => (array) $block->input];
            }
        }

        return ['stop' => $message->stopReason, 'content' => $message->content, 'calls' => $calls];
    }
}
