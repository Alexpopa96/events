<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\County;
use App\Models\Listing;
use App\Models\Locality;
use App\Models\ProviderProfile;
use App\Models\ProviderSubscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use Database\Seeders\Concerns\SeedsListingPhotos;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CategoriesAcrossCountiesSeeder extends Seeder
{
    use SeedsListingPhotos;

    /** Providers created per category, each in a different county. */
    private const PROVIDERS_PER_CATEGORY = 8;

    /** County name => main locality (names as imported by LocalitySeeder). */
    private const COUNTIES = [
        'Cluj' => 'Cluj-Napoca',
        'Timis' => 'Timisoara',
        'Iasi' => 'Iasi',
        'Brasov' => 'Brasov',
        'Constanta' => 'Constanta',
        'Sibiu' => 'Sibiu',
        'Bihor' => 'Oradea',
        'Arad' => 'Arad',
        'Prahova' => 'Ploiesti',
        'Dolj' => 'Craiova',
        'Galati' => 'Galati',
        'Mures' => 'Targu Mures',
        'Suceava' => 'Suceava',
        'Bacau' => 'Bacau',
        'Arges' => 'Pitesti',
        'Maramures' => 'Baia Mare',
        'Alba' => 'Alba Iulia',
        'Hunedoara' => 'Deva',
        'Neamt' => 'Piatra Neamt',
        'Satu Mare' => 'Satu Mare',
        'Bucuresti' => 'Sector 3',
        'Ilfov' => null,
        'Valcea' => 'Ramnicu Valcea',
        'Buzau' => 'Buzau',
    ];

    /** Overrides the HTTP stock-photo download so seeding stays fast and offline. */
    private function fetchStockPhoto(string $seed): ?string
    {
        return null;
    }

    public function run(): void
    {
        $plans = SubscriptionPlan::whereIn('slug', ['gratuit', 'standard', 'premium'])->get()->values();
        $counties = collect(self::COUNTIES)->keys()->values();
        $categoryIndex = 0;

        foreach ($this->catalog() as $slug => $config) {
            $category = Category::where('slug', $slug)->first();

            if (! $category) {
                continue;
            }

            for ($i = 0; $i < self::PROVIDERS_PER_CATEGORY; $i++) {
                // Offsetting by category keeps every county busy across categories.
                $countyName = $counties[($categoryIndex + $i * 3) % $counties->count()];
                $this->seedProvider($category, $config, $countyName, $i, $plans);
            }

            $categoryIndex++;

            // Listings from the other catalog seeders get the same highlights, so every card shows them.
            Listing::where('category_id', $category->id)
                ->where(fn ($query) => $query->whereNull('benefits')->orWhere('benefits', '[]'))
                ->update(['benefits' => json_encode($config['benefits'], JSON_UNESCAPED_UNICODE)]);
        }
    }

    private function seedProvider(Category $category, array $config, string $countyName, int $i, $plans): void
    {
        $county = County::where('name', $countyName)->first();

        if (! $county) {
            return;
        }

        $locality = (self::COUNTIES[$countyName] ? Locality::where('county_id', $county->id)->where('name', self::COUNTIES[$countyName])->first() : null)
            ?? Locality::where('county_id', $county->id)->orderBy('name')->first();

        $city = $locality?->name ?? $countyName;
        $prefix = $config['names'][$i % count($config['names'])];
        $company = "{$prefix} {$city}";
        $companySlug = Str::slug($company);
        $phone = '07'.(20 + ($i % 5)).sprintf('%06d', crc32($companySlug) % 1000000);

        $user = User::firstOrCreate(
            ['email' => "{$companySlug}@seed.evenimente.test"],
            ['name' => "Reprezentant {$company}", 'password' => Hash::make('furnizor2026'), 'phone' => $phone, 'status' => true]
        );
        $user->syncRoles(['furnizor']);

        $profile = ProviderProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'company_name' => $company,
                'cui' => sprintf('%08d', 50000000 + (crc32($companySlug) % 9000000)),
                'slug' => $companySlug,
                'description' => $config['description']." Activăm în județul {$countyName} și împrejurimi.",
                'phone' => $phone,
                'whatsapp' => $phone,
                'email' => "contact@{$companySlug}.ro",
                'address' => 'Strada Principală '.(10 + $i * 7),
                'county_id' => $county->id,
                'locality_id' => $locality?->id,
                'status' => 'active',
                'approved_at' => now()->subDays(random_int(5, 300)),
            ]
        );
        $profile->update(['profile_completion_score' => $profile->calculateProfileCompletionScore()]);

        // Roughly every third provider is ANAF-verified, so the trust badge shows on some cards.
        if ($i % 3 === 0 && ! $profile->isAnafVerified()) {
            $profile->forceFill(['anaf_verified_at' => now()->subDays(random_int(10, 200))])->save();
        }

        if ($plans->isNotEmpty()) {
            ProviderSubscription::firstOrCreate(
                ['provider_profile_id' => $profile->id],
                [
                    'subscription_plan_id' => $plans[$i % $plans->count()]->id,
                    'status' => 'active',
                    'starts_at' => now()->subDays(random_int(5, 60)),
                    'ends_at' => now()->addDays(random_int(10, 90)),
                ]
            );
        }

        foreach ($config['listings'] as $n => $template) {
            // Vary prices a little per provider so sorting/filtering has something to chew on.
            $factor = 0.85 + (($i * 3 + $n) % 7) * 0.05;
            $price = isset($template['price']) ? (int) (round($template['price'] * $factor / 50) * 50) : null;

            $listing = Listing::firstOrCreate(
                ['slug' => Str::slug("{$company} {$template['title']}")],
                [
                    'benefits' => $config['benefits'],
                    'serves_nationwide' => ($i + $n) % 5 === 0,
                    'provider_profile_id' => $profile->id,
                    'category_id' => $category->id,
                    'title' => $template['title'],
                    'description' => $template['description'],
                    'price_type' => $template['type'],
                    'price_from' => $price,
                    'currency' => 'RON',
                    'county_id' => $county->id,
                    'locality_id' => $locality?->id,
                    'status' => 'published',
                    'published_at' => now()->subDays(random_int(1, 120)),
                ]
            );

            if (empty($listing->benefits)) {
                $listing->update(['benefits' => $config['benefits'], 'serves_nationwide' => ($i + $n) % 5 === 0]);
            }

            if ($n === 0) {
                $this->attachGalleryPhotos($listing);
            }
        }
    }

    private function catalog(): array
    {
        return [
            'fotograf' => [
                'benefits' => ['Galerie online privată', 'Poze editate profesional', 'Livrare în maximum 14 zile'],
                'names' => ['Studio Lumina', 'Foto Moments', 'Clic & Poveste', 'Atelier Foto', 'Cadru Perfect', 'Foto Emoție', 'Lens Story', 'Portret Studio'],
                'description' => 'Fotografie de nuntă, botez și evenimente private, cu editare atentă și livrare în galerie online.',
                'listings' => [
                    ['title' => 'Pachet foto nuntă', 'description' => 'Acoperire completă, 2 fotografi, peste 500 de poze editate și galerie privată.', 'type' => 'starting_from', 'price' => 3500],
                    ['title' => 'Ședință foto botez', 'description' => 'Fotografii naturale la biserică și la petrecere, livrare în 10 zile.', 'type' => 'fixed', 'price' => 900],
                ],
            ],
            'videograf' => [
                'benefits' => ['Filmare 4K cu dronă la cerere', 'Highlight de 5 minute', 'Montaj profesional inclus'],
                'names' => ['Cine Story', 'Film Emoție', 'Motion Weddings', 'Video Atelier', 'Frame by Frame', 'Reel Moments', 'Drone & Film', 'Cinema Nuntă'],
                'description' => 'Filmări cinematice pentru nunți și evenimente, cu montaj profesional și dronă.',
                'listings' => [
                    ['title' => 'Film de nuntă cinematic', 'description' => 'Filmare full day, highlight de 5 minute și film complet.', 'type' => 'starting_from', 'price' => 3200],
                    ['title' => 'Trailer eveniment', 'description' => 'Montaj scurt pentru social media, livrat în 48 de ore.', 'type' => 'fixed', 'price' => 500],
                ],
            ],
            'dj' => [
                'benefits' => ['Aparatură și lumini incluse', 'Playlist personalizat', 'Peste 10 ani de experiență'],
                'names' => ['DJ Pulse', 'Party Beat', 'DJ Groove', 'Sound Fiesta', 'DJ Vibe', 'Night Mix', 'Rhythm Events', 'DJ Spark'],
                'description' => 'DJ cu experiență pentru nunți, majorate și petreceri private, cu playlist personalizat.',
                'listings' => [
                    ['title' => 'DJ nuntă full night', 'description' => 'Muzică non-stop, aparatură inclusă, lumini și efecte de fum greu.', 'type' => 'fixed', 'price' => 2200],
                    ['title' => 'DJ petrecere privată', 'description' => 'Pachet de 5 ore pentru majorate și aniversări.', 'type' => 'per_hour', 'price' => 250],
                ],
            ],
            'formatie' => [
                'benefits' => ['Repertoriu variat, la cerere', 'Aparatură proprie', 'Solist vocal inclus'],
                'names' => ['Formația Armonia', 'Trupa Live Event', 'Band Festiv', 'Taraf & Co', 'Acord Band', 'Vocal Mix', 'Orchestra Gală', 'Formația Soare'],
                'description' => 'Formație live cu repertoriu variat: muzică populară, pop, retro și petrecere.',
                'listings' => [
                    ['title' => 'Formație nuntă (5 membri)', 'description' => 'Program live de 6 ore, solist vocal, aparatură proprie.', 'type' => 'starting_from', 'price' => 4500],
                    ['title' => 'Cântăreț cununie și cocktail', 'description' => 'Muzică live acustică pentru ceremonie și primirea invitaților.', 'type' => 'fixed', 'price' => 1200],
                ],
            ],
            'mc' => [
                'benefits' => ['Jocuri și momente interactive', 'Scenariu personalizat', 'Experiență la sute de evenimente'],
                'names' => ['MC Charisma', 'Prezentator Eveniment', 'MC Smile', 'Gazda Petrecerii', 'MC Moments', 'Voce Festivă', 'MC Elegant', 'Animator & MC'],
                'description' => 'Maestru de ceremonii și prezentator, cu jocuri, momente speciale și multă energie.',
                'listings' => [
                    ['title' => 'MC nuntă', 'description' => 'Conducerea evenimentului de la intrarea mirilor până la tort.', 'type' => 'fixed', 'price' => 1500],
                    ['title' => 'Prezentator gală / corporate', 'description' => 'Moderare profesionistă pentru evenimente corporate.', 'type' => 'on_request'],
                ],
            ],
            'wedding-planner' => [
                'benefits' => ['Consultanță gratuită inițială', 'Furnizori verificați', 'Coordonare în ziua evenimentului'],
                'names' => ['Dream Wedding', 'Plan & Petrece', 'Evenimente Fără Griji', 'Wedding Atelier', 'Ziua Perfectă', 'Event Harmony', 'Nuntă La Cheie', 'Bliss Planner'],
                'description' => 'Organizare nunți și botezuri de la concept la ultima dans, cu furnizori verificați.',
                'listings' => [
                    ['title' => 'Organizare nuntă completă', 'description' => 'Planificare integrală, coordonare furnizori și supervizare în ziua evenimentului.', 'type' => 'starting_from', 'price' => 5000],
                    ['title' => 'Coordonare în ziua nunții', 'description' => 'Un coordonator dedicat care se ocupă de tot în ziua evenimentului.', 'type' => 'fixed', 'price' => 1800],
                ],
            ],
            'restaurant' => [
                'benefits' => ['Meniu personalizabil', 'Parcare gratuită', 'Open bar disponibil'],
                'names' => ['Restaurant Casa Bună', 'Restaurant Belvedere', 'Terasa Grădina', 'Restaurant Panoramic', 'Casa Festivă', 'Restaurant Regal', 'Bistro Evenimente', 'Restaurant La Conac'],
                'description' => 'Restaurant cu meniuri personalizate pentru nunți, botezuri și evenimente corporate.',
                'listings' => [
                    ['title' => 'Meniu nuntă', 'description' => 'Meniu complet cu aperitive, fel principal, desert și open bar.', 'type' => 'starting_from', 'price' => 190],
                    ['title' => 'Meniu botez', 'description' => 'Meniu adaptat pentru copii și adulți, cu tort inclus.', 'type' => 'starting_from', 'price' => 140],
                ],
            ],
            'salon-evenimente' => [
                'benefits' => ['Capacitate până la 300 de persoane', 'Aer condiționat și parcare', 'Terasă exterioară'],
                'names' => ['Salon Imperial', 'Conac Grand', 'Sala Cristal', 'Palatul Evenimentelor', 'Salon Primăvara', 'Vila Eleganță', 'Sala Diamant', 'Salon Royal'],
                'description' => 'Sală spațioasă, aer condiționat, parcare și terasă pentru evenimente de până la 300 de persoane.',
                'listings' => [
                    ['title' => 'Închiriere sală nuntă', 'description' => 'Sală de până la 250 de persoane, decor de bază și personal de sală incluse.', 'type' => 'starting_from', 'price' => 6000],
                    ['title' => 'Închiriere sală botez / aniversare', 'description' => 'Sală intimă pentru 60–100 de invitați.', 'type' => 'starting_from', 'price' => 2500],
                ],
            ],
            'decor' => [
                'benefits' => ['Vizită și machetă gratuită', 'Montaj și demontaj incluse', 'Flori naturale sau artificiale'],
                'names' => ['Decor Visuri', 'Flori & Idei', 'Atelier Decor', 'Eveniment Chic', 'Decor Boem', 'Arc & Petale', 'Design Festiv', 'Decor Rustic'],
                'description' => 'Decorațiuni tematice și aranjamente de sală pentru nunți și botezuri.',
                'listings' => [
                    ['title' => 'Decor sală nuntă', 'description' => 'Aranjament mese, prezidiu, arcadă și iluminat ambiental.', 'type' => 'starting_from', 'price' => 2800],
                    ['title' => 'Decor botez tematic', 'description' => 'Colț foto, baloane și decor pentru masa dulce.', 'type' => 'fixed', 'price' => 1200],
                ],
            ],
            'florist' => [
                'benefits' => ['Flori proaspete de sezon', 'Livrare la locație', 'Probă de buchet'],
                'names' => ['Floraria Trandafir', 'Flori de Mai', 'Atelier Floral', 'Buchet Fericit', 'Petale', 'Floraria Magnolia', 'Garden Flowers', 'Flori & Emoții'],
                'description' => 'Buchete de mireasă, aranjamente de masă și cununii florale din flori proaspete.',
                'listings' => [
                    ['title' => 'Buchet mireasă + nași', 'description' => 'Buchet de mireasă, butoniere și aranjamente pentru nași.', 'type' => 'fixed', 'price' => 600],
                    ['title' => 'Aranjamente florale mese', 'description' => 'Centrepiece-uri florale pentru mesele invitaților.', 'type' => 'starting_from', 'price' => 12],
                ],
            ],
            'torturi' => [
                'benefits' => ['Degustare înainte de comandă', 'Ingrediente naturale', 'Livrare la locație'],
                'names' => ['Cofetăria Dulce', 'Torturi de Poveste', 'Atelier Zahăr', 'Tort & Co', 'Dulciuri de Casă', 'Cofetăria Regală', 'Sweet Cake', 'Tortul Tău'],
                'description' => 'Torturi personalizate pentru nunți, botezuri și aniversări, cu ingrediente naturale.',
                'listings' => [
                    ['title' => 'Tort de nuntă (3 etaje)', 'description' => 'Tort personalizat, aproximativ 100 de porții, la alegere.', 'type' => 'starting_from', 'price' => 1200],
                    ['title' => 'Tort botez / aniversare', 'description' => 'Tort tematic pentru copii, cu decor personalizat.', 'type' => 'starting_from', 'price' => 450],
                ],
            ],
            'candy-bar' => [
                'benefits' => ['Decor tematic inclus', 'Servire pe toată durata', 'Sortiment la alegere'],
                'names' => ['Candy Land', 'Dulce Fantezie', 'Sweet Table', 'Candy Bar Deluxe', 'Prăjituri & Povești', 'Masa Dulce', 'Bomboane & Magie', 'Sweet Moments'],
                'description' => 'Candy bar și mese dulci tematice, cu prăjituri, macarons și fructe de sezon.',
                'listings' => [
                    ['title' => 'Candy bar nuntă', 'description' => 'Masă dulce cu 8 sortimente, decor și servire incluse.', 'type' => 'starting_from', 'price' => 1500],
                    ['title' => 'Candy bar botez', 'description' => 'Masă dulce tematică pentru botez, cu prăjituri personalizate.', 'type' => 'fixed', 'price' => 900],
                ],
            ],
            'cabina-foto' => [
                'benefits' => ['Printare instant nelimitată', 'Recuzită inclusă', 'Album digital pentru invitați'],
                'names' => ['Photo Booth', 'Smile Cabin', 'Foto Cabina Fun', 'Click Booth', 'Poze Instant', 'Magic Booth', 'Flash Party', 'Booth Rental'],
                'description' => 'Cabină foto cu printare instant, recuzită și album digital pentru invitați.',
                'listings' => [
                    ['title' => 'Cabină foto 3 ore', 'description' => 'Printare nelimitată, recuzită, fundal personalizat și operator.', 'type' => 'fixed', 'price' => 900],
                    ['title' => 'Cabină foto 5 ore + album', 'description' => 'Pachet complet cu album fizic cu pozele invitaților.', 'type' => 'fixed', 'price' => 1400],
                ],
            ],
            'cabina-360' => [
                'benefits' => ['Slow motion și efecte', 'Partajare instant pe telefon', 'Operator inclus'],
                'names' => ['Video 360 Party', 'Spin Booth', '360 Moments', 'Glam 360', 'Rotate Fun', 'Platforma 360', 'Slow-Mo 360', 'Viral Booth'],
                'description' => 'Platformă video 360° cu slow motion, efecte și livrare instant pe telefon.',
                'listings' => [
                    ['title' => 'Cabină 360 – 3 ore', 'description' => 'Platformă 360, operator, efecte slow-motion și partajare instant.', 'type' => 'fixed', 'price' => 1100],
                    ['title' => 'Cabină 360 – 5 ore', 'description' => 'Pachet extins cu fundal personalizat și filmulețe branduite.', 'type' => 'fixed', 'price' => 1600],
                ],
            ],
            'limuzine' => [
                'benefits' => ['Șofer profesionist', 'Decor floral inclus', 'Bar cu băuturi răcoritoare'],
                'names' => ['Limo Elegance', 'Rent Prestige', 'Auto Gală', 'Limuzine VIP', 'Cortegiu Regal', 'Retro Cars', 'Luxury Ride', 'Mașina Miresei'],
                'description' => 'Limuzine, mașini de lux și retro pentru nunți, cu șofer profesionist.',
                'listings' => [
                    ['title' => 'Mașină mireasă cu șofer', 'description' => 'Mașină decorată cu flori, șofer și transport pentru miri.', 'type' => 'fixed', 'price' => 800],
                    ['title' => 'Limuzină petrecere (8 persoane)', 'description' => 'Limuzină cu bar și lumini pentru petreceri private.', 'type' => 'per_hour', 'price' => 350],
                ],
            ],
            'sonorizare' => [
                'benefits' => ['Tehnician prezent pe tot evenimentul', 'Microfoane wireless', 'Instalare și testare inclusă'],
                'names' => ['Sound Pro', 'Audio Event', 'Sonorizări Profesionale', 'Acustic Studio', 'Bass & Voce', 'Sunet Perfect', 'Audio Arena', 'Mix Sound'],
                'description' => 'Sisteme de sonorizare profesionale pentru ceremonii, concerte și evenimente corporate.',
                'listings' => [
                    ['title' => 'Sonorizare sală (până la 200 pers.)', 'description' => 'Boxe, mixer, microfoane și tehnician pe toată durata evenimentului.', 'type' => 'fixed', 'price' => 1300],
                    ['title' => 'Sonorizare în aer liber', 'description' => 'Sistem de putere mare pentru cununii și evenimente în aer liber.', 'type' => 'starting_from', 'price' => 1800],
                ],
            ],
            'lumini' => [
                'benefits' => ['Efecte personalizate', 'Montaj inclus', 'Fum greu pentru primul dans'],
                'names' => ['Light Show', 'Lumini de Poveste', 'LED Events', 'Glow Design', 'Arhi Lights', 'Spot & Ambient', 'Lumină Festivă', 'Pixel Lights'],
                'description' => 'Iluminat arhitectural, ghirlande luminoase și efecte speciale pentru evenimente.',
                'listings' => [
                    ['title' => 'Iluminat ambiental sală', 'description' => 'Uplight-uri, ghirlande și lumini arhitecturale pentru decor.', 'type' => 'starting_from', 'price' => 1500],
                    ['title' => 'Efecte speciale (fum greu, scântei)', 'description' => 'Fum greu pentru primul dans și artificii reci.', 'type' => 'fixed', 'price' => 700],
                ],
            ],
            'machiaj' => [
                'benefits' => ['Probă de machiaj inclusă', 'Produse premium', 'Deplasare la locație'],
                'names' => ['Make-up Artist', 'Glam by Ana', 'Beauty Studio', 'Face Art', 'Studio Frumusețe', 'Machiaj Profesional', 'Glow Beauty', 'Make-up Atelier'],
                'description' => 'Machiaj de mireasă și de ocazie, cu produse premium și probă inclusă.',
                'listings' => [
                    ['title' => 'Machiaj mireasă + probă', 'description' => 'Machiaj rezistent pe tot parcursul zilei, cu probă înainte de eveniment.', 'type' => 'fixed', 'price' => 700],
                    ['title' => 'Machiaj nașă / invitată', 'description' => 'Machiaj elegant de ocazie, cu produse profesionale.', 'type' => 'fixed', 'price' => 250],
                ],
            ],
            'coafura' => [
                'benefits' => ['Probă de coafură inclusă', 'Accesorii incluse', 'Deplasare la locație'],
                'names' => ['Salon Eleganță', 'Hair Studio', 'Coafuri de Gală', 'Atelier Păr', 'Hair & Style', 'Salon Chic', 'Coafura Miresei', 'Hair Moments'],
                'description' => 'Coafuri pentru mirese, nașe și invitate, cu deplasare la locație.',
                'listings' => [
                    ['title' => 'Coafură mireasă + probă', 'description' => 'Coafură de mireasă cu accesorii și probă prealabilă.', 'type' => 'fixed', 'price' => 600],
                    ['title' => 'Coafură de ocazie', 'description' => 'Coafuri elegante pentru nașe și invitate.', 'type' => 'fixed', 'price' => 200],
                ],
            ],
            'invitatii' => [
                'benefits' => ['Design personalizat', 'Hârtie premium', 'Livrare în 7 zile'],
                'names' => ['Invitații de Poveste', 'Tipar Festiv', 'Atelier Hârtie', 'Card & Co', 'Invitații Personalizate', 'Print Eleganță', 'Hârtia Magică', 'Mărturii & Invitații'],
                'description' => 'Invitații, meniuri, plicuri de bani și materiale tipărite personalizate.',
                'listings' => [
                    ['title' => 'Invitații nuntă personalizate', 'description' => 'Design personalizat, hârtie premium și tipar de calitate.', 'type' => 'starting_from', 'price' => 8],
                    ['title' => 'Pachet complet papetărie nuntă', 'description' => 'Invitații, meniuri, plicuri, place-carduri și bannere.', 'type' => 'starting_from', 'price' => 900],
                ],
            ],
            'cazare' => [
                'benefits' => ['Mic dejun inclus', 'Reduceri pentru grupuri', 'Parcare gratuită'],
                'names' => ['Pensiunea Floare', 'Hotel Central', 'Vila Odihnă', 'Pensiunea La Poarta', 'Hotel Panorama', 'Casa de Oaspeți', 'Hotel Boutique', 'Vila Soare'],
                'description' => 'Cazare confortabilă pentru invitați, cu tarife speciale pentru grupuri.',
                'listings' => [
                    ['title' => 'Cazare invitați (cameră dublă)', 'description' => 'Cameră dublă cu mic dejun, reducere pentru grupuri de peste 10 camere.', 'type' => 'fixed', 'price' => 280],
                    ['title' => 'Apartament pentru miri', 'description' => 'Apartament decorat, cu mic dejun în cameră și late check-out.', 'type' => 'fixed', 'price' => 450],
                ],
            ],
        ];
    }
}
