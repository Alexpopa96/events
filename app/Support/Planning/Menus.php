<?php

namespace App\Support\Planning;

use App\Models\ClientEvent;
use App\Models\EventGuest;
use Illuminate\Validation\ValidationException;

class Menus
{
    /** What everybody gets unless something else is asked for. */
    public const DEFAULT = 'Normal';

    /** The special menus guests can ask for instead; none outside the package. */
    public static function options(ClientEvent $event): array
    {
        return $event->hasPlus()
            ? collect($event->menu_options)->reject(fn (string $option) => self::isDefault($option))->values()->all()
            : [];
    }

    public static function isDefault(string $option): bool
    {
        return mb_strtolower(trim($option)) === mb_strtolower(self::DEFAULT);
    }

    /**
     * Keeps the portions of the offered options and checks there is at most one per person.
     *
     * @return array<string, int>|null
     */
    public static function portions(ClientEvent $event, ?array $input, int $people): ?array
    {
        $portions = collect($input)
            ->only(self::options($event))
            ->map(fn ($count) => max(0, (int) $count))
            ->filter()
            ->all();

        if (array_sum($portions) > $people) {
            throw ValidationException::withMessages(['menu' => 'Ai ales mai multe meniuri decât persoane.']);
        }

        return $portions ?: null;
    }

    /** Portions per menu across the guests still expected, the default one first. */
    public static function totals(ClientEvent $event): array
    {
        $guests = $event->guests()->where('status', '!=', EventGuest::NO)->get();

        $special = collect(self::options($event))
            ->map(fn (string $option) => ['name' => $option, 'count' => (int) $guests->sum(fn (EventGuest $guest) => $guest->menu[$option] ?? 0)]);

        $rest = max(0, $guests->sum(fn (EventGuest $guest) => $guest->seats()) - $special->sum('count'));

        return $special->prepend(['name' => self::DEFAULT, 'count' => $rest])->values()->all();
    }

    /** One guest's portions in words, those not asked otherwise counted as the default menu. */
    public static function describe(ClientEvent $event, EventGuest $guest): string
    {
        $special = collect($guest->menu)->only(self::options($event));
        $rest = max(0, $guest->seats() - $special->sum());

        return $special->when($rest > 0, fn ($portions) => $portions->prepend($rest, self::DEFAULT))
            ->map(fn (int $count, string $option) => "{$count} × {$option}")
            ->implode(', ');
    }
}
