<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\InteractionAction;
use App\Enums\UserRole;
use App\Models\Agency;
use App\Models\Badge;
use App\Models\City;
use App\Models\Country;
use App\Models\PointOfInterest;
use App\Models\Tag;
use App\Models\Tour;
use App\Models\User;
use App\Services\BookingService;
use App\Services\RecommendationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Demo content. The places are real; every person, agency, rating and
 * booking is invented, and all e-mail addresses use the reserved
 * example.com domain, so no real personal data is stored.
 *
 * All demo accounts use the password "password".
 */
class DemoSeeder extends Seeder
{
    /** @var array<string, Tag> */
    private array $tags = [];

    /** @var array<string, City> */
    private array $cities = [];

    /** @var array<string, PointOfInterest> */
    private array $places = [];

    /** @var array<string, User> */
    private array $guides = [];

    public function run(BookingService $bookings, RecommendationService $recommendations): void
    {
        $this->seedTags();
        $this->seedGeography();
        $this->seedPlaces();
        $agencies = $this->seedAccountsAndAgencies();
        $this->seedGuides($agencies);
        $this->seedTours($agencies);
        $this->seedActivity($bookings, $recommendations);
    }

    private function seedTags(): void
    {
        $tags = [
            'Food' => '🍲', 'Wine' => '🍷', 'History' => '🏛️', 'Architecture' => '🏰', 'Art' => '🎨',
            'Nightlife' => '🎶', 'Nature' => '🌿', 'Cycling' => '🚲', 'Photography' => '📷', 'Family' => '🧸',
            'Crafts' => '🧵', 'Music' => '🎻', 'Markets' => '🧺', 'Hidden gems' => '🗝️', 'Coffee' => '☕', 'Spiritual' => '⛪',
        ];

        foreach ($tags as $name => $emoji) {
            $this->tags[$name] = Tag::create(['name' => $name, 'slug' => Str::slug($name), 'emoji' => $emoji]);
        }
    }

    private function seedGeography(): void
    {
        $world = [
            ['Serbia', 'RS', [['Novi Sad', 45.2671, 19.8335], ['Subotica', 46.1005, 19.6651], ['Sremski Karlovci', 45.2025, 19.9340], ['Belgrade', 44.8125, 20.4612]]],
            ['Hungary', 'HU', [['Budapest', 47.4979, 19.0402], ['Szeged', 46.2530, 20.1414]]],
            ['Austria', 'AT', [['Vienna', 48.2082, 16.3738]]],
            ['Italy', 'IT', [['Rome', 41.9028, 12.4964]]],
            ['Portugal', 'PT', [['Lisbon', 38.7223, -9.1393]]],
            ['Japan', 'JP', [['Kyoto', 35.0116, 135.7681]]],
        ];

        foreach ($world as [$name, $code, $cities]) {
            $country = Country::create(['name' => $name, 'code' => $code]);
            foreach ($cities as [$city, $lat, $lng]) {
                $this->cities[$city] = $country->cities()->create(['name' => $city, 'lat' => $lat, 'lng' => $lng]);
            }
        }
    }

