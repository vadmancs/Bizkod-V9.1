<?php

/*
| Extra demo content: real cities and well-known real places, so the map and
| the filters have something to show all over the world. Coordinates are
| approximate. Guides for these cities are invented from the name lists.
|
| Each country: [name, ISO code, price level 1–3, local language, first names, last names, cities]
| Each city:    [name, lat, lng, places]
| Each place:   [name, lat, lng, tags, description]
*/

return [
    ['Serbia', 'RS', 1, 'Serbian', ['Nemanja', 'Tijana', 'Marko', 'Ivana'], ['Jovanović', 'Stanković', 'Pavlović', 'Đorđević'], [
        ['Sombor', 45.7742, 19.1122, [
            ['Sombor County Hall', 45.7745, 19.1125, ['Architecture', 'Art', 'History'], 'A grand county building that holds one of the largest oil paintings in the region.'],
            ['Great Bačka Canal', 45.7600, 19.1300, ['Nature', 'Cycling', 'Photography'], 'Tree-lined waterways around the greenest town of Vojvodina, perfect for slow rides.'],
            ['Sombor Salaš Farmsteads', 45.8000, 19.0800, ['Food', 'Family', 'Music'], 'Traditional farmsteads serving home cooking with tamburica music.'],
        ]],
        ['Zrenjanin', 45.3816, 20.3686, [
            ['Zrenjanin City Hall & Main Square', 45.3810, 20.3900, ['Architecture', 'History', 'Coffee'], 'A neo-baroque town hall on a wide pedestrian square full of cafés.'],
            ['Carska Bara Nature Reserve', 45.2700, 20.3900, ['Nature', 'Photography', 'Family'], 'A wetland reserve with hundreds of bird species and boat rides through the reeds.'],
            ['Old Brewery Quarter', 45.3790, 20.3950, ['Food', 'Nightlife', 'Hidden gems'], 'The area around the historic brewery, now home to pubs and small restaurants.'],
        ]],
        ['Vršac', 45.1167, 21.3036, [
            ['Vršac Tower', 45.1250, 21.3300, ['History', 'Nature', 'Photography'], 'A medieval tower on a hill with a view over the vineyards and the plain.'],
            ['Vršac Vineyards', 45.1100, 21.3200, ['Wine', 'Food', 'Cycling'], 'One of the largest vineyard areas in the country, with small family cellars.'],
            ['Bishop\'s Palace', 45.1180, 21.3020, ['Architecture', 'Spiritual', 'Art'], 'An 18th-century palace with a chapel and a collection of icons.'],
        ]],
        ['Niš', 43.3209, 21.8958, [
            ['Niš Fortress', 43.3260, 21.8950, ['History', 'Architecture', 'Music'], 'A well-kept Ottoman fortress that hosts a jazz festival every summer.'],
            ['Kazandžijsko Sokače', 43.3210, 21.8970, ['Food', 'Nightlife', 'Hidden gems'], 'The old coppersmiths\' alley, today a lively row of taverns.'],
            ['Niš Burek Bakeries', 43.3190, 21.8940, ['Food', 'Markets', 'Coffee'], 'The city is famous for burek – best eaten warm for breakfast.'],
        ]],
    ]],
    ['Hungary', 'HU', 2, 'Hungarian', ['Bence', 'Réka', 'Máté', 'Zsófia'], ['Horváth', 'Varga', 'Molnár', 'Farkas'], [
        ['Pécs', 46.0727, 18.2323, [
            ['Zsolnay Cultural Quarter', 46.0790, 18.2440, ['Art', 'Crafts', 'Architecture'], 'A former porcelain factory turned into galleries, workshops and gardens.'],
            ['Early Christian Necropolis', 46.0770, 18.2260, ['History', 'Spiritual', 'Hidden gems'], 'Painted Roman burial chambers under the cathedral square.'],
            ['Király Street', 46.0760, 18.2320, ['Coffee', 'Food', 'Nightlife'], 'The pedestrian heart of the city with cafés and wine bars.'],
        ]],
        ['Eger', 47.9025, 20.3772, [
            ['Eger Castle', 47.9040, 20.3790, ['History', 'Photography', 'Family'], 'The fortress that famously held out against a huge Ottoman army.'],
            ['Valley of the Beautiful Women', 47.8930, 20.3600, ['Wine', 'Food', 'Music'], 'Dozens of wine cellars cut into the hillside, pouring Bull\'s Blood.'],
            ['Eger Minaret', 47.9050, 20.3770, ['Architecture', 'History', 'Hidden gems'], 'One of the northernmost Ottoman minarets in Europe, with a tight spiral stair.'],
        ]],
    ]],
    ['Austria', 'AT', 3, 'German', ['Lukas', 'Lena', 'Felix', 'Marie'], ['Gruber', 'Bauer', 'Wagner', 'Pichler'], [
        ['Salzburg', 47.8095, 13.0550, [
            ['Hohensalzburg Fortress', 47.7950, 13.0470, ['History', 'Photography', 'Architecture'], 'A huge medieval fortress above the baroque old town.'],
            ['Mirabell Gardens', 47.8050, 13.0420, ['Nature', 'Family', 'Music'], 'Formal gardens known from The Sound of Music.'],
            ['Getreidegasse', 47.8000, 13.0440, ['Music', 'Crafts', 'Coffee'], 'A narrow shopping lane with iron guild signs and Mozart\'s birthplace.'],
        ]],
    ]],
    ['Italy', 'IT', 3, 'Italian', ['Luca', 'Giulia', 'Matteo', 'Chiara'], ['Rossi', 'Ferrari', 'Esposito', 'Romano'], [
        ['Florence', 43.7696, 11.2558, [
            ['Oltrarno Artisan Workshops', 43.7650, 11.2480, ['Crafts', 'Art', 'Hidden gems'], 'Bookbinders, goldsmiths and shoemakers still working across the river.'],
            ['Mercato Centrale', 43.7765, 11.2535, ['Markets', 'Food', 'Wine'], 'A 19th-century iron market hall with food stalls upstairs.'],
            ['Piazzale Michelangelo', 43.7629, 11.2650, ['Photography', 'Nature', 'Architecture'], 'The classic sunset view over the whole city.'],
        ]],
        ['Naples', 40.8518, 14.2681, [
            ['Spaccanapoli', 40.8490, 14.2560, ['Food', 'History', 'Hidden gems'], 'The long straight street that cuts the old city in two.'],
            ['Pignasecca Market', 40.8450, 14.2480, ['Markets', 'Food', 'Family'], 'The oldest street market in Naples: fish, fried pizza and noise.'],
            ['Naples Underground', 40.8510, 14.2570, ['History', 'Hidden gems', 'Architecture'], 'Greek and Roman tunnels forty metres below the streets.'],
        ]],
    ]],
    ['Portugal', 'PT', 2, 'Portuguese', ['Tiago', 'Mariana', 'Diogo', 'Beatriz'], ['Silva', 'Santos', 'Ferreira', 'Oliveira'], [
        ['Porto', 41.1579, -8.6291, [
            ['Ribeira Riverside', 41.1405, -8.6130, ['Photography', 'History', 'Food'], 'Colourful houses stacked above the Douro river.'],
            ['Port Wine Cellars of Gaia', 41.1370, -8.6140, ['Wine', 'History', 'Food'], 'Centuries-old lodges where port wine ages in oak.'],
            ['Bolhão Market', 41.1495, -8.6070, ['Markets', 'Food', 'Crafts'], 'A restored market hall full of fishmongers and flower sellers.'],
        ]],
    ]],
    ['Spain', 'ES', 2, 'Spanish', ['Pablo', 'Lucía', 'Javier', 'Carmen'], ['García', 'Navarro', 'Molina', 'Ortega'], [
        ['Barcelona', 41.3874, 2.1686, [
            ['Gràcia Squares', 41.4030, 2.1560, ['Hidden gems', 'Coffee', 'Nightlife'], 'A village inside the city with small squares where neighbours meet.'],
            ['La Boqueria Market', 41.3817, 2.1717, ['Markets', 'Food', 'Family'], 'The famous covered market off La Rambla.'],
            ['El Born & Gothic Quarter', 41.3850, 2.1810, ['History', 'Architecture', 'Art'], 'Medieval lanes, a Roman wall and the Picasso museum.'],
        ]],
        ['Seville', 37.3891, -5.9845, [
            ['Triana', 37.3840, -6.0030, ['Crafts', 'Music', 'Food'], 'The ceramics and flamenco quarter across the river.'],
            ['Plaza de España', 37.3772, -5.9869, ['Architecture', 'Photography', 'Family'], 'A sweeping tiled square with a canal and bridges.'],
            ['Santa Cruz Quarter', 37.3850, -5.9890, ['History', 'Hidden gems', 'Coffee'], 'Whitewashed lanes and orange-tree courtyards of the old Jewish quarter.'],
        ]],
    ]],
    ['France', 'FR', 3, 'French', ['Hugo', 'Camille', 'Louis', 'Manon'], ['Martin', 'Bernard', 'Dubois', 'Laurent'], [
        ['Paris', 48.8566, 2.3522, [
            ['Canal Saint-Martin', 48.8720, 2.3650, ['Hidden gems', 'Coffee', 'Photography'], 'Iron footbridges, locks and cafés loved by Parisians.'],
            ['Marché d\'Aligre', 48.8490, 2.3780, ['Markets', 'Food', 'Wine'], 'A lively neighbourhood market with a flea section.'],
            ['Montmartre Backstreets', 48.8867, 2.3431, ['Art', 'History', 'Wine'], 'Behind the crowds: a vineyard, studios and village lanes.'],
        ]],
        ['Lyon', 45.7640, 4.8357, [
            ['Traboules of Old Lyon', 45.7620, 4.8270, ['Hidden gems', 'History', 'Architecture'], 'Secret passageways through Renaissance courtyards.'],
            ['Les Halles Paul Bocuse', 45.7630, 4.8500, ['Food', 'Markets', 'Wine'], 'The food hall of the French capital of gastronomy.'],
            ['Croix-Rousse Silk District', 45.7740, 4.8320, ['Crafts', 'History', 'Art'], 'The hill of the silk weavers, with murals and workshops.'],
        ]],
    ]],
    ['Germany', 'DE', 3, 'German', ['Jonas', 'Hannah', 'Paul', 'Mia'], ['Schmidt', 'Fischer', 'Weber', 'Becker'], [
        ['Berlin', 52.5200, 13.4050, [
            ['Kreuzberg Street Art', 52.4990, 13.4180, ['Art', 'Nightlife', 'Hidden gems'], 'Murals, courtyards and the alternative heart of the city.'],
            ['Markthalle Neun', 52.5020, 13.4310, ['Markets', 'Food', 'Crafts'], 'A historic market hall famous for its street food evenings.'],
            ['Tempelhofer Feld', 52.4730, 13.4030, ['Nature', 'Cycling', 'Family'], 'A former airport turned into a huge open park.'],
        ]],
        ['Munich', 48.1351, 11.5820, [
            ['Viktualienmarkt', 48.1350, 11.5760, ['Markets', 'Food', 'Family'], 'The daily food market with a beer garden in the middle.'],
            ['English Garden', 48.1640, 11.6050, ['Nature', 'Cycling', 'Photography'], 'One of the largest city parks in the world, with river surfers.'],
            ['Glockenbach Quarter', 48.1290, 11.5700, ['Nightlife', 'Coffee', 'Hidden gems'], 'Small bars, cafés and design shops along the old millstream.'],
        ]],
    ]],
    ['Czechia', 'CZ', 2, 'Czech', ['Jakub', 'Tereza', 'Ondřej', 'Eliška'], ['Novák', 'Svoboda', 'Dvořák', 'Černý'], [
        ['Prague', 50.0755, 14.4378, [
            ['Vyšehrad', 50.0640, 14.4180, ['History', 'Nature', 'Photography'], 'The quiet second castle of Prague, with river views.'],
            ['Letná Beer Garden', 50.0960, 14.4250, ['Nightlife', 'Nature', 'Food'], 'A beer garden under chestnut trees with a view of the bridges.'],
            ['Žižkov Pubs', 50.0830, 14.4500, ['Nightlife', 'Hidden gems', 'Music'], 'The district said to have the most pubs per person in Europe.'],
        ]],
    ]],
    ['Croatia', 'HR', 2, 'Croatian', ['Ivan', 'Ana', 'Luka', 'Petra'], ['Horvat', 'Kovačević', 'Babić', 'Marić'], [
        ['Zagreb', 45.8150, 15.9819, [
            ['Dolac Market', 45.8140, 15.9770, ['Markets', 'Food', 'Family'], 'The red-umbrella farmers\' market above the main square.'],
            ['Upper Town & Stone Gate', 45.8160, 15.9740, ['History', 'Architecture', 'Spiritual'], 'Gas-lit lanes, a painted church roof and a chapel inside a gate.'],
            ['Museum of Broken Relationships', 45.8150, 15.9730, ['Art', 'Hidden gems', 'Coffee'], 'A much-loved museum of objects left behind by ended relationships.'],
        ]],
        ['Split', 43.5081, 16.4402, [
            ['Diocletian\'s Palace', 43.5080, 16.4400, ['History', 'Architecture', 'Photography'], 'A Roman emperor\'s palace that became the living centre of a city.'],
            ['Marjan Hill', 43.5090, 16.4150, ['Nature', 'Cycling', 'Photography'], 'A pine-covered peninsula with chapels, beaches and viewpoints.'],
            ['Split Fish Market', 43.5090, 16.4370, ['Markets', 'Food', 'Hidden gems'], 'The morning fish market locals call Peškarija.'],
        ]],
    ]],
    ['Greece', 'GR', 2, 'Greek', ['Nikos', 'Eleni', 'Giorgos', 'Maria'], ['Papadopoulos', 'Georgiou', 'Nikolaidis', 'Vasileiou'], [
        ['Athens', 37.9838, 23.7275, [
            ['Anafiotika', 37.9720, 23.7280, ['Hidden gems', 'Photography', 'History'], 'A tiny island-style village under the Acropolis.'],
            ['Varvakios Central Market', 37.9800, 23.7270, ['Markets', 'Food', 'Family'], 'The loud and lively meat, fish and spice market.'],
            ['Psyrri Neighbourhood', 37.9780, 23.7240, ['Nightlife', 'Art', 'Music'], 'Street art, workshops and tavernas with live rebetiko.'],
        ]],
    ]],
    ['Turkey', 'TR', 1, 'Turkish', ['Emre', 'Elif', 'Can', 'Zeynep'], ['Yılmaz', 'Kaya', 'Demir', 'Şahin'], [
        ['Istanbul', 41.0082, 28.9784, [
            ['Kadıköy Market', 40.9900, 29.0250, ['Markets', 'Food', 'Coffee'], 'The food market on the Asian side where locals shop.'],
            ['Balat', 41.0290, 28.9490, ['Hidden gems', 'Photography', 'History'], 'Steep streets of coloured wooden houses.'],
            ['Spice Bazaar', 41.0165, 28.9705, ['Markets', 'Crafts', 'Food'], 'A 17th-century bazaar of spices, sweets and tea.'],
        ]],
    ]],
    ['Netherlands', 'NL', 3, 'Dutch', ['Daan', 'Sanne', 'Bram', 'Lotte'], ['de Vries', 'Jansen', 'Bakker', 'Visser'], [
        ['Amsterdam', 52.3676, 4.9041, [
            ['Jordaan Canals', 52.3740, 4.8830, ['Hidden gems', 'Coffee', 'Architecture'], 'Quiet canals, courtyards and brown cafés.'],
            ['Albert Cuyp Market', 52.3560, 4.8950, ['Markets', 'Food', 'Family'], 'The biggest street market in the country – try a fresh stroopwafel.'],
            ['NDSM Wharf', 52.4010, 4.8910, ['Art', 'Nightlife', 'Cycling'], 'A former shipyard reached by free ferry, now a street art playground.'],
        ]],
    ]],
    ['United Kingdom', 'GB', 3, 'English', ['Oliver', 'Emily', 'Harry', 'Sophie'], ['Clarke', 'Hughes', 'Walker', 'Bennett'], [
        ['London', 51.5074, -0.1278, [
            ['Borough Market', 51.5055, -0.0910, ['Markets', 'Food', 'History'], 'A food market under railway arches, a thousand years old.'],
            ['Shoreditch Street Art', 51.5250, -0.0780, ['Art', 'Nightlife', 'Hidden gems'], 'Walls that change every week in the East End.'],
            ['Hampstead Heath', 51.5608, -0.1630, ['Nature', 'Photography', 'Family'], 'Wild meadows and a famous view of the skyline.'],
        ]],
        ['Edinburgh', 55.9533, -3.1883, [
            ['Royal Mile Closes', 55.9500, -3.1880, ['History', 'Hidden gems', 'Architecture'], 'Narrow alleys with dark stories off the main street.'],
            ['Arthur\'s Seat', 55.9440, -3.1620, ['Nature', 'Photography', 'Cycling'], 'An extinct volcano in the middle of the city.'],
            ['Leith Shore', 55.9760, -3.1700, ['Food', 'Nightlife', 'Music'], 'The old port, now the best place to eat and drink.'],
        ]],
    ]],
    ['Morocco', 'MA', 1, 'Arabic', ['Youssef', 'Salma', 'Omar', 'Nadia'], ['El Amrani', 'Benali', 'Tazi', 'Idrissi'], [
        ['Marrakech', 31.6295, -7.9811, [
            ['Jemaa el-Fnaa', 31.6258, -7.9891, ['Food', 'Music', 'Nightlife'], 'The great square that turns into an open-air kitchen at night.'],
            ['Souks of the Medina', 31.6310, -7.9860, ['Markets', 'Crafts', 'Hidden gems'], 'A maze of workshops: leather, brass, wool and spices.'],
            ['Majorelle Garden', 31.6417, -8.0033, ['Nature', 'Art', 'Photography'], 'A cobalt-blue garden of cactus and bamboo.'],
        ]],
    ]],
    ['Japan', 'JP', 3, 'Japanese', ['Haruto', 'Yui', 'Sota', 'Hina'], ['Sato', 'Suzuki', 'Takahashi', 'Watanabe'], [
        ['Tokyo', 35.6762, 139.6503, [
            ['Yanaka Old Town', 35.7270, 139.7670, ['Hidden gems', 'Crafts', 'History'], 'A neighbourhood of wooden houses and small temples.'],
            ['Tsukiji Outer Market', 35.6655, 139.7707, ['Markets', 'Food', 'Family'], 'Rows of stalls selling fresh seafood, omelettes and knives.'],
            ['Shimokitazawa', 35.6610, 139.6680, ['Music', 'Nightlife', 'Coffee'], 'Vintage shops, live houses and tiny coffee bars.'],
        ]],
    ]],
    ['Thailand', 'TH', 1, 'Thai', ['Anan', 'Mali', 'Kiet', 'Ploy'], ['Srisai', 'Chaiyasit', 'Wongsa', 'Thongdee'], [
        ['Bangkok', 13.7563, 100.5018, [
            ['Chinatown (Yaowarat)', 13.7410, 100.5090, ['Food', 'Nightlife', 'Markets'], 'A neon street of some of the best street food in the world.'],
            ['Khlong Canals of Thonburi', 13.7400, 100.4800, ['Hidden gems', 'Nature', 'Photography'], 'Wooden houses and temples along quiet waterways.'],
            ['Wat Pho', 13.7465, 100.4930, ['Spiritual', 'Architecture', 'History'], 'The temple of the giant reclining Buddha.'],
        ]],
    ]],
    ['United States', 'US', 3, 'English', ['Ethan', 'Olivia', 'Noah', 'Ava'], ['Miller', 'Parker', 'Reed', 'Brooks'], [
        ['New York', 40.7128, -74.0060, [
            ['Lower East Side Delis', 40.7150, -73.9870, ['Food', 'History', 'Hidden gems'], 'Pastrami, pickles and bagels with a century of stories.'],
            ['The High Line', 40.7480, -74.0048, ['Nature', 'Architecture', 'Art'], 'A park on an old elevated railway.'],
            ['Harlem Jazz Clubs', 40.8116, -73.9465, ['Music', 'Nightlife', 'History'], 'Small rooms where jazz is played every night.'],
        ]],
    ]],
    ['Mexico', 'MX', 1, 'Spanish', ['Diego', 'Valeria', 'Mateo', 'Ximena'], ['Hernández', 'Morales', 'Castillo', 'Ramos'], [
        ['Mexico City', 19.4326, -99.1332, [
            ['Coyoacán', 19.3500, -99.1620, ['Art', 'Markets', 'Coffee'], 'A village-like district of plazas, markets and Frida Kahlo\'s house.'],
            ['Mercado de San Juan', 19.4300, -99.1450, ['Markets', 'Food', 'Hidden gems'], 'The chefs\' market, with everything from moles to exotic fruit.'],
            ['Xochimilco Canals', 19.2570, -99.1030, ['Nature', 'Music', 'Family'], 'Painted boats, floating gardens and mariachi bands.'],
        ]],
    ]],
    ['Argentina', 'AR', 1, 'Spanish', ['Santiago', 'Martina', 'Tomás', 'Julieta'], ['Fernández', 'Acosta', 'Medina', 'Sosa'], [
        ['Buenos Aires', -34.6037, -58.3816, [
            ['San Telmo Market', -34.6210, -58.3730, ['Markets', 'Food', 'Crafts'], 'An antique market hall with empanadas and grilled provoleta.'],
            ['La Boca & Caminito', -34.6390, -58.3630, ['Art', 'Music', 'Photography'], 'Painted houses and street tango in the old port.'],
            ['Palermo Parrillas', -34.5880, -58.4300, ['Food', 'Wine', 'Nightlife'], 'Neighbourhood grills where dinner starts at ten.'],
        ]],
    ]],
    ['Australia', 'AU', 3, 'English', ['Jack', 'Chloe', 'Liam', 'Zoe'], ['Nguyen', 'Kelly', 'Morgan', 'Watts'], [
        ['Melbourne', -37.8136, 144.9631, [
            ['Laneway Cafés', -37.8150, 144.9660, ['Coffee', 'Hidden gems', 'Art'], 'Tiny lanes that made the city famous for coffee.'],
            ['Queen Victoria Market', -37.8076, 144.9568, ['Markets', 'Food', 'Family'], 'A huge open-air market that has run since 1878.'],
            ['Fitzroy Street Art', -37.7990, 144.9780, ['Art', 'Nightlife', 'Music'], 'Murals, record shops and live music pubs.'],
        ]],
    ]],
];
