<?php

namespace App\Support\Assistant;

use App\Models\Category;
use App\Models\ClientEvent;
use App\Models\Listing;
use App\Models\User;
use App\Support\Listings\ListingCardData;
use App\Support\Personalization\ClientHome;
use App\Support\Personalization\Recommendations;
use App\Support\Planning\Budget;
use App\Support\Planning\Checklist;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the assistant may read. Every tool is bound to one event chosen by the server,
 * so nothing the model sends can reach another client's data. All of them only read.
 */
class Tools
{
    /** Cards to show under the reply, collected while the tools run. */
    public array $cards = [];

    public function __construct(private User $user, private ClientEvent $event) {}

    public static function definitions(): array
    {
        $none = ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false];

        return [
            ['name' => 'get_checklist', 'description' => 'Sarcinile evenimentului, cu termene și ce e bifat, întârziat sau scadent în 30 de zile.', 'inputSchema' => $none],
            ['name' => 'get_budget', 'description' => 'Bugetul în lei: total stabilit, angajat, plătit, ofertele acceptate și cheltuielile trecute manual.', 'inputSchema' => $none],
            ['name' => 'get_guests', 'description' => 'Totaluri despre invitați: câți sunt, câți au confirmat, refuzat sau nu au răspuns.', 'inputSchema' => $none],
            ['name' => 'get_services', 'description' => 'Serviciile pe care clientul le caută și stadiul fiecăruia, plus lista categoriilor de furnizori.', 'inputSchema' => $none],
            [
                'name' => 'find_providers',
                'description' => 'Până la 4 anunțuri dintr-o categorie, pentru județul evenimentului și libere la data lui când data e exactă. Clientul le vede ca fișe sub răspuns.',
                'inputSchema' => [
                    'type' => 'object',
                    'properties' => ['category_slug' => ['type' => 'string', 'description' => 'Slug din get_services sau get_checklist']],
                    'required' => ['category_slug'],
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    public function run(string $name, array $input): array
    {
        return match ($name) {
            'get_checklist' => ['tasks' => Checklist::tasks($this->event)->map(
                fn (array $task) => array_intersect_key($task, array_flip(['title', 'category_slug', 'due_date', 'months_before', 'overdue', 'soon', 'done']))
            )->all()],
            'get_budget' => Budget::for($this->event),
            'get_guests' => $this->guests(),
            'get_services' => [
                'wanted' => ClientHome::plan($this->user, $this->event)->values()->all(),
                'categories' => Category::where('is_active', true)->orderBy('position')->pluck('name', 'slug')->all(),
            ],
            'find_providers' => $this->providers((string) ($input['category_slug'] ?? '')),
            default => ['error' => 'Unealtă necunoscută.'],
        };
    }

    /** Totals only: names and phone numbers never leave the application. */
    private function guests(): array
    {
        $guests = $this->event->guests()->get(['status', 'party_size', 'attending']);

        return [
            'invitations' => $guests->count(),
            'people_invited' => $guests->sum('party_size'),
            'people_confirmed' => $guests->where('status', 'yes')->sum('attending'),
            'invitations_declined' => $guests->where('status', 'no')->count(),
            'invitations_without_answer' => $guests->where('status', 'pending')->count(),
        ];
    }

    private function providers(string $slug): array
    {
        $category = Category::where('is_active', true)->where('slug', $slug)->first();

        if (! $category) {
            return ['error' => 'Nu există categoria. Ia slug-ul din get_services.'];
        }

        $ids = [$category->id, ...Category::where('parent_id', $category->id)->pluck('id')];
        $day = $this->event->upcomingDay();

        $query = ListingCardData::withRelations(Listing::query()->publiclyVisible())
            ->whereIn('category_id', $ids)
            ->when($day, fn (Builder $query) => $query->whereDoesntHave(
                'availabilityBlocks', fn (Builder $blocks) => $blocks->whereDate('date', $day)
            ));

        $found = Recommendations::order(Recommendations::nearby($query, $this->event), $this->event)->take(4)->get()->map(fn (Listing $listing) => ListingCardData::from($listing));

        foreach ($found as $listing) {
            $this->cards[$listing['id']] = [
                'title' => $listing['title'],
                'subtitle' => implode(' · ', array_filter([
                    $listing['provider']['company_name'],
                    $listing['price_from'] ? 'de la '.number_format((float) $listing['price_from'], 0, ',', '.').' lei' : null,
                    $listing['rating'] ? '★ '.$listing['rating'] : null,
                ])),
                'image' => $listing['cover_url'],
                'url' => route('listings.show', $listing['slug'], false),
            ];
        }

        return [
            'free_on_event_date' => $day,
            'listings' => $found->map(fn (array $listing) => [
                'title' => $listing['title'],
                'provider' => $listing['provider']['company_name'],
                'price_from' => $listing['price_from'],
                'price_type' => $listing['price_type'],
                'rating' => $listing['rating'],
                'reviews' => $listing['reviews_count'],
                'locality' => $listing['locality'],
            ])->all(),
        ];
    }
}