    private function seedPlaces(): void
    {
        // [city, name, lat, lng, tags, description]  (coordinates are approximate)
        $places = [
            ['Novi Sad', 'Petrovaradin Fortress', 45.2527, 19.8617, ['History', 'Photography', 'Architecture'], 'The "Gibraltar on the Danube": a huge 18th-century fortress with underground tunnels, artists\' studios and the best sunset view over Novi Sad.'],
            ['Novi Sad', 'Dunavska Street & Old Town', 45.2565, 19.8490, ['Architecture', 'Coffee', 'History'], 'The oldest street in the city, lined with pastel townhouses, bookshops and café terraces that fill up from the first sunny day.'],
            ['Novi Sad', 'Štrand Beach', 45.2377, 19.8459, ['Nature', 'Family'], 'A sandy city beach on the Danube under the Liberty Bridge, loved by locals for swimming, volleyball and lazy afternoons.'],
            ['Novi Sad', 'Fish Market (Riblja pijaca)', 45.2551, 19.8418, ['Markets', 'Food'], 'A busy green market where farmers from the surrounding villages sell cheese, kajmak, smoked meat and seasonal fruit.'],
            ['Novi Sad', 'Chinese Quarter Creative District', 45.2478, 19.8530, ['Art', 'Nightlife', 'Hidden gems'], 'Old factory halls turned into studios, concert venues and murals – the alternative heart of the city.'],
            ['Novi Sad', 'Gallery of Matica Srpska', 45.2540, 19.8440, ['Art', 'History'], 'One of the richest collections of Serbian art from the 16th to the 20th century, in a calm square of three galleries.'],
            ['Novi Sad', 'Fruška Gora National Park', 45.1560, 19.7100, ['Nature', 'Cycling', 'Spiritual'], 'A forested ridge south of the city with hiking and cycling trails, lakes and sixteen Orthodox monasteries.'],
            ['Sremski Karlovci', 'Karlovci Wine Cellars', 45.2030, 19.9335, ['Wine', 'Food', 'History'], 'Family cellars pouring Bermet, the local spiced dessert wine once served at the Viennese court.'],
            ['Sremski Karlovci', 'Patriarchate Court', 45.2023, 19.9343, ['Architecture', 'Spiritual', 'History'], 'A grand 19th-century palace on the baroque main square, next to the Four Lions fountain.'],
            ['Sremski Karlovci', 'Honey & Gingerbread Workshop', 45.2015, 19.9360, ['Crafts', 'Family', 'Food'], 'A small family workshop where traditional gingerbread hearts are still painted by hand.'],
            ['Subotica', 'Subotica City Hall', 46.1003, 19.6656, ['Architecture', 'History', 'Photography'], 'The landmark of Subotica: a colourful Hungarian Art Nouveau town hall with a 45-metre lookout tower.'],
            ['Subotica', 'Subotica Synagogue', 46.1030, 19.6640, ['Architecture', 'Spiritual'], 'One of the finest Art Nouveau synagogues in Europe, restored with its stained glass and painted dome.'],
            ['Subotica', 'Raichle Palace', 46.0975, 19.6680, ['Architecture', 'Art'], 'A playful Art Nouveau mansion with a heart-shaped gate, today a modern art gallery.'],
            ['Subotica', 'Lake Palić', 46.1000, 19.7600, ['Nature', 'Family', 'Cycling'], 'A spa-era lake resort with a long promenade, old villas, a zoo and a flat cycling path around the water.'],
            ['Subotica', 'Palić Wine Road', 46.0900, 19.7900, ['Wine', 'Food'], 'Sandy-soil vineyards and small wineries around Palić and Hajdukovo, known for light whites and Kadarka.'],
            ['Subotica', 'Buvljak Flea Market', 46.0850, 19.6500, ['Markets', 'Hidden gems'], 'A sprawling weekend market where you can find anything from antiques to homemade paprika.'],
            ['Belgrade', 'Kalemegdan Fortress', 44.8231, 20.4500, ['History', 'Photography'], 'The ancient citadel above the meeting point of the Sava and the Danube.'],
            ['Belgrade', 'Skadarlija', 44.8177, 20.4650, ['Food', 'Music', 'Nightlife'], 'A cobbled bohemian street of traditional restaurants with live tamburica bands.'],
            ['Belgrade', 'Savamala Street Art', 44.8130, 20.4520, ['Art', 'Nightlife', 'Hidden gems'], 'Murals, design shops and clubs in old riverside warehouses.'],
            ['Budapest', 'Great Market Hall', 47.4870, 19.0585, ['Markets', 'Food'], 'A 19th-century iron market hall full of paprika, salami and lángos stands.'],
            ['Budapest', 'Ruin Bars of District VII', 47.4970, 19.0630, ['Nightlife', 'Hidden gems'], 'Bars built into abandoned courtyards, furnished with whatever was found.'],
            ['Budapest', "Fisherman's Bastion", 47.5022, 19.0348, ['Architecture', 'Photography'], 'Fairy-tale terraces with the classic panorama of the Danube and Parliament.'],
            ['Szeged', 'Votive Church & Dóm Square', 46.2487, 20.1490, ['Architecture', 'Spiritual', 'Music'], 'A twin-towered brick cathedral on a square that hosts open-air concerts in summer.'],
            ['Vienna', 'Naschmarkt', 48.1985, 16.3630, ['Markets', 'Food'], 'Vienna\'s best-known market: over a hundred stalls of food from around the world.'],
            ['Vienna', 'Traditional Coffee Houses', 48.2100, 16.3660, ['Coffee', 'History'], 'Marble tables, newspapers on wooden holders and cake – a Viennese institution.'],
            ['Rome', 'Trastevere Backstreets', 41.8890, 12.4700, ['Food', 'Hidden gems'], 'Ivy-covered lanes with family trattorias away from the main sights.'],
            ['Rome', 'Testaccio Market', 41.8770, 12.4750, ['Markets', 'Food'], 'The neighbourhood market where Romans actually eat lunch.'],
            ['Lisbon', 'Alfama Fado Houses', 38.7120, -9.1300, ['Music', 'History', 'Nightlife'], 'Tiny taverns in the oldest quarter where fado is sung by candlelight.'],
            ['Lisbon', 'LX Factory', 38.7035, -9.1785, ['Art', 'Crafts', 'Coffee'], 'A former textile factory turned into studios, bookshops and cafés.'],
            ['Kyoto', 'Nishiki Market', 35.0050, 135.7650, ['Food', 'Markets'], 'A narrow covered street known as "Kyoto\'s kitchen".'],
            ['Kyoto', 'Fushimi Inari Shrine', 34.9671, 135.7727, ['Spiritual', 'Photography', 'Nature'], 'Thousands of red torii gates winding up a forested mountain.'],
        ];

        foreach ($places as [$city, $name, $lat, $lng, $tags, $description]) {
            $place = PointOfInterest::create(['city_id' => $this->cities[$city]->id, 'name' => $name, 'lat' => $lat, 'lng' => $lng, 'description' => $description]);
            $place->tags()->attach($this->tagIds($tags));
            $this->places[$name] = $place;
        }
    }

