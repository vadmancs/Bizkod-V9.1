<?php

namespace Database\Seeders;

use App\Enums\ComplaintReason;
use App\Enums\InteractionAction;
use App\Enums\UserRole;
use App\Enums\VerificationStatus;
use App\Models\Agency;
use App\Models\Badge;
use App\Models\BadgeApplication;
use App\Models\Booking;
use App\Models\City;
use App\Models\Country;
use App\Models\GuideReport;
use App\Models\GuideVerification;
use App\Models\PayoutDetail;
use App\Models\PointOfInterest;
use App\Models\Review;
use App\Models\Tag;
use App\Models\Tour;
use App\Models\User;
use App\Models\VerificationCall;
use App\Services\Booking\BookingService;
use App\Services\Booking\CheckCode;
use App\Services\Booking\Deadlines;
use App\Services\Booking\DisputeService;
use App\Services\Booking\TripService;
use App\Services\DocumentVault;
use App\Services\RecommendationService;
use App\Services\Verification\VerificationService;
use App\Support\Party;
use Carbon\CarbonInterface;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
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
    /** Guide headlines, tour titles and tour openings for the generated world tours, by main tag. */
    private const HEADLINES = [
        'Food' => 'Food walks with a {city} local', 'Wine' => 'Wine stories from {city}', 'History' => 'History walks through {city}',
        'Architecture' => 'The architecture of {city}, up close', 'Art' => 'Art and artists of {city}', 'Nightlife' => '{city} after dark',
        'Nature' => 'Green corners of {city}', 'Cycling' => '{city} by bike', 'Photography' => 'Photo walks in {city}',
        'Family' => 'Family-friendly {city}', 'Crafts' => 'Makers and workshops of {city}', 'Music' => 'Live music in {city}',
        'Markets' => 'Market mornings in {city}', 'Hidden gems' => 'The {city} that tourists miss', 'Coffee' => 'Coffee culture in {city}',
        'Spiritual' => 'Sacred places of {city}',
    ];

    private const TITLES = [
        'Food' => ['{poi}: Eat Like a Local', 'A Food Walk around {poi}'],
        'Wine' => ['Wine Tasting at {poi}', '{poi}: a Wine Evening'],
        'History' => ['The Stories of {poi}', '{poi} with a History Buff'],
        'Architecture' => ['{poi}: Architecture Up Close', 'Details You Miss at {poi}'],
        'Art' => ['Art Walk: {poi}', '{poi} with a Local Artist'],
        'Nightlife' => ['{poi} After Dark', 'A Night Out around {poi}'],
        'Nature' => ['{poi}: a Green Escape', 'A Slow Walk in {poi}'],
        'Cycling' => ['Bike Ride to {poi}', '{city} by Bike: {poi}'],
        'Photography' => ['Photo Walk at {poi}', 'Golden Hour at {poi}'],
        'Family' => ['{poi} with Kids', 'Family Morning at {poi}'],
        'Crafts' => ['Meet the Makers at {poi}', 'Hands-on at {poi}'],
        'Music' => ['Live Music Night at {poi}', 'The Sound of {city}: {poi}'],
        'Markets' => ['{poi}: a Market Morning', 'Shop and Taste at {poi}'],
        'Hidden gems' => ['Secret Corners of {poi}', '{poi}: What Tourists Miss'],
        'Coffee' => ['Coffee Culture at {poi}', 'A Slow Coffee Morning: {poi}'],
        'Spiritual' => ['{poi} in Silence', 'Sacred Places: {poi}'],
    ];

    private const PITCHES = [
        'Food' => 'We taste our way through the neighbourhood: small family places, no tourist menus.',
        'Wine' => 'A relaxed tasting with someone who knows the winemakers by first name.',
        'History' => 'Forget the dates: I tell the stories of the people who lived here.',
        'Architecture' => 'I show you how to read a building – and the details most people walk past.',
        'Art' => 'We visit studios and walls, and I introduce you to the people who make the art.',
        'Nightlife' => 'An evening the way locals do it, in places you would not find alone.',
        'Nature' => 'A slow, green break from the city noise, at an easy pace.',
        'Cycling' => 'An easy ride on quiet paths; bikes and helmets are included.',
        'Photography' => 'I take you to the best light and angles – any camera or phone will do.',
        'Family' => 'Short distances, lots of stops and stories that children enjoy too.',
        'Crafts' => 'Meet the makers in their workshops and try it with your own hands.',
        'Music' => 'A night of live music where the locals go, with the stories behind the songs.',
        'Markets' => 'We shop like locals, taste as we go and I teach you how to pick the good stuff.',
        'Hidden gems' => 'The corners I show my own friends when they visit.',
        'Coffee' => 'A slow morning of good coffee and the culture around it.',
        'Spiritual' => 'A quiet visit, early, before the crowds, with time to simply sit.',
    ];

    /** @var array<string, Tag> */
    private array $tags = [];

    /** @var array<string, City> */
    private array $cities = [];

    /** @var array<string, PointOfInterest> */
    private array $places = [];

    /** @var array<string, User> */
    private array $guides = [];

    private ?string $passwordHash = null;

    public function __construct(
        private readonly BookingService $bookings,
        private readonly TripService $trips,
        private readonly DisputeService $disputes,
        private readonly Deadlines $deadlines,
        private readonly CheckCode $codes,
        private readonly RecommendationService $recommendations,
    ) {}

    /** Review texts for past tours: [stars, comment]. */
    private const REVIEWS = [
        [5, 'The best morning of our trip. It felt like visiting a friend, not like a tour.'],
        [5, 'Relaxed, funny and full of stories you will not find in a guidebook.'],
        [4, 'Great route and lovely guide. It ran a little longer than planned.'],
        [5, null],
        [4, 'Very good value. Bring comfortable shoes.'],
        [5, 'Our kids still talk about it. Thank you!'],
        [3, 'Nice, but quite crowded on the day we went.'],
    ];

    private int $guideNumber = 0;

    private ?int $adminId = null;

    public function run(): void
    {
        mt_srand(91);   // the same "random" demo data on every machine
        Mail::fake();   // seeding sends hundreds of booking messages: keep them out of the mail log (the in-app copies stay)

        $this->seedTags();
        $this->seedGeography();
        $this->seedPlaces();
        $agencies = $this->seedAccountsAndAgencies();
        $this->seedGuides($agencies);
        $this->seedTours($agencies);
        $this->seedWorld($agencies);
        $this->seedActivity();
        $this->seedApplicants();

        mt_srand();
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
            ['Panonija Tours', 'agency@example.com', 'A licensed Novi Sad agency that checks and trains local hosts.', 'Novi Sad'],
            ['Subotica Heritage Guides', 'heritage@example.com', 'An association of licensed guides specialised in Art Nouveau heritage.', 'Subotica'],
            ['Old World Walks', 'oldworld@example.com', 'A European network that checks the licences and references of city guides.', null],
            ['Open Road Collective', 'openroad@example.com', 'An international agency that trains and vouches for local hosts outside Europe.', null],
        ] as [$name, $email, $description, $city]) {
            // An agency with a city also reviews the guide applications of that city.
            $agency = new Agency(['name' => $name, 'description' => $description, 'city_id' => $city ? $this->cities[$city]->id : null]);
            $agency->user_id = $this->user($name, $email, UserRole::Agency)->id;
            $agency->verified_at = now();
            $agency->save();
            $agencies[$name] = $agency;
        }

        // The admin and the two city agencies take verification calls every day, 08:00–20:00.
        foreach (User::whereIn('email', ['admin@example.com', 'agency@example.com', 'heritage@example.com'])->pluck('id') as $hostId) {
            DB::table('call_availabilities')->insert(array_map(fn (int $weekday) => ['user_id' => $hostId, 'weekday' => $weekday, 'starts' => '08:00', 'ends' => '20:00'], range(1, 7)));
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
            // Stefan has not given payout details yet: his earnings are held (shows the banner).
            $this->verifiedGuide($user, $this->cities[$city], $languages, withPayout: $email !== 'stefan@example.com');

            $this->guides[$name] = $user;
        }
    }

    /** @param  array<string, Agency>  $agencies */
    private function seedTours(array $agencies): void
    {
        // [guide, city, title, type, minutes, price € (group: per adult · private: for two, halved below), max people, tags, stops, description, agency?]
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
                'duration_minutes' => $minutes,
                // Every price is per adult.
                'price_cents' => ($type === 'group' ? $price : (int) (round($price / 2 / 5) * 5)) * 100,
                ...$this->limits($max, $tags),
                'languages' => $this->guides[$guide]->guideProfile->languages, 'status' => 'published',
            ]);
            $tour->guide_id = $this->guides[$guide]->id;
            $tour->agency_id = $agency ? $agencies[$agency]->id : null;
            $tour->save();

            $tour->tags()->attach($this->tagIds($tags));
            foreach ($stops as $position => $stop) {
                $tour->stops()->attach($this->places[$stop]->id, ['position' => $position]);
            }

            $this->addSlots($tour, $index);
        }
    }

    /** Group tours run on fixed dates: four upcoming starts each. */
    private function addSlots(Tour $tour, int $seed): void
    {
        if (! $tour->isGroup()) {
            return;
        }

        foreach ([2, 5, 9, 14] as $n => $days) {
            $tour->slots()->create([
                'starts_at' => now()->addDays($days + $seed % 3)->setTime([10, 17, 10, 15][$n], 0),
                'capacity' => $tour->max_group_size,
            ]);
        }
    }

    /**
     * The rest of the world: real cities and places from data/world.php, with
     * two invented guides and four generated tours per city.
     *
     * @param  array<string, Agency>  $agencies
     */
    private function seedWorld(array $agencies): void
    {
        $agencies = array_values($agencies);
        $n = 0;

        foreach (require __DIR__.'/data/world.php' as [$countryName, $code, $priceLevel, $language, $firstNames, $lastNames, $cities]) {
            $country = Country::firstOrCreate(['code' => $code], ['name' => $countryName]);

            foreach ($cities as $c => [$cityName, $lat, $lng, $places]) {
                $city = $this->cities[$cityName] = $country->cities()->create(['name' => $cityName, 'lat' => $lat, 'lng' => $lng]);

                $cityPlaces = [];
                foreach ($places as [$name, $placeLat, $placeLng, $tags, $description]) {
                    $place = PointOfInterest::create(['city_id' => $city->id, 'name' => $name, 'lat' => $placeLat, 'lng' => $placeLng, 'description' => $description]);
                    $place->tags()->attach($this->tagIds($tags));
                    $cityPlaces[] = [$place, $tags];
                }

                $guides = [];
                foreach ([0, 1] as $g) {
                    $n++;
                    $name = $firstNames[($c * 2 + $g) % 4].' '.$lastNames[($c * 3 + $g + 1) % 4];
                    $mainTag = $cityPlaces[$g][1][0];

                    $user = $this->user($name, Str::slug($name, '.').".{$n}@example.com", UserRole::Guide, bio: [
                        "I have lived in {$cityName} all my life and love showing visitors the places I go to myself.",
                        "I moved to {$cityName} to study and never left. My tours are relaxed, with time for questions.",
                        "Born in {$cityName}. I guide at weekends because my city deserves better than a checklist.",
                    ][$n % 3]);
                    $profile = $user->guideProfile()->make([
                        'city_id' => $city->id,
                        'headline' => str_replace('{city}', $cityName, self::HEADLINES[$mainTag]),
                        'languages' => array_values(array_unique(['English', $language])),
                        'years_experience' => mt_rand(1, 12),
                    ]);
                    $profile->rating_avg = 4.2 + mt_rand(0, 8) / 10;
                    $profile->rating_count = mt_rand(4, 180);
                    $profile->save();

                    if ($n % 3 === 0) {
                        Badge::create(['guide_id' => $user->id, 'agency_id' => $agencies[$n % count($agencies)]->id, 'granted_at' => now()->subMonths(mt_rand(1, 18))]);
                    }
                    $this->verifiedGuide($user, $city, $profile->languages);
                    $guides[] = $user;
                }

                // One tour per place…
                $base = [12, 22, 35][$priceLevel - 1];
                foreach ($cityPlaces as $i => [$place, $tags]) {
                    $group = ($i + $c) % 2 === 1;
                    $perPerson = $base + mt_rand(0, 3) * [3, 5, 8][$priceLevel - 1];

                    $this->generatedTour($guides[$i % 2], $city, [
                        'title' => str_replace(['{poi}', '{city}'], [$place->name, $cityName], self::TITLES[$tags[0]][($n + $i) % 2]),
                        'description' => self::PITCHES[$tags[0]].' '.$place->description,
                        'type' => $group ? 'group' : 'private',
                        'duration_minutes' => [120, 150, 180, 240][($n + $i) % 4],
                        'price_cents' => ($group ? $perPerson : (int) (round($perPerson * 1.6 / 5) * 5)) * 100,
                        ...$this->limits($group ? 10 : 6, $tags),
                    ], $tags, [$place], $n + $i);
                }

                // …and one "best of" day that visits all three.
                $names = array_map(fn (array $entry) => $entry[0]->name, $cityPlaces);
                $this->generatedTour($guides[1], $city, [
                    'title' => "{$cityName} in a Day with a Local",
                    'description' => "The essentials and my personal favourites in one relaxed day: {$names[0]}, {$names[1]} and {$names[2]} – with time for coffee and questions.",
                    'type' => 'private',
                    'duration_minutes' => 300,
                    'price_cents' => $base * 3 * 100,
                    ...$this->limits(6, ['History']),
                ], ['History', 'Hidden gems', 'Photography'], array_column($cityPlaces, 0), $n);
            }
        }
    }

    /**
     * Every demo guide went through verification: licence checked, working hours
     * set, payout details given. (Inserted directly – the seeder does not replay
     * e-mail links and video calls.)
     *
     * @param  list<string>  $languages
     */
    private function verifiedGuide(User $guide, City $city, array $languages, bool $withPayout = true): void
    {
        $this->guideNumber++;
        $guide->forceFill([
            'username' => Str::slug(Str::before($guide->email, '@'), '_'),
            'phone' => '+38160'.str_pad((string) (1000000 + $this->guideNumber * 7919 % 8999999), 7, '0', STR_PAD_LEFT),
            'phone_verified_at' => now(),
        ])->save();

        $this->adminId ??= User::where('email', 'admin@example.com')->value('id');
        $guide->verification()->create([
            'status' => VerificationStatus::Verified,
            'licence_number' => 'TV-'.str_pad((string) (10000 + $this->guideNumber * 37), 6, '0', STR_PAD_LEFT),
            'licence_expires_at' => today()->addDays(200 + $this->guideNumber * 11 % 900),
            'city_id' => $city->id, 'languages' => $languages,
            'ministry_consent' => $this->guideNumber % 2 === 0,
            'ministry_confirmed_at' => $this->guideNumber % 4 === 0 ? now()->subMonths(2) : null,
            'checklist' => array_fill_keys(array_keys(GuideVerification::CHECKLIST), true),
            'submitted_at' => now()->subMonths(6), 'decided_by' => $this->adminId, 'decided_at' => now()->subMonths(6),
        ]);
        DB::table('verification_audits')->insert([
            'guide_id' => $guide->id, 'actor_id' => $this->adminId, 'action' => 'approved',
            'old_status' => 'call_booked', 'new_status' => 'verified', 'created_at' => now()->subMonths(6),
        ]);
        DB::table('consents')->insert(array_map(fn (string $type) => [
            'user_id' => $guide->id, 'type' => $type, 'version' => config("verification.texts.{$type}"), 'accepted_at' => now()->subMonths(6), 'ip' => '127.0.0.1',
        ], ['guide_declaration', 'terms', 'guide_terms']));
        DB::table('guide_availabilities')->insert(array_map(fn (int $weekday) => [
            'user_id' => $guide->id, 'weekday' => $weekday, 'starts' => '06:00', 'ends' => '23:00',
        ], range(1, 7)));
        $guide->guideProfile()->update(['terms_accepted_at' => now()->subMonths(6)]);

        if ($withPayout) {
            PayoutDetail::create([
                'user_id' => $guide->id, 'type' => 'sole_trader', 'business_name' => $guide->name.' PR',
                'pib' => (string) (100000000 + $this->guideNumber * 1237), 'registration_number' => (string) (60000000 + $this->guideNumber * 311),
                'bank_account' => '160'.str_pad((string) ($this->guideNumber * 104729), 13, '0', STR_PAD_LEFT).'42',
            ]);
        }
    }

    /**
     * Guides in every stage of verification, so the reviewer panel has something to show.
     * Their "ID photos" are generated grey pictures with a label – no real documents.
     */
    private function seedApplicants(): void
    {
        // Uploads of an earlier demo database have no owner any more.
        foreach (['verification', 'payout', 'profiles'] as $folder) {
            try {
                Storage::disk('local')->deleteDirectory($folder);
            } catch (\Throwable) {
                // A folder made by the web server that this user may not open: leave it (see README, "setfacl").
            }
        }

        $vault = app(DocumentVault::class);
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $noviSad = $this->cities['Novi Sad'];
        $subotica = $this->cities['Subotica'];

        // [name, e-mail, city, status, licence expires in days]
        $applicants = [
            ['Petar Vasić', 'petar@example.com', $noviSad, VerificationStatus::CallBooked, 700],
            ['Sara Jovanović', 'sara@example.com', $noviSad, VerificationStatus::DocumentsUploaded, 400],
            ['Bence Farkas', 'bence@example.com', $subotica, VerificationStatus::CallBooked, 900],
            ['Nikola Stanić', 'nikola@example.com', $subotica, VerificationStatus::NeedsResubmission, 300],
            ['Ivana Lazić', 'ivana@example.com', $noviSad, VerificationStatus::Rejected, 500],
            ['Marko Đurić', 'marko@example.com', $noviSad, VerificationStatus::ContactVerified, null],
            ['Tamara Kostić', 'tamara@example.com', $noviSad, VerificationStatus::Registered, null],
        ];

        foreach ($applicants as $n => [$name, $email, $city, $status, $expiresIn]) {
            $user = $this->user($name, $email, UserRole::Guide);
            $user->forceFill([
                'username' => Str::before($email, '@'), 'phone' => '+3816455500'.(10 + $n),
                'email_verified_at' => $status === VerificationStatus::Registered ? null : now(),
                'phone_verified_at' => $status === VerificationStatus::Registered ? null : now(),
            ])->save();
            DB::table('consents')->insert(array_map(fn (string $type) => [
                'user_id' => $user->id, 'type' => $type, 'version' => config("verification.texts.{$type}"), 'accepted_at' => now()->subDays(3), 'ip' => '127.0.0.1',
            ], $n % 2 === 0 ? ['guide_declaration', 'terms', 'ministry_consent'] : ['guide_declaration', 'terms']));

            $hasDocuments = in_array($status, [VerificationStatus::CallBooked, VerificationStatus::DocumentsUploaded, VerificationStatus::NeedsResubmission], true);
            $submitted = $expiresIn !== null;
            $verification = $user->verification()->create([
                'status' => $status,
                'ministry_consent' => $n % 2 === 0,
                'licence_number' => $submitted ? 'TV-0'.(55000 + $n * 113) : null,
                'licence_expires_at' => $submitted ? today()->addDays($expiresIn) : null,
                'city_id' => $submitted ? $city->id : null,
                'languages' => $submitted ? ['English', 'Serbian'] : null,
                'submitted_at' => $submitted ? now()->subDays(2)->addHours($n) : null,
                'documents' => $hasDocuments ? collect(GuideVerification::DOCUMENTS)->map(fn (string $label) => $vault->storeContent($this->demoPhoto($label, $name), 'image/png', "verification/{$user->id}"))->all() : null,
                'resubmit_document' => $status === VerificationStatus::NeedsResubmission ? 'licence_back' : null,
                'resubmit_message' => $status === VerificationStatus::NeedsResubmission ? 'The photo is blurred, the card number cannot be read.' : null,
                'rejection_reason' => $status === VerificationStatus::Rejected ? 'The guide ID card shown in the call belongs to another person.' : null,
                'decided_by' => $status === VerificationStatus::Rejected ? $admin->id : null,
                'decided_at' => $status === VerificationStatus::Rejected ? now()->subDay() : null,
            ]);
            DB::table('verification_audits')->insert([
                'guide_id' => $user->id, 'actor_id' => $status === VerificationStatus::Rejected ? $admin->id : $user->id,
                'action' => $status === VerificationStatus::Rejected ? 'rejected' : 'registered', 'old_status' => null, 'new_status' => $status->value,
                'note' => $verification->rejection_reason, 'created_at' => now()->subDay(),
            ]);

            if ($status === VerificationStatus::CallBooked) {
                // Tomorrow morning, five minutes apart.
                VerificationCall::create(['guide_id' => $user->id, 'host_id' => $admin->id, 'starts_at' => today()->addDay()->setTime(9, 5 * $n), 'room' => 'localoop-verify-demo-'.Str::lower(Str::random(12))]);
            }
        }

        // Among the verified guides: one licence that expires soon, one that expired, one suspended after a report.
        $luka = $this->guides['Luka Marković']->verification;
        $luka->update(['licence_expires_at' => today()->addDays(12)]);
        $this->guides['Anna Huber']->verification->update(['licence_expires_at' => today()->addDays(45)]);
        $this->guides['Inês Costa']->verification->update(['status' => VerificationStatus::LicenceExpired, 'licence_expires_at' => today()->subDays(4)]);

        // A safety report from a traveller who was on a tour with Emese: she is suspended until a person has looked.
        $emese = $this->guides['Emese Tóth'];
        $booking = $emese->guideBookings()->where('bookings.status', 'paid_out')->first();
        if ($booking !== null) {
            GuideReport::create(['guide_id' => $emese->id, 'reporter_id' => $booking->tourist_id, 'booking_id' => $booking->id, 'reason' => 'safety',
                'description' => 'We cycled on a busy main road without helmets and the guide did not wait for the children.']);
            app(VerificationService::class)->suspend($emese->verification, null, 'Report by a tourist: I felt unsafe');
        }

        // Two guides asked Panonija Tours for its badge.
        $panonija = Agency::where('name', 'Panonija Tours')->firstOrFail();
        BadgeApplication::create(['guide_id' => $this->guides['Stefan Ilić']->id, 'agency_id' => $panonija->id, 'message' => 'I have guided street-art walks in Novi Sad for three years and would love to work with you.']);
        BadgeApplication::create(['guide_id' => $this->guides['Luka Marković']->id, 'agency_id' => $panonija->id, 'message' => 'I sometimes bring Belgrade groups to Novi Sad.']);
    }

    /** A grey PNG with a label instead of a real ID photo. */
    private function demoPhoto(string $label, string $name): string
    {
        $image = imagecreatetruecolor(600, 400);
        imagefill($image, 0, 0, imagecolorallocate($image, 226, 232, 240));
        $ink = imagecolorallocate($image, 51, 65, 85);
        imagerectangle($image, 10, 10, 589, 389, $ink);
        imagestring($image, 5, 30, 40, 'DEMO DOCUMENT - NOT A REAL ID', $ink);
        imagestring($image, 5, 30, 90, Str::ascii($label), $ink);
        imagestring($image, 5, 30, 140, Str::ascii($name), $ink);
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /**
     * The guide's limits: how many adults and how many children a tour takes.
     * Wine and nightlife tours are for adults only.
     *
     * @param  list<string>  $tags
     * @return array{max_adults: int, max_children: int, max_group_size: int}
     */
    private function limits(int $people, array $tags): array
    {
        $adultsOnly = array_intersect($tags, ['Wine', 'Nightlife']) !== [];
        $children = $adultsOnly ? 0 : max(1, intdiv($people, 3));

        return ['max_adults' => $people - $children, 'max_children' => $children, 'max_group_size' => $people];
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<string>  $tags
     * @param  list<PointOfInterest>  $stops
     */
    private function generatedTour(User $guide, City $city, array $attributes, array $tags, array $stops, int $seed): void
    {
        $tour = new Tour($attributes + ['city_id' => $city->id, 'languages' => $guide->guideProfile->languages, 'status' => 'published']);
        $tour->guide_id = $guide->id;
        $tour->save();

        $tour->tags()->attach($this->tagIds($tags));
        foreach ($stops as $position => $stop) {
            $tour->stops()->attach($stop->id, ['position' => $position]);
        }
        $this->addSlots($tour, $seed);
    }

    /**
     * Invented travellers who liked and booked things, so "popular" means
     * something, guides have a history, and every booking state can be seen.
     * Past bookings are made with the real services while the clock is moved
     * back, so the demo data follows exactly the same rules as real use.
     */
    private function seedActivity(): void
    {
        $travellers = collect([
            'Hannah Weber', 'Tom Baker', 'Sofia Rossi', 'Péter Nagy', 'Camille Laurent', 'Noah Jensen', 'Aiko Mori', 'Lucas Meyer',
            'Emma Lindqvist', 'Mateo Vargas', 'Zofia Kowalska', 'Daniel Cohen', 'Ingrid Olsen', 'Rafael Costa', 'Mei Chen', 'Oscar Berg',
            'Layla Haddad', 'Viktor Popov', 'Grace Murphy', 'Elias Koch', 'Nora Virtanen', 'Samir Patel', 'Clara Dupont', 'Jonas Peters',
            'Alba Moreno', 'Felix Brandt', 'Isla Campbell', 'Kenji Ito', 'Mira Novak', 'Theo Lambert',
        ])->map(fn (string $name) => $this->user($name, Str::slug($name, '.').'@example.com', UserRole::Tourist));

        // Likes: what makes some tours and places "popular".
        $items = Tour::with('tags')->get()->toBase()->merge(PointOfInterest::with('tags')->get());
        foreach ($travellers as $traveller) {
            foreach ($items->random(14) as $item) {
                $this->recommendations->record($traveller, $item, InteractionAction::Like);
            }
        }

        // Seventy past bookings, one per day, with a realistic mix of endings.
        $privateTours = Tour::where('type', 'private')->with('guide')->orderBy('id')->get();
        for ($i = 0; $i < 70; $i++) {
            $outcome = match (true) {
                $i % 12 === 5 => 'guide_no_show',
                $i % 12 === 9 => 'cancelled',
                $i % 17 === 11 => 'tourist_no_show',
                default => 'completed',
            };
            $this->pastBooking($travellers[$i % 30], $privateTours[($i * 7) % $privateTours->count()], now()->subDays($i + 3)->setTime(10 + $i % 6, 0), $outcome);
        }

        $breakfast = Tour::where('title', 'Novi Sad Market Breakfast & Home Cooking')->with('guide')->firstOrFail();
        $tasting = Tour::where('title', 'Old Town Bites: a Tasting Walk')->with('slots')->firstOrFail();
        $photoWalk = Tour::where('title', 'Sunset Photo Walk on Petrovaradin Fortress')->with('guide')->firstOrFail();
        $cellar = Tour::where('title', 'Private Cellar Dinner with the Winemaker')->with('guide')->firstOrFail();

        // The demo guide (guide@example.com): a short history…
        foreach ([20, 13, 9, 6] as $n => $daysAgo) {
            $this->pastBooking($travellers[10 + $n], $breakfast, now()->subDays($daysAgo)->setTime(7, 0), 'completed');
        }
        // …two upcoming bookings…
        $this->bookings->book($travellers[0], $breakfast, new Party(2, 1, 1), startsAt: now()->addDays(4)->setTime(9, 0), note: 'We are vegetarian – is that OK? Our son is 7 and the baby sleeps in a carrier.');
        $this->bookings->book($travellers[1], $tasting, new Party(2, 1), slot: $tasting->slots[1]);
        // Tomorrow is a full day for her calendar: a private breakfast, then a group tasting walk with two bookings.
        $this->bookings->book($travellers[5], $breakfast, new Party(2), startsAt: today()->addDay()->setTime(8, 0), note: 'First time in Serbia!');
        $tomorrow = $tasting->slots()->create(['starts_at' => today()->addDay()->setTime(13, 30), 'capacity' => $tasting->max_group_size]);
        $this->bookings->book($travellers[6], $tasting, new Party(2, 1), slot: $tomorrow);
        $this->bookings->book($travellers[7], $tasting, new Party(1), slot: $tomorrow);
        // She planned how long to stay at each stop of the breakfast tour.
        foreach ($breakfast->stops as $i => $stop) {
            $breakfast->stops()->updateExistingPivot($stop->id, ['minutes' => [60, 45, 90][$i] ?? 30]);
        }

        // …and one open dispute that she and the tourist can still settle themselves.
        $this->pastBooking($travellers[2], $breakfast, now()->subDays(2)->setTime(7, 0), 'dispute_shorter');

        // For the admin screen: one case only a person can decide, and one already closed.
        $this->pastBooking($travellers[3], $photoWalk, now()->subDay()->setTime(7, 0), 'dispute_not_found');
        $this->pastBooking($travellers[4], $cellar, now()->subDays(5)->setTime(7, 0), 'settled_half');
    }

    /** Walk one booking through its life while the clock is set to the past. */
    private function pastBooking(User $tourist, Tour $tour, CarbonInterface $start, string $outcome): void
    {
        $guide = $tour->guide;

        Carbon::setTestNow($start->copy()->subDays(6));
        // A mix of parties: couples, single travellers, families (where the tour takes children).
        $party = match (true) {
            $tour->max_children > 0 && $start->day % 4 === 0 => new Party(2, 1, $start->day % 8 === 0 ? 1 : 0),
            $start->day % 5 === 1 => new Party(1),
            $start->day % 7 === 3 => new Party(min(3, $tour->max_adults)),
            default => new Party(min(2, $tour->max_adults)),
        };
        $booking = $this->bookings->book($tourist, $tour, $party, startsAt: $start);
        $near = [$booking->meeting_lat + 0.0002, $booking->meeting_lng];

        if ($outcome === 'cancelled') {
            Carbon::setTestNow($start->copy()->subDays(3));
            $this->bookings->cancelByTourist($booking);
            Carbon::setTestNow();

            return;
        }

        // At the meeting point, five minutes early.
        Carbon::setTestNow($start->copy()->subMinutes(5));
        if ($outcome !== 'guide_no_show') {
            $this->trips->arrive($booking, $guide, ...$near);
        }
        if ($outcome !== 'tourist_no_show') {
            $this->trips->arrive($booking, $tourist, ...$near);
        }

        if ($outcome === 'dispute_not_found') {
            Carbon::setTestNow($start->copy()->addMinutes(1));
            $this->trips->cantFindGuide($booking, $tourist);
        } elseif (in_array($outcome, ['guide_no_show', 'tourist_no_show'], true)) {
            // The tour is not started: the timers decide.
            Carbon::setTestNow($start->copy()->addSeconds(config('booking.checkin_closes_after') + 60));
            $this->deadlines->process($booking);
            Carbon::setTestNow(now()->addSeconds(config('booking.noshow_objection') + 60));
            $this->deadlines->process($booking);
        } else {
            // Now and then one adult of a bigger party stays at the hotel: the guide counts who came.
            $came = ['adults' => $booking->adults - ($booking->adults >= 3 ? 1 : 0), 'children' => $booking->children];
            $this->trips->startByGuide($booking, $guide, attendance: [$booking->id => $came]);

            if ($outcome === 'completed') {
                Carbon::setTestNow($booking->ends_at);
                $this->trips->checkOut($booking, $tourist, $this->codes->current($booking));
                Carbon::setTestNow(now()->addSeconds(config('booking.complaint_window.qr') + 60));
                $this->deadlines->process($booking);

                // Two out of three travellers leave a review afterwards.
                if ($booking->id % 3 !== 0) {
                    [$rating, $comment] = self::REVIEWS[$booking->id % count(self::REVIEWS)];
                    Review::create([
                        'booking_id' => $booking->id, 'tour_id' => $tour->id, 'guide_id' => $guide->id, 'tourist_id' => $tourist->id,
                        'rating' => $rating, 'comment' => $comment, 'created_at' => now()->addHours(5), 'updated_at' => now()->addHours(5),
                    ]);
                }
            } else {
                // The guide ends the tour far too early and the tourist complains.
                Carbon::setTestNow($start->copy()->addMinutes(55));
                $this->trips->endByGuide($booking, $guide, ...$near);
                Carbon::setTestNow(now()->addSeconds(10));
                $this->disputes->fileComplaint($booking, $tourist, ComplaintReason::Shorter, 'We booked '.$tour->durationLabel().' but the guide said goodbye after less than an hour.');

                if ($outcome === 'settled_half') {
                    $this->disputes->offerRefund($booking, $guide, 50);
                    $this->disputes->acceptOffer($booking, $tourist);
                }
            }
        }

        Carbon::setTestNow();
    }

    private function user(string $name, string $email, UserRole $role, ?string $bio = null, bool $onboarded = true): User
    {
        // Hash the shared demo password once instead of once per account (much faster seeding).
        $this->passwordHash ??= Hash::make('password');

        $user = new User(['name' => $name, 'email' => $email, 'password' => $this->passwordHash, 'bio' => $bio]);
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
