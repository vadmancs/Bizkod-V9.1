<?php

/*
| Demo geography: Serbia only. Real towns and well-known real places;
| coordinates are approximate. The guides are invented (see DemoSeeder).
|
| region => list of cities
| city:  [name, lat, lng, photo, places]
| place: [name, lat, lng, tags, description, photo]
|
| "photo" says where tools/fetch-photos.php looks for a free picture:
|   "wiki:Title"   the main picture of that English Wikipedia article
|   "search:words" the first fitting result of a Wikimedia Commons search
|   "none"         no fitting free picture was found: the photo of the town is shown
| The pictures are saved in public/images and listed on the /credits page.
*/

return [

    'Vojvodina' => [
        ['Novi Sad', 45.2671, 19.8335, 'wiki:Novi Sad', [
            ['Petrovaradin Fortress', 45.2527, 19.8617, ['History', 'Photography', 'Architecture'], 'The "Gibraltar on the Danube": a huge 18th-century fortress with underground tunnels, artists\' studios and the best sunset view over Novi Sad.', 'wiki:Petrovaradin Fortress'],
            ['Dunavska Street & Old Town', 45.2565, 19.8490, ['Architecture', 'Coffee', 'History'], 'The oldest street in the city, lined with pastel townhouses, bookshops and café terraces that fill up from the first sunny day.', 'search:Dunavska ulica Novi Sad'],
            ['Štrand Beach', 45.2377, 19.8459, ['Nature', 'Family'], 'A sandy city beach on the Danube under the Liberty Bridge, loved by locals for swimming, volleyball and lazy afternoons.', 'search:Štrand Novi Sad plaža'],
            ['Fish Market (Riblja pijaca)', 45.2551, 19.8418, ['Markets', 'Food'], 'A busy green market where farmers from the surrounding villages sell cheese, kajmak, smoked meat and seasonal fruit.', 'search:pijaca Novi Sad'],
            ['Chinese Quarter Creative District', 45.2478, 19.8530, ['Art', 'Nightlife', 'Hidden gems'], 'Old factory halls turned into studios, concert venues and murals – the alternative heart of the city.', 'search:Novi Sad mural'],
            ['Gallery of Matica Srpska', 45.2540, 19.8440, ['Art', 'History'], 'One of the richest collections of Serbian art from the 16th to the 20th century, in a calm square of three galleries.', 'wiki:Gallery of Matica Srpska'],
            ['Fruška Gora National Park', 45.1560, 19.7100, ['Nature', 'Cycling', 'Spiritual'], 'A forested ridge south of the city with hiking and cycling trails, lakes and sixteen Orthodox monasteries.', 'wiki:Fruška Gora'],
        ]],
        ['Sremski Karlovci', 45.2025, 19.9340, 'wiki:Sremski Karlovci', [
            ['Karlovci Wine Cellars', 45.2030, 19.9335, ['Wine', 'Food', 'History'], 'Family cellars pouring Bermet, the local spiced dessert wine once served at the Viennese court.', 'search:Sremski Karlovci vinski podrum'],
            ['Patriarchate Court', 45.2023, 19.9343, ['Architecture', 'Spiritual', 'History'], 'A grand 19th-century palace on the baroque main square, next to the Four Lions fountain.', 'search:Patrijaršijski dvor Sremski Karlovci'],
            ['Honey & Gingerbread Workshop', 45.2015, 19.9360, ['Crafts', 'Family', 'Food'], 'A small family workshop where traditional gingerbread hearts are still painted by hand.', 'wiki:Licitar'],
        ]],
        ['Subotica', 46.1005, 19.6651, 'wiki:Subotica', [
            ['Subotica City Hall', 46.1003, 19.6656, ['Architecture', 'History', 'Photography'], 'The landmark of Subotica: a colourful Hungarian Art Nouveau town hall with a 45-metre lookout tower.', 'wiki:Subotica City Hall'],
            ['Subotica Synagogue', 46.1030, 19.6640, ['Architecture', 'Spiritual'], 'One of the finest Art Nouveau synagogues in Europe, restored with its stained glass and painted dome.', 'wiki:Subotica Synagogue'],
            ['Raichle Palace', 46.0975, 19.6680, ['Architecture', 'Art'], 'A playful Art Nouveau mansion with a heart-shaped gate, today a modern art gallery.', 'wiki:Raichle Palace'],
            ['Lake Palić', 46.1000, 19.7600, ['Nature', 'Family', 'Cycling'], 'A spa-era lake resort with a long promenade, old villas, a zoo and a flat cycling path around the water.', 'wiki:Lake Palić'],
            ['Palić Wine Road', 46.0900, 19.7900, ['Wine', 'Food'], 'Sandy-soil vineyards and small wineries around Palić and Hajdukovo, known for light whites and Kadarka.', 'none'],
            ['Buvljak Flea Market', 46.0850, 19.6500, ['Markets', 'Hidden gems'], 'A sprawling weekend market where you can find anything from antiques to homemade paprika.', 'none'],
        ]],
        ['Sombor', 45.7742, 19.1122, 'wiki:Sombor', [
            ['Sombor County Hall', 45.7745, 19.1125, ['Architecture', 'Art', 'History'], 'A grand county building that holds one of the largest oil paintings in the region.', 'search:Županija Sombor'],
            ['Great Bačka Canal', 45.7600, 19.1300, ['Nature', 'Cycling', 'Photography'], 'Tree-lined waterways around the greenest town of Vojvodina, perfect for slow rides.', 'wiki:Great Bačka Canal'],
            ['Sombor Salaš Farmsteads', 45.8000, 19.0800, ['Food', 'Family', 'Music'], 'Traditional farmsteads serving home cooking with tamburica music.', 'search:salaš Sombor'],
        ]],
        ['Zrenjanin', 45.3836, 20.3819, 'wiki:Zrenjanin', [
            ['Zrenjanin City Hall & Main Square', 45.3810, 20.3900, ['Architecture', 'History', 'Coffee'], 'A neo-baroque town hall on a wide pedestrian square full of cafés.', 'search:Gradska kuća Zrenjanin'],
            ['Carska Bara Nature Reserve', 45.2700, 20.3900, ['Nature', 'Photography', 'Family'], 'A wetland reserve with hundreds of bird species and boat rides through the reeds.', 'wiki:Carska Bara'],
            ['Old Brewery Quarter', 45.3790, 20.3950, ['Food', 'Nightlife', 'Hidden gems'], 'The area around the historic brewery, now home to pubs and small restaurants.', 'search:Zrenjanin Begej most'],
        ]],
        ['Vršac', 45.1167, 21.3036, 'wiki:Vršac', [
            ['Vršac Tower', 45.1250, 21.3300, ['History', 'Nature', 'Photography'], 'A medieval tower on a hill with a view over the vineyards and the plain.', 'search:Vršačka kula'],
            ['Vršac Vineyards', 45.1100, 21.3200, ['Wine', 'Food', 'Cycling'], 'One of the largest vineyard areas in the country, with small family cellars.', 'search:Vršac vineyard'],
            ["Bishop's Palace", 45.1180, 21.3020, ['Architecture', 'Spiritual', 'Art'], 'An 18th-century palace with a chapel and a collection of icons.', 'search:Vladičanski dvor Vršac'],
        ]],
        ['Kikinda', 45.8297, 20.4653, 'wiki:Kikinda', [
            ['Kika the Mammoth', 45.8300, 20.4640, ['History', 'Family', 'Hidden gems'], 'A nearly complete mammoth skeleton found in a local clay pit, the star of the town museum.', 'none'],
            ['Suvača Horse Mill', 45.8240, 20.4720, ['History', 'Crafts', 'Architecture'], 'One of the last horse-powered dry mills in Europe, with a huge wooden roof.', 'search:Suvača Kikinda'],
            ['Kikinda Main Square & Pumpkin Days', 45.8295, 20.4655, ['Markets', 'Food', 'Family'], 'A wide leafy square that turns orange every October for the giant pumpkin festival.', 'search:Kikinda centar'],
        ]],
        ['Sremska Mitrovica', 44.9764, 19.6122, 'wiki:Sremska Mitrovica', [
            ['Sirmium Imperial Palace', 44.9680, 19.6100, ['History', 'Architecture', 'Hidden gems'], 'The remains of a palace from the time when this town was one of the four capitals of the Roman Empire.', 'wiki:Sirmium'],
            ['Zasavica Nature Reserve', 44.9500, 19.5300, ['Nature', 'Family', 'Food'], 'A quiet wetland with boat rides, grazing donkeys and the famous donkey-milk cheese.', 'wiki:Zasavica'],
            ['Žitni Trg Roman Square', 44.9700, 19.6090, ['History', 'Coffee', 'Photography'], 'The old grain market, where Roman walls stand between the café tables.', 'search:Sremska Mitrovica Žitni trg'],
        ]],
        ['Bač', 45.3919, 19.2367, 'search:Bač tvrđava', [
            ['Bač Fortress', 45.3940, 19.2300, ['History', 'Architecture', 'Photography'], 'The best preserved medieval fortress in Vojvodina, a brick castle on a bend of a small river.', 'wiki:Bač Fortress'],
            ['Bođani Monastery', 45.3850, 19.1000, ['Spiritual', 'Art', 'History'], 'A baroque monastery with unusual wall paintings by Hristofor Žefarović.', 'search:Manastir Bođani'],
            ['Franciscan Monastery of Bač', 45.3900, 19.2360, ['Spiritual', 'Architecture', 'Hidden gems'], 'A 12th-century monastery where Romanesque, Gothic and even Ottoman traces meet.', 'search:Franjevački samostan u Baču crkva'],
        ]],
        ['Pančevo', 44.8708, 20.6403, 'wiki:Pančevo', [
            ['Weifert Brewery', 44.8730, 20.6420, ['History', 'Food', 'Architecture'], 'The oldest brewery in the Balkans, founded in 1722, slowly returning to life as a cultural quarter.', 'search:Vajfertova pivara Pančevo'],
            ['Tamiš Riverside', 44.8690, 20.6350, ['Nature', 'Coffee', 'Cycling'], 'A calm quay with old storehouses, rowing boats and a red lighthouse pair where the Tamiš meets the Danube.', 'search:Tamiš Pančevo kej'],
            ['Deliblato Sands', 44.9000, 21.0500, ['Nature', 'Photography', 'Cycling'], 'The "European Sahara": rolling sand dunes covered with steppe grass and pine forest.', 'search:Deliblatska peščara'],
        ]],
    ],

    'Belgrade' => [
        ['Belgrade', 44.8125, 20.4612, 'wiki:Belgrade', [
            ['Kalemegdan Fortress', 44.8231, 20.4500, ['History', 'Photography'], 'The ancient citadel above the meeting point of the Sava and the Danube.', 'wiki:Belgrade Fortress'],
            ['Skadarlija', 44.8177, 20.4650, ['Food', 'Music', 'Nightlife'], 'A cobbled bohemian street of traditional restaurants with live tamburica bands.', 'wiki:Skadarlija'],
            ['Savamala Street Art', 44.8130, 20.4520, ['Art', 'Nightlife', 'Hidden gems'], 'Murals, design shops and clubs in old riverside warehouses.', 'wiki:Savamala'],
            ['Church of Saint Sava', 44.7981, 20.4690, ['Spiritual', 'Architecture', 'Art'], 'One of the largest Orthodox churches in the world, with a dome covered in gold mosaic.', 'wiki:Church of Saint Sava'],
            ['Zemun & Gardoš Tower', 44.8486, 20.4092, ['History', 'Food', 'Photography'], 'A small-town quarter of low houses and fish restaurants on the Danube, under a red-brick lookout tower.', 'wiki:Gardoš Tower'],
            ['Ada Ciganlija', 44.7892, 20.4042, ['Nature', 'Cycling', 'Family'], 'The "Belgrade Sea": a river island with a long lake beach and car-free cycling paths.', 'wiki:Ada Ciganlija'],
            ['Avala Tower', 44.6961, 20.5142, ['Nature', 'Photography', 'Architecture'], 'A slim TV tower on a forested mountain south of the city, with a viewing deck above the trees.', 'wiki:Avala Tower'],
            ['Nikola Tesla Museum', 44.8051, 20.4707, ['History', 'Family', 'Hidden gems'], 'A small villa full of working models, where guides make lightning with a Tesla coil.', 'wiki:Nikola Tesla Museum'],
        ]],
    ],

    'Šumadija and Western Serbia' => [
        ['Kragujevac', 44.0128, 20.9114, 'wiki:Kragujevac', [
            ['Šumarice Memorial Park', 44.0300, 20.8800, ['History', 'Nature', 'Art'], 'A large memorial park of sculptures, remembering the civilians shot here in October 1941.', 'wiki:Šumarice Memorial Park'],
            ['Old Foundry & Knežev Arsenal', 44.0090, 20.9200, ['History', 'Architecture', 'Hidden gems'], 'Red-brick factory halls from the 19th century, the cradle of Serbian industry.', 'none'],
            ['Kragujevac Green Market', 44.0120, 20.9130, ['Markets', 'Food', 'Coffee'], 'A lively covered market from 1929 with cheese, honey and the best pies of Šumadija.', 'none'],
        ]],
        ['Topola', 44.2536, 20.6844, 'search:Topola Šumadija', [
            ['Oplenac Royal Mausoleum', 44.2480, 20.6700, ['History', 'Art', 'Spiritual'], 'A white marble church covered inside with forty million pieces of mosaic, the resting place of the royal family.', 'wiki:Oplenac'],
            ["King's Winery", 44.2500, 20.6750, ['Wine', 'History', 'Food'], 'The royal cellars from 1931, still full of oak barrels, among vineyards planted by King Petar I.', 'search:Oplenac vineyard'],
            ["Karađorđe's Town", 44.2530, 20.6830, ['History', 'Architecture', 'Family'], 'The fortified home of the leader of the First Serbian Uprising, with a church and a tower.', 'search:Karađorđev grad Topola'],
        ]],
        ['Zlatibor', 43.7286, 19.7003, 'wiki:Zlatibor', [
            ['Stopića Cave', 43.7030, 19.8540, ['Nature', 'Photography', 'Family'], 'A river cave with a cascade of natural stone pools filled with clear water.', 'wiki:Stopića Cave'],
            ['Sirogojno Old Village Museum', 43.6850, 19.8870, ['History', 'Crafts', 'Food'], 'An open-air museum of wooden mountain houses, where knitters and potters still work.', 'wiki:Sirogojno'],
            ['Gostilje Waterfall', 43.6560, 19.8350, ['Nature', 'Photography', 'Family'], 'A 20-metre waterfall in a green valley, with small cascades and wooden bridges below.', 'search:Gostilje vodopad'],
            ['Gold Gondola', 43.7250, 19.7000, ['Nature', 'Family', 'Photography'], 'A nine-kilometre cable car ride over pine forests and a mountain lake.', 'search:Zlatibor gondola'],
        ]],
        ['Mokra Gora', 43.7906, 19.5139, 'wiki:Mokra Gora', [
            ['Drvengrad', 43.7960, 19.5080, ['Art', 'Architecture', 'Family'], 'A wooden village built by film director Emir Kusturica, with a cinema, a church and cats everywhere.', 'wiki:Drvengrad'],
            ['Šargan Eight Railway', 43.7900, 19.5200, ['History', 'Family', 'Photography'], 'A narrow-gauge heritage railway that climbs the mountain in a figure of eight through 22 tunnels.', 'wiki:Šargan Eight'],
            ['Mountain Farms of Mokra Gora', 43.7800, 19.5300, ['Food', 'Nature', 'Hidden gems'], 'Family farms that serve kajmak, smoked ham and plum brandy on a wooden porch.', 'search:Mokra Gora landscape'],
        ]],
        ['Bajina Bašta', 43.9703, 19.5675, 'search:Bajina Bašta panorama', [
            ['Drina River House', 43.9730, 19.5600, ['Photography', 'Nature', 'Hidden gems'], 'A tiny wooden house on a rock in the middle of the river, rebuilt after every flood since 1968.', 'wiki:Drina river house'],
            ['Tara National Park – Banjska Stena', 43.9400, 19.3800, ['Nature', 'Photography', 'Cycling'], 'A viewpoint high above the green Drina canyon, reached through one of the oldest spruce forests in Europe.', 'wiki:Tara National Park'],
            ['Rača Monastery', 43.9200, 19.5300, ['Spiritual', 'History', 'Nature'], 'A 13th-century monastery in the forest, once famous for its school of manuscript copyists.', 'search:Manastir Rača'],
        ]],
        ['Užice', 43.8586, 19.8488, 'wiki:Užice', [
            ['Užice Old Town Fortress', 43.8560, 19.8350, ['History', 'Photography', 'Nature'], 'Ruins of a medieval fortress on a cliff above the Đetinja river gorge.', 'search:Stari grad Užice'],
            ['Potpeć Cave', 43.7950, 19.9350, ['Nature', 'Family', 'Hidden gems'], 'A cave with a 50-metre horseshoe-shaped entrance, the highest in the country.', 'search:Potpećka pećina'],
            ['Kadinjača Memorial', 43.9100, 19.7600, ['History', 'Art', 'Photography'], 'A dramatic white stone memorial on a mountain pass, remembering the battle of 1941.', 'wiki:Kadinjača Memorial Complex'],
        ]],
        ['Valjevo', 44.2750, 19.8900, 'wiki:Valjevo', [
            ['Tešnjar Old Quarter', 44.2700, 19.8900, ['History', 'Coffee', 'Architecture'], 'A curved riverside street of old craft shops, a favourite film set.', 'wiki:Tešnjar'],
            ['Brankovina', 44.3500, 19.8800, ['History', 'Spiritual', 'Family'], 'The village of poet Desanka Maksimović, with an old school, wooden houses and orchards.', 'search:Brankovina'],
            ['Gradac River Gorge', 44.2500, 19.8700, ['Nature', 'Cycling', 'Family'], 'One of the cleanest rivers in Serbia, with a shady path, swimming spots and a monastery.', 'search:reka Gradac Valjevo'],
        ]],
        ['Kraljevo', 43.7234, 20.6870, 'wiki:Kraljevo', [
            ['Žiča Monastery', 43.6960, 20.6450, ['Spiritual', 'History', 'Architecture'], 'A red-walled monastery from the 13th century where seven Serbian kings were crowned.', 'wiki:Žiča'],
            ['Studenica Monastery', 43.4860, 20.5310, ['Spiritual', 'Art', 'History'], 'A UNESCO World Heritage monastery of white marble with Byzantine frescoes from 1209.', 'wiki:Studenica Monastery'],
            ['Maglič Fortress', 43.6140, 20.5520, ['History', 'Photography', 'Nature'], 'A castle with eight towers on a hilltop above the Ibar gorge, the "Valley of Lilacs".', 'wiki:Maglič'],
        ]],
        ['Vrnjačka Banja', 43.6236, 20.8944, 'wiki:Vrnjačka Banja', [
            ['Bridge of Love', 43.6230, 20.8930, ['Photography', 'History', 'Family'], 'A small bridge covered with padlocks, the place where the lovers\' padlock custom began.', 'search:Most ljubavi Vrnjačka Banja'],
            ['Spa Park & Mineral Springs', 43.6220, 20.8950, ['Nature', 'Family', 'Coffee'], 'A long shady park with seven mineral springs; the warm one has exactly body temperature.', 'search:Vrnjačka Banja park'],
            ['Belimarković Mansion', 43.6200, 20.8900, ['Architecture', 'Art', 'History'], 'A white summer mansion in the style of northern Italian villas, today the spa museum.', 'search:Zamak Belimarković'],
        ]],
        ['Novi Pazar', 43.1367, 20.5122, 'wiki:Novi Pazar', [
            ['Sopoćani Monastery', 43.1180, 20.3740, ['Spiritual', 'Art', 'History'], 'A UNESCO World Heritage monastery with some of the finest frescoes of medieval Europe.', 'wiki:Sopoćani'],
            ['Old Bazaar & Altun-Alem Mosque', 43.1380, 20.5160, ['Markets', 'Food', 'Architecture'], 'An Ottoman-era bazaar of coppersmiths, pastry shops and the best mantije pies.', 'search:Novi Pazar stara čaršija'],
            ['Đurđevi Stupovi', 43.1560, 20.5000, ['Spiritual', 'History', 'Photography'], 'A hilltop monastery from 1171 with two towers, looking down on the old capital of Ras.', 'wiki:Đurđevi Stupovi'],
        ]],
        ['Čačak', 43.8914, 20.3497, 'wiki:Čačak', [
            ['Ovčar-Kablar Gorge', 43.9000, 20.2000, ['Nature', 'Photography', 'Cycling'], 'A winding river gorge between two mountains, with boat rides and a viewpoint over the meanders.', 'wiki:Ovčar-Kablar Gorge'],
            ['Monasteries of Ovčar-Kablar', 43.9050, 20.1900, ['Spiritual', 'History', 'Hidden gems'], 'Ten small monasteries hidden in the gorge, called the "Serbian Mount Athos".', 'search:Manastir Blagoveštenje Kablar'],
            ['Guča Trumpet Town', 43.7767, 20.2289, ['Music', 'Food', 'Nightlife'], 'The village that turns into the world capital of brass bands every August.', 'wiki:Guča Trumpet Festival'],
        ]],
        ['Nova Varoš', 43.4603, 19.8153, 'search:Nova Varoš panorama', [
            ['Uvac Meanders Viewpoint', 43.3600, 19.9500, ['Nature', 'Photography', 'Hidden gems'], 'The famous viewpoint over the river that twists like a green snake between white cliffs.', 'wiki:Uvac'],
            ['Zlatar Lake', 43.4000, 19.8300, ['Nature', 'Family', 'Cycling'], 'A long mountain lake surrounded by pine forest, known for clean air and quiet beaches.', 'search:Zlatarsko jezero'],
            ['Griffon Vulture Watch', 43.3700, 19.9600, ['Nature', 'Photography', 'Family'], 'A boat ride under the cliffs where one of the largest griffon vulture colonies in Europe nests.', 'wiki:Griffon vulture'],
        ]],
        ['Loznica', 44.5333, 19.2258, 'wiki:Loznica', [
            ['Tršić', 44.5000, 19.2700, ['History', 'Crafts', 'Family'], 'The birthplace of language reformer Vuk Karadžić: wooden houses, a watermill and craft workshops.', 'wiki:Tršić'],
            ['Tronoša Monastery', 44.4800, 19.2900, ['Spiritual', 'History', 'Nature'], 'A forest monastery where young Vuk learned to read, with a fountain of nine springs.', 'search:Manastir Tronoša'],
            ['Banja Koviljača Spa Park', 44.5150, 19.1550, ['Nature', 'Architecture', 'Family'], 'A royal spa with a grand park and the elegant Kur-salon from 1932.', 'wiki:Banja Koviljača'],
        ]],
    ],

    'Southern and Eastern Serbia' => [
        ['Niš', 43.3209, 21.8958, 'wiki:Niš', [
            ['Niš Fortress', 43.3260, 21.8950, ['History', 'Architecture', 'Music'], 'A well-kept Ottoman fortress that hosts a jazz festival every summer.', 'wiki:Niš Fortress'],
            ['Skull Tower', 43.3120, 21.9240, ['History', 'Hidden gems', 'Spiritual'], 'A tower built by the Ottomans from the skulls of Serbian rebels in 1809, today a quiet memorial.', 'search:Ćele kula Niš kapela'],
            ['Kazandžijsko Sokače', 43.3210, 21.8970, ['Food', 'Nightlife', 'Hidden gems'], 'The old coppersmiths\' alley, today a lively row of taverns.', 'search:Kazandžijsko sokače Niš'],
            ['Mediana Roman Villa', 43.3100, 21.9500, ['History', 'Art', 'Architecture'], 'The country estate of Emperor Constantine the Great, who was born in Niš, with floor mosaics.', 'wiki:Mediana'],
            ['Niš Burek Bakeries', 43.3190, 21.8940, ['Food', 'Markets', 'Coffee'], 'The city is famous for burek – best eaten warm for breakfast.', 'search:burek sa sirom'],
        ]],
        ['Smederevo', 44.6628, 20.9300, 'wiki:Smederevo', [
            ['Smederevo Fortress', 44.6690, 20.9290, ['History', 'Architecture', 'Photography'], 'One of the largest lowland fortresses in Europe, the last capital of medieval Serbia.', 'wiki:Smederevo Fortress'],
            ['Danube Quay', 44.6680, 20.9250, ['Nature', 'Coffee', 'Cycling'], 'A long riverside walk with floating cafés and a view of the fortress walls.', 'none'],
            ['Smederevka Wine Cellars', 44.6500, 20.9400, ['Wine', 'Food', 'History'], 'Hillside cellars that pour Smederevka, a light white grape grown here since Roman times.', 'none'],
        ]],
        ['Golubac', 44.6531, 21.6317, 'search:Golubac town', [
            ['Golubac Fortress', 44.6610, 21.6780, ['History', 'Photography', 'Architecture'], 'A fairy-tale fortress of ten towers rising straight from the Danube at the entrance to the Iron Gates.', 'wiki:Golubac Fortress'],
            ['Tumane Monastery', 44.6100, 21.6100, ['Spiritual', 'Nature', 'Hidden gems'], 'A forest monastery many people visit in the hope of healing.', 'search:Manastir Tumane'],
            ['Silver Lake', 44.7500, 21.4400, ['Nature', 'Family', 'Cycling'], 'A calm arm of the Danube with a sandy beach, called the "Serbian Sea".', 'none'],
        ]],
        ['Donji Milanovac', 44.4647, 22.1100, 'wiki:Donji Milanovac', [
            ['Lepenski Vir', 44.5570, 22.0260, ['History', 'Art', 'Family'], 'An 8,000-year-old settlement of fish-faced stone sculptures, one of the oldest in Europe.', 'wiki:Lepenski Vir'],
            ['Iron Gates Gorge Viewpoint', 44.6200, 22.2700, ['Nature', 'Photography', 'Hidden gems'], 'A cliff-top view of the narrowest and deepest point of the whole Danube.', 'wiki:Iron Gates'],
            ['Đerdap National Park Trails', 44.5300, 22.0500, ['Nature', 'Cycling', 'Photography'], 'Forest trails in the largest national park of Serbia, with lynx tracks and river views.', 'wiki:Đerdap National Park'],
        ]],
        ['Negotin', 44.2264, 22.5311, 'wiki:Negotin', [
            ['Rajac Wine Cellars', 44.0900, 22.5600, ['Wine', 'Architecture', 'Hidden gems'], 'A village of stone wine cellars from the 18th century, half dug into the ground.', 'search:Rajačke pivnice'],
            ['Mokranjac House', 44.2280, 22.5300, ['Music', 'History', 'Architecture'], 'The birthplace of composer Stevan Mokranjac, with a festival of choirs every September.', 'search:Mokranjčeva kuća Negotin'],
            ['Vratna Stone Gates', 44.3900, 22.3500, ['Nature', 'Photography', 'Hidden gems'], 'Three natural stone bridges over a small river, next to a medieval monastery.', 'none'],
        ]],
        ['Zaječar', 43.9042, 22.2847, 'wiki:Zaječar', [
            ['Felix Romuliana', 43.8990, 22.1860, ['History', 'Architecture', 'Art'], 'A UNESCO World Heritage palace of Emperor Galerius, with huge towers and floor mosaics.', 'wiki:Gamzigrad'],
            ["Radul-beg's House", 43.9040, 22.2850, ['History', 'Architecture', 'Crafts'], 'A 19th-century town house in Balkan style, today a small museum of old Zaječar.', 'search:Radul begov konak'],
            ['National Museum of Zaječar', 43.9030, 22.2800, ['History', 'Art', 'Family'], 'The home of the mosaics and the imperial portrait head found at Felix Romuliana.', 'search:Narodni muzej Zaječar'],
        ]],
        ['Pirot', 43.1531, 22.5861, 'wiki:Pirot', [
            ['Pirot Fortress', 43.1570, 22.5790, ['History', 'Architecture', 'Photography'], 'A compact medieval fortress in the middle of the town, called Momčilov Grad.', 'wiki:Pirot Fortress'],
            ['Pirot Kilim Weavers', 43.1540, 22.5880, ['Crafts', 'Art', 'Hidden gems'], 'Workshops where the famous two-sided wool carpets are still woven by hand.', 'search:Pirotski ćilim'],
            ['Zavoj Lake & Stara Planina', 43.2600, 22.6500, ['Nature', 'Photography', 'Cycling'], 'A blue mountain lake on the road to the highest peaks of Serbia.', 'search:Zavojsko jezero'],
        ]],
        ['Leskovac', 42.9981, 21.9461, 'wiki:Leskovac', [
            ['Leskovac Grill Street', 42.9980, 21.9450, ['Food', 'Markets', 'Nightlife'], 'The home of Serbian barbecue; every September the town grills the longest pljeskavica in the world.', 'wiki:Pljeskavica'],
            ['Justiniana Prima', 42.9530, 21.6700, ['History', 'Architecture', 'Hidden gems'], 'The ruins of a whole Byzantine city, built by Emperor Justinian near his birthplace.', 'wiki:Justiniana Prima'],
            ['Vučje Waterfall', 42.8600, 21.9100, ['Nature', 'Family', 'Photography'], 'A canyon with waterfalls, natural pools and one of the oldest hydroelectric plants in the world.', 'search:Vučjanka vodopad'],
        ]],
        ['Vranje', 42.5514, 21.9003, 'wiki:Vranje', [
            ['White Bridge', 42.5540, 21.9050, ['History', 'Photography', 'Hidden gems'], 'A small stone bridge from 1844 with a love story, the symbol of the town.', 'search:Beli most Vranje'],
            ["Pasha's Residence", 42.5530, 21.9000, ['History', 'Architecture', 'Music'], 'Two Ottoman houses from 1765, today the museum of the town of songs and Bora Stanković.', 'none'],
            ['Markovo Kale', 42.5800, 21.9100, ['History', 'Nature', 'Photography'], 'The ruins of a fortress on a rock above the town, with a wide view of the valley.', 'search:Markovo kale Vranje'],
        ]],
        ['Kuršumlija', 43.1408, 21.2678, 'search:Kuršumlija panorama', [
            ['Đavolja Varoš', 42.9920, 21.4040, ['Nature', 'Photography', 'Hidden gems'], '"Devil\'s Town": about two hundred earth pillars with stone caps, and two springs of red water.', 'wiki:Đavolja Varoš'],
            ['Prolom Banja Spa', 43.0400, 21.4000, ['Nature', 'Family', 'Food'], 'A quiet spa village in the hills, known for its mineral water and a small wooden church.', 'search:Prolom Banja'],
            ['Lukovska Banja Hot Springs', 43.1600, 21.0400, ['Nature', 'Family', 'Hidden gems'], 'The highest spa in Serbia, with open-air pools of hot spring water.', 'search:Lukovska Banja'],
        ]],
        ['Sokobanja', 43.6436, 21.8700, 'wiki:Sokobanja', [
            ['Sokograd Fortress', 43.6300, 21.8900, ['History', 'Nature', 'Photography'], 'The ruins of a medieval "falcon town" on a rock above the Moravica river.', 'wiki:Sokograd'],
            ['Turkish Bath Amam', 43.6440, 21.8700, ['History', 'Architecture', 'Family'], 'A 17th-century bath in the middle of the park, still in use, with warm mineral water.', 'search:Amam Sokobanja'],
            ['Ripaljka Waterfall', 43.6200, 21.9500, ['Nature', 'Photography', 'Family'], 'A chain of waterfalls on the way up to Mount Ozren.', 'none'],
        ]],
        ['Despotovac', 44.0919, 21.4400, 'search:Despotovac', [
            ['Manasija Monastery', 44.1000, 21.4680, ['Spiritual', 'History', 'Architecture'], 'A monastery behind eleven towers, the home of a famous medieval school of writers.', 'wiki:Manasija'],
            ['Resava Cave', 44.0730, 21.6280, ['Nature', 'Family', 'Photography'], 'One of the oldest caves in Serbia, with halls of red, yellow and white stone.', 'wiki:Resava Cave'],
            ['Lisine Waterfall', 44.0830, 21.6400, ['Nature', 'Food', 'Photography'], 'A 25-metre waterfall with trout restaurants along the stream.', 'search:Lisine vodopad Veliki buk'],
        ]],
        ['Kruševac', 43.5800, 21.3339, 'wiki:Kruševac', [
            ['Lazarica Church', 43.5840, 21.3250, ['Spiritual', 'Architecture', 'History'], 'A small church from 1376, the model of the Morava style of medieval Serbia.', 'wiki:Lazarica Church'],
            ["Lazar's Town", 43.5845, 21.3260, ['History', 'Family', 'Photography'], 'The remains of the medieval capital of Prince Lazar, with a tower and a museum in the park.', 'none'],
            ['Bagdala Hill', 43.5700, 21.3300, ['Nature', 'Coffee', 'Family'], 'A green hill above the town with walking paths and cafés with a view.', 'none'],
        ]],
    ],
];