    /** @return array<string, Agency> */
    private function seedAccountsAndAgencies(): array
    {
        $this->user('Demo Tourist', 'tourist@example.com', UserRole::Tourist, onboarded: false);
        $this->user('Demo Admin', 'admin@example.com', UserRole::Admin);

        $agencies = [];
        foreach ([
            ['Panonija Tours', 'agency@example.com', 'A licensed Novi Sad agency that checks and trains local hosts.'],
            ['Subotica Heritage Guides', 'heritage@example.com', 'An association of licensed guides specialised in Art Nouveau heritage.'],
        ] as [$name, $email, $description]) {
            $agency = new Agency(['name' => $name, 'description' => $description]);
            $agency->user_id = $this->user($name, $email, UserRole::Agency)->id;
            $agency->verified_at = now();
            $agency->save();
            $agencies[$name] = $agency;
        }

        return $agencies;
    }

    /** @param  array<string, Agency>  $agencies */
    private function seedGuides(array $agencies): void
    {
        // [name, email, city, headline, languages, years, rating, reviews, badge agency, bio]
        $guides = [
            ['Milica Petrov', 'guide@example.com', 'Novi Sad', 'Market-to-table food walks with a local cook', ['English', 'Serbian', 'German'], 6, 4.9, 87, 'Panonija Tours', 'Born and raised in Novi Sad. I cooked in my family\'s restaurant for years and now I show visitors where we really shop and eat.'],
            ['Stefan Ilić', 'stefan@example.com', 'Novi Sad', 'Street art, studios and the city after dark', ['English', 'Serbian'], 3, 4.6, 31, null, 'Musician and festival volunteer. I know which courtyard has a concert tonight.'],
            ['Jovana Nikolić', 'jovana@example.com', 'Sremski Karlovci', 'Fourth-generation winemaker\'s daughter', ['English', 'Serbian', 'Italian'], 8, 4.8, 64, 'Panonija Tours', 'My family has made Bermet for four generations. I love explaining why it tastes like Christmas.'],
            ['Áron Kovács', 'aron@example.com', 'Subotica', 'Art Nouveau stories from an architecture student', ['English', 'Hungarian', 'Serbian'], 2, 4.7, 22, 'Subotica Heritage Guides', 'I study architecture and grew up among these buildings. I will show you details most people walk past.'],
            ['Emese Tóth', 'emese@example.com', 'Subotica', 'Easy bike rides around Lake Palić', ['English', 'Hungarian', 'German'], 5, 4.5, 40, null, 'Teacher during the week, cyclist at the weekend. My tours are relaxed and family-friendly.'],
            ['Luka Marković', 'luka@example.com', 'Belgrade', 'Belgrade beyond the postcards', ['English', 'Serbian'], 4, 4.4, 18, null, 'A history graduate who prefers side streets to main squares.'],
            ['Dóra Szabó', 'dora@example.com', 'Budapest', 'Markets, ruin bars and Jewish Quarter tales', ['English', 'Hungarian'], 7, 4.8, 120, 'Subotica Heritage Guides', 'Food blogger and licensed guide. I plan every walk around what is in season.'],
            ['Anna Huber', 'anna@example.com', 'Vienna', 'Coffee-house culture with a Viennese', ['English', 'German'], 5, 4.6, 55, null, 'I collect old café stories and cake recommendations.'],
            ['Marco Bianchi', 'marco@example.com', 'Rome', 'Eat like a Roman in Trastevere and Testaccio', ['English', 'Italian'], 9, 4.9, 210, null, 'A third-generation Roman who believes carbonara has exactly four ingredients.'],
            ['Inês Costa', 'ines@example.com', 'Lisbon', 'Fado nights and hidden viewpoints', ['English', 'Portuguese'], 4, 4.7, 73, null, 'I sing fado as a hobby and know the houses where locals go.'],
            ['Yuki Tanaka', 'yuki@example.com', 'Kyoto', 'Quiet Kyoto: markets and shrines at sunrise', ['English', 'Japanese'], 6, 4.9, 98, null, 'Early bird and tea lover. We start before the crowds.'],
        ];

        foreach ($guides as [$name, $email, $city, $headline, $languages, $years, $rating, $reviews, $agency, $bio]) {
            $user = $this->user($name, $email, UserRole::Guide, bio: $bio);
            $profile = $user->guideProfile()->make(['city_id' => $this->cities[$city]->id, 'headline' => $headline, 'languages' => $languages, 'years_experience' => $years]);
            $profile->rating_avg = $rating;
            $profile->rating_count = $reviews;
            $profile->save();

            if ($agency !== null) {
                Badge::create(['guide_id' => $user->id, 'agency_id' => $agencies[$agency]->id, 'granted_at' => now()->subMonths(3)]);
            }

            $this->guides[$name] = $user;
        }
    }

