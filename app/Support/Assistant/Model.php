<?php

namespace App\Support\Assistant;

use Closure;

/** One request to the language model. Faked in tests. */
interface Model
{
    /**
     * @param  Closure(string): void  $onText  receives the reply as it is written
     * @return array{stop: ?string, content: mixed, calls: list<array{id: string, name: string, input: array}>}
     */
    public function turn(string $system, array $tools, array $messages, Closure $onText): array;
}