    /** @param  array<string, Agency>  $agencies */
    private function seedTours(array $agencies): void
    {
        // [guide, city, title, type, minutes, price €, max people, tags, stops, description, agency?]
        $tours = [
            ['Milica Petrov', 'Novi Sad', 'Novi Sad Market Breakfast & Home Cooking', 'private', 240, 95, 6, ['Food', 'Markets', 'Hidden gems'], ['Fish Market (Riblja pijaca)', 'Dunavska Street & Old Town'], 'We shop at the Fish Market with my favourite farmers, then cook a Vojvodina lunch together in my kitchen.', null],
            ['Milica Petrov', 'Novi Sad', 'Old Town Bites: a Tasting Walk', 'group', 150, 28, 10, ['Food', 'History', 'Coffee'], ['Dunavska Street & Old Town', 'Fish Market (Riblja pijaca)'], 'Six tastings in two and a half hours: burek, kajmak, strudel and a proper Turkish coffee, with the stories behind them.', null],
            ['Stefan Ilić', 'Novi Sad', 'Chinese Quarter: Murals, Studios & Live Music', 'group', 180, 20, 12, ['Art', 'Nightlife', 'Music', 'Hidden gems'], ['Chinese Quarter Creative District'], 'Meet the artists, see the newest murals and end the evening at a small concert only locals know about.', null],
            ['Stefan Ilić', 'Novi Sad', 'Sunset Photo Walk on Petrovaradin Fortress', 'private', 120, 45, 4, ['Photography', 'History', 'Architecture'], ['Petrovaradin Fortress'], 'The best angles of the fortress and the clock tower at golden hour, plus a peek into the artists\' studios.', null],
            ['Jovana Nikolić', 'Sremski Karlovci', 'Bermet & Baroque: Karlovci Wine Afternoon', 'group', 210, 35, 10, ['Wine', 'History', 'Food'], ['Karlovci Wine Cellars', 'Patriarchate Court'], 'Three family cellars, six wines and the story of Bermet, the local spiced wine said to have been on the Titanic\'s wine list.', 'Panonija Tours'],
            ['Jovana Nikolić', 'Sremski Karlovci', 'Private Cellar Dinner with the Winemaker', 'private', 180, 140, 8, ['Wine', 'Food', 'Hidden gems'], ['Karlovci Wine Cellars'], 'A slow dinner in our family cellar, paired with wines that are not sold in shops.', null],
            ['Jovana Nikolić', 'Novi Sad', 'Fruška Gora Monasteries & Vineyards by Bike', 'group', 300, 42, 8, ['Cycling', 'Nature', 'Spiritual', 'Wine'], ['Fruška Gora National Park', 'Karlovci Wine Cellars'], 'A gentle 25 km ride through forest and vineyards with two monastery stops and a picnic.', 'Panonija Tours'],
            ['Áron Kovács', 'Subotica', 'Subotica Art Nouveau in Detail', 'group', 150, 18, 12, ['Architecture', 'History', 'Photography'], ['Subotica City Hall', 'Subotica Synagogue', 'Raichle Palace'], 'Ceramic flowers, hidden hearts and stained glass: the three masterpieces of Hungarian Secession and the people who built them.', 'Subotica Heritage Guides'],
            ['Áron Kovács', 'Subotica', 'Sketch the City: Drawing Walk for Beginners', 'private', 180, 60, 4, ['Art', 'Architecture', 'Crafts'], ['Raichle Palace', 'Subotica City Hall'], 'Bring nothing: I provide sketchbooks and show you how to draw a façade in ten minutes.', null],
            ['Emese Tóth', 'Subotica', 'Family Bike Loop around Lake Palić', 'group', 180, 22, 10, ['Cycling', 'Family', 'Nature'], ['Lake Palić'], 'A flat, car-free 17 km loop with a playground stop, ice cream and bird watching.', null],
            ['Emese Tóth', 'Subotica', 'Palić Wine Road Tasting Ride', 'private', 240, 110, 6, ['Wine', 'Cycling', 'Food'], ['Lake Palić', 'Palić Wine Road'], 'We cycle between two small wineries on the sandy vineyards and taste Kadarka straight from the barrel.', null],
            ['Emese Tóth', 'Subotica', 'Flea Market Treasure Hunt', 'group', 120, 12, 8, ['Markets', 'Hidden gems', 'Crafts'], ['Buvljak Flea Market'], 'I teach you how to bargain in three languages and where the real antiques hide.', null],
            ['Luka Marković', 'Belgrade', 'Kalemegdan to Savamala: Belgrade Unfiltered', 'group', 180, 20, 12, ['History', 'Art', 'Hidden gems'], ['Kalemegdan Fortress', 'Savamala Street Art'], 'Two thousand years of history, then straight into the street-art district.', null],
            ['Luka Marković', 'Belgrade', 'Skadarlija Evening: Food & Tamburica', 'private', 180, 85, 6, ['Food', 'Music', 'Nightlife'], ['Skadarlija'], 'A long bohemian dinner with live music, the way Belgraders do it.', null],
            ['Dóra Szabó', 'Budapest', 'Great Market Hall Tasting Tour', 'group', 150, 39, 10, ['Food', 'Markets', 'History'], ['Great Market Hall'], 'Paprika, pickles, salami and lángos with a food blogger.', null],
            ['Dóra Szabó', 'Budapest', 'Ruin Bars & Jewish Quarter Stories', 'group', 180, 30, 12, ['Nightlife', 'History', 'Hidden gems'], ['Ruin Bars of District VII'], 'The history of District VII told through its courtyards and bars.', null],
            ['Anna Huber', 'Vienna', 'Vienna Coffee House Morning', 'private', 150, 80, 4, ['Coffee', 'History', 'Food'], ['Traditional Coffee Houses', 'Naschmarkt'], 'Three classic cafés, three cakes and a stroll through the Naschmarkt.', null],
            ['Marco Bianchi', 'Rome', 'Trastevere & Testaccio Food Crawl', 'group', 210, 55, 10, ['Food', 'Markets', 'Hidden gems'], ['Testaccio Market', 'Trastevere Backstreets'], 'Supplì, carbonara and gelato where Romans queue.', null],
            ['Inês Costa', 'Lisbon', 'Alfama Fado Night with a Singer', 'private', 180, 120, 6, ['Music', 'Nightlife', 'History'], ['Alfama Fado Houses'], 'Dinner in a fado house and the meaning behind the songs.', null],
            ['Yuki Tanaka', 'Kyoto', 'Sunrise at Fushimi Inari & Nishiki Breakfast', 'private', 240, 130, 4, ['Spiritual', 'Photography', 'Food'], ['Fushimi Inari Shrine', 'Nishiki Market'], 'Walk the torii gates before the crowds, then breakfast at the market.', null],
        ];

        foreach ($tours as $index => [$guide, $city, $title, $type, $minutes, $price, $max, $tags, $stops, $description, $agency]) {
            $tour = new Tour([
                'city_id' => $this->cities[$city]->id, 'title' => $title, 'description' => $description, 'type' => $type,
                'duration_minutes' => $minutes, 'price_cents' => $price * 100, 'max_group_size' => $max,
                'languages' => $this->guides[$guide]->guideProfile->languages, 'status' => 'published',
            ]);
            $tour->guide_id = $this->guides[$guide]->id;
            $tour->agency_id = $agency ? $agencies[$agency]->id : null;
            $tour->save();

            $tour->tags()->attach($this->tagIds($tags));
            foreach ($stops as $position => $stop) {
                $tour->stops()->attach($this->places[$stop]->id, ['position' => $position]);
            }

            // Group tours run on fixed dates: four upcoming starts each.
            if ($type === 'group') {
                foreach ([2, 5, 9, 14] as $n => $days) {
                    $tour->slots()->create([
                        'starts_at' => now()->addDays($days + $index % 3)->setTime([10, 17, 10, 15][$n], 0),
                        'capacity' => $max,
                    ]);
                }
            }
        }
    }

    /**
     * Invented travellers who liked and booked things, so "popular" has a
     * meaning and the demo guide has requests waiting in the inbox.
     */
    private function seedActivity(BookingService $bookings, RecommendationService $recommendations): void
    {
        $travellers = collect(['Hannah Weber', 'Tom Baker', 'Sofia Rossi', 'Péter Nagy', 'Camille Laurent'])
            ->map(fn (string $name) => $this->user($name, Str::slug($name, '.').'@example.com', UserRole::Tourist));

        $items = Tour::with('tags')->get()->toBase()->merge(PointOfInterest::with('tags')->get());

        // Deterministic "random" likes: the same demo data on every machine.
        mt_srand(91);
        foreach ($travellers as $traveller) {
            foreach ($items->random(9) as $item) {
                $recommendations->record($traveller, $item, InteractionAction::Like);
            }
        }
        mt_srand();

        $breakfast = Tour::where('title', 'Novi Sad Market Breakfast & Home Cooking')->firstOrFail();
        $tasting = Tour::where('title', 'Old Town Bites: a Tasting Walk')->with('slots')->firstOrFail();

        // 1) A new request waiting for the demo guide.
        $bookings->request($travellers[0], $breakfast, 2, startsAt: now()->addDays(6)->setTime(9, 0), note: 'We are vegetarian – is that OK?');

        // 2) An accepted group booking waiting for payment.
        $bookings->accept($bookings->request($travellers[1], $tasting, 3, slot: $tasting->slots[1]));

        // 3) A paid tour that already took place, so the guide can try "Mark as completed".
        $past = $bookings->pay($bookings->accept(
            $bookings->request($travellers[2], $breakfast, 4, startsAt: now()->addDay()->setTime(9, 0))
        ));
        $past->update(['starts_at' => now()->subDays(2)->setTime(9, 0)]);
        assert($past->status === BookingStatus::Paid);
    }

    private function user(string $name, string $email, UserRole $role, ?string $bio = null, bool $onboarded = true): User
    {
        $user = new User(['name' => $name, 'email' => $email, 'password' => 'password', 'bio' => $bio]);
        $user->role = $role;
        $user->email_verified_at = now();
        $user->personalization_consent = $onboarded && $role === UserRole::Tourist;
        $user->onboarded_at = $onboarded ? now() : null;
        $user->save();

        return $user;
    }

    /**
     * @param  list<string>  $names
     * @return list<int>
     */
    private function tagIds(array $names): array
    {
        return array_map(fn (string $name) => $this->tags[$name]->id, $names);
    }
}
