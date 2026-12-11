<?php

namespace Database\Seeders;

use App\Models\Destino;
use Illuminate\Database\Seeder;

/**
 * 8 «lugares que enamoran» agregados el 11/12/2026, cada uno completo:
 * español, inglés, francés y ubicación en el mapa.
 *
 * Usa firstOrCreate: si el destino ya existe (mismo nombre) NO lo cambia, así no se
 * borra lo que el administrador haya editado en la página publicada.
 * Lo usan DatabaseSeeder, ProduccionSeeder y la migración 2026_12_11_000015
 * (que los agrega a las páginas que ya estaban publicadas).
 * Fotos y créditos: public/img/destinos y public/img/CREDITOS.txt.
 */
class DestinosNuevosSeeder extends Seeder
{
    public const DESTINOS = [
        [
            'nombre' => 'Las Terrenas',
            'provincia' => 'Samaná',
            'tipo' => 'playa',
            'foto' => 'img/destinos/las-terrenas.jpg',
            'latitud' => 19.3197, 'longitud' => -69.5425,
            'descripcion' => 'Playas, comida y atardeceres. Un pueblo de pescadores convertido en uno de los rincones más bonitos de Samaná: playas de arena dorada bordeadas de cocoteros, restaurantes frente al mar con pescado fresco y algunos de los atardeceres más lindos del país.',
            'actividades' => ['Playa Cosón y playa Bonita', 'Playa Las Ballenas y Punta Popy', 'Pescado frito y comida frente al mar', 'Atardecer en la playa', 'Excursión al Salto del Limón'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'Beaches, food and sunsets. A fishing village that has become one of the most beautiful corners of Samaná: golden-sand beaches lined with coconut palms, seafront restaurants serving fresh fish and some of the loveliest sunsets in the country.',
                    'actividades' => ['Cosón and Bonita beaches', 'Las Ballenas beach and Punta Popy', 'Fried fish and seafront dining', 'Sunset on the beach', 'Trip to El Limón waterfall'],
                ],
                'fr' => [
                    'descripcion' => 'Plages, gastronomie et couchers de soleil. Un village de pêcheurs devenu l\'un des plus beaux coins de Samaná : des plages de sable doré bordées de cocotiers, des restaurants face à la mer servant du poisson frais et parmi les plus beaux couchers de soleil du pays.',
                    'actividades' => ['Plages de Cosón et Bonita', 'Plage Las Ballenas et Punta Popy', 'Poisson frit et repas face à la mer', 'Coucher de soleil sur la plage', 'Excursion à la cascade El Limón'],
                ],
            ],
        ],
        [
            'nombre' => 'Isla Saona',
            'provincia' => 'La Altagracia',
            'tipo' => 'playa',
            'foto' => 'img/destinos/isla-saona.jpg',
            'latitud' => 18.1580, 'longitud' => -68.7290,
            'descripcion' => 'Isla paradisíaca del Caribe. La isla más grande del país, dentro del Parque Nacional del Este: playas de arena blanca, palmeras inclinadas sobre el mar y la piscina natural, un banco de arena con agua por la rodilla donde viven estrellas de mar.',
            'actividades' => ['Catamarán desde Bayahibe', 'Piscina natural y estrellas de mar (solo para mirar)', 'Playa Canto de la Playa', 'Pueblo de pescadores de Mano Juan', 'Almuerzo en la playa'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'A Caribbean island paradise. The largest island in the country, inside Parque Nacional del Este: white-sand beaches, palm trees leaning over the sea and the natural pool, a knee-deep sandbank that is home to starfish.',
                    'actividades' => ['Catamaran from Bayahibe', 'Natural pool and starfish (look, don\'t touch)', 'Canto de la Playa beach', 'Mano Juan fishing village', 'Lunch on the beach'],
                ],
                'fr' => [
                    'descripcion' => 'Une île paradisiaque des Caraïbes. La plus grande île du pays, dans le parc national de l\'Est : des plages de sable blanc, des palmiers penchés sur la mer et la piscine naturelle, un banc de sable avec de l\'eau jusqu\'aux genoux où vivent des étoiles de mer.',
                    'actividades' => ['Catamaran depuis Bayahibe', 'Piscine naturelle et étoiles de mer (à regarder sans toucher)', 'Plage Canto de la Playa', 'Village de pêcheurs de Mano Juan', 'Déjeuner sur la plage'],
                ],
            ],
        ],
        [
            'nombre' => 'Bayahibe',
            'provincia' => 'La Altagracia',
            'tipo' => 'playa',
            'foto' => 'img/destinos/bayahibe.jpg',
            'latitud' => 18.3725, 'longitud' => -68.8389,
            'descripcion' => 'Pueblo pesquero y buceo. Un pueblito tranquilo del este con aguas color turquesa, punto de salida hacia las islas Saona y Catalina, y uno de los mejores lugares del país para bucear, con arrecifes de coral y barcos hundidos.',
            'actividades' => ['Buceo y snorkel en los arrecifes', 'Playa Dominicus', 'Excursión a isla Saona e isla Catalina', 'Sendero del Padre Nuestro (Parque Nacional del Este)', 'Paseo en lancha al atardecer'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'Fishing village and diving. A quiet little town in the east with turquoise water, the starting point for trips to Saona and Catalina islands, and one of the best places in the country for diving, with coral reefs and shipwrecks.',
                    'actividades' => ['Diving and snorkelling on the reefs', 'Dominicus beach', 'Trip to Saona and Catalina islands', 'Padre Nuestro trail (Parque Nacional del Este)', 'Sunset boat ride'],
                ],
                'fr' => [
                    'descripcion' => 'Village de pêcheurs et plongée. Un petit village tranquille de l\'est aux eaux turquoise, point de départ vers les îles Saona et Catalina, et l\'un des meilleurs endroits du pays pour plonger, avec des récifs coralliens et des épaves.',
                    'actividades' => ['Plongée et snorkeling sur les récifs', 'Plage Dominicus', 'Excursion aux îles Saona et Catalina', 'Sentier du Padre Nuestro (parc national de l\'Est)', 'Balade en bateau au coucher du soleil'],
                ],
            ],
        ],
        [
            'nombre' => 'Cabarete',
            'provincia' => 'Puerto Plata',
            'tipo' => 'playa',
            'foto' => 'img/destinos/cabarete.jpg',
            'latitud' => 19.7500, 'longitud' => -70.4083,
            'descripcion' => 'Viento, olas y deportes acuáticos. En la costa norte, Cabarete es la capital del kitesurf y el windsurf del Caribe gracias a sus vientos constantes. De día, playa y deportes; de noche, restaurantes y música en la arena.',
            'actividades' => ['Clases de kitesurf y windsurf', 'Surf en playa Encuentro', 'Parque Nacional El Choco y sus lagunas', 'Cabalgata por la playa', 'Cena con los pies en la arena'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'Wind, waves and water sports. On the north coast, Cabarete is the kitesurfing and windsurfing capital of the Caribbean thanks to its steady winds. By day, beach and sports; by night, restaurants and music on the sand.',
                    'actividades' => ['Kitesurfing and windsurfing lessons', 'Surfing at Encuentro beach', 'El Choco National Park and its lagoons', 'Horseback ride along the beach', 'Dinner with your feet in the sand'],
                ],
                'fr' => [
                    'descripcion' => 'Vent, vagues et sports nautiques. Sur la côte nord, Cabarete est la capitale du kitesurf et de la planche à voile des Caraïbes grâce à ses vents réguliers. Le jour, plage et sports ; le soir, restaurants et musique sur le sable.',
                    'actividades' => ['Cours de kitesurf et de planche à voile', 'Surf à la plage Encuentro', 'Parc national El Choco et ses lagunes', 'Balade à cheval sur la plage', 'Dîner les pieds dans le sable'],
                ],
            ],
        ],
        [
            'nombre' => 'Los Haitises',
            'provincia' => 'Hato Mayor',
            'tipo' => 'montaña',
            'foto' => 'img/destinos/los-haitises.jpg',
            'latitud' => 19.0500, 'longitud' => -69.6000,
            'descripcion' => 'Manglares, cuevas y naturaleza virgen. Parque nacional en la bahía de Samaná con cientos de mogotes cubiertos de selva, manglares y cuevas con pinturas de los taínos. Se recorre en bote y es refugio de pelícanos, fragatas y garzas.',
            'actividades' => ['Recorrido en bote por los manglares', 'Cueva de la Línea y cueva de San Gabriel (arte taíno)', 'Cayo de los Pájaros', 'Observación de aves', 'Kayak en la bahía'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'Mangroves, caves and untouched nature. A national park on Samaná Bay with hundreds of jungle-covered limestone hills, mangroves and caves with Taíno paintings. It is explored by boat and is a refuge for pelicans, frigatebirds and herons.',
                    'actividades' => ['Boat tour through the mangroves', 'La Línea and San Gabriel caves (Taíno art)', 'Cayo de los Pájaros (bird island)', 'Bird watching', 'Kayaking in the bay'],
                ],
                'fr' => [
                    'descripcion' => 'Mangroves, grottes et nature sauvage. Un parc national dans la baie de Samaná avec des centaines de collines calcaires couvertes de jungle, des mangroves et des grottes ornées de peintures taïnos. On le visite en bateau ; c\'est le refuge des pélicans, des frégates et des hérons.',
                    'actividades' => ['Balade en bateau dans les mangroves', 'Grottes de La Línea et de San Gabriel (art taïno)', 'Cayo de los Pájaros (île aux oiseaux)', 'Observation des oiseaux', 'Kayak dans la baie'],
                ],
            ],
        ],
        [
            'nombre' => 'Lago Enriquillo',
            'provincia' => 'Independencia',
            'tipo' => 'montaña',
            'foto' => 'img/destinos/lago-enriquillo.jpg',
            'latitud' => 18.5000, 'longitud' => -71.6167,
            'descripcion' => 'Naturaleza única bajo el nivel del mar. El lago más grande del Caribe y el punto más bajo de las Antillas, a unos 40 metros bajo el nivel del mar. Sus aguas saladas rodean la isla Cabritos, hogar de cocodrilos americanos, iguanas rinoceronte y flamencos.',
            'actividades' => ['Visita a la isla Cabritos', 'Observación de cocodrilos e iguanas', 'Las Caritas (petroglifos taínos)', 'Flamencos en la orilla', 'Atardecer sobre el lago'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'Unique nature below sea level. The largest lake in the Caribbean and the lowest point in the Antilles, about 40 metres below sea level. Its salty waters surround Cabritos Island, home to American crocodiles, rhinoceros iguanas and flamingos.',
                    'actividades' => ['Visit to Cabritos Island', 'Crocodile and iguana watching', 'Las Caritas (Taíno petroglyphs)', 'Flamingos on the shore', 'Sunset over the lake'],
                ],
                'fr' => [
                    'descripcion' => 'Une nature unique sous le niveau de la mer. Le plus grand lac des Caraïbes et le point le plus bas des Antilles, à environ 40 mètres sous le niveau de la mer. Ses eaux salées entourent l\'île Cabritos, où vivent des crocodiles américains, des iguanes rhinocéros et des flamants.',
                    'actividades' => ['Visite de l\'île Cabritos', 'Observation des crocodiles et des iguanes', 'Las Caritas (pétroglyphes taïnos)', 'Flamants sur la rive', 'Coucher de soleil sur le lac'],
                ],
            ],
        ],
        [
            'nombre' => 'Pico Duarte',
            'provincia' => 'La Vega',
            'tipo' => 'montaña',
            'foto' => null,   // sin foto todavía: sale el marcador hasta tener una propia o con permiso
            'latitud' => 19.0228, 'longitud' => -70.9984,
            'descripcion' => 'La montaña más alta del Caribe. Con 3,087 metros, es la cima más alta de las Antillas. La subida, de dos o tres días por los parques nacionales Armando Bermúdez y José del Carmen Ramírez, atraviesa bosques de pinos y premia con un amanecer sobre las nubes.',
            'actividades' => ['Subida desde La Ciénaga de Manabao', 'Noche en el refugio de La Compartición', 'Amanecer en la cima', 'Valle del Tetero', 'Bosques de pinos y ríos de montaña'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'The highest mountain in the Caribbean. At 3,087 metres, it is the highest peak in the Antilles. The two- or three-day climb through the Armando Bermúdez and José del Carmen Ramírez national parks crosses pine forests and rewards you with a sunrise above the clouds.',
                    'actividades' => ['Climb from La Ciénaga de Manabao', 'Night at the La Compartición shelter', 'Sunrise at the summit', 'Tetero Valley', 'Pine forests and mountain rivers'],
                ],
                'fr' => [
                    'descripcion' => 'La plus haute montagne des Caraïbes. Avec 3 087 mètres, c\'est le plus haut sommet des Antilles. L\'ascension, de deux ou trois jours à travers les parcs nationaux Armando Bermúdez et José del Carmen Ramírez, traverse des forêts de pins et récompense par un lever de soleil au-dessus des nuages.',
                    'actividades' => ['Montée depuis La Ciénaga de Manabao', 'Nuit au refuge de La Compartición', 'Lever de soleil au sommet', 'Vallée du Tetero', 'Forêts de pins et rivières de montagne'],
                ],
            ],
        ],
        [
            'nombre' => 'Salto del Limón',
            'provincia' => 'Samaná',
            'tipo' => 'montaña',
            'foto' => 'img/destinos/salto-del-limon.jpg',
            'latitud' => 19.2878, 'longitud' => -69.4430,
            'descripcion' => 'Cascada en plena selva. Una cascada de unos 40 metros escondida en las montañas de Samaná. Se llega caminando o a caballo por senderos entre cocoteros y ríos, y al final se puede nadar en su poza de agua fresca.',
            'actividades' => ['Cabalgata hasta la cascada', 'Caminata por el sendero', 'Baño en la poza', 'Almuerzo criollo en El Limón', 'Playa Morón y playa El Limón'],
            'traducciones' => [
                'en' => [
                    'descripcion' => 'A waterfall in the heart of the jungle. A waterfall about 40 metres high hidden in the mountains of Samaná. You reach it on foot or on horseback along trails through coconut groves and rivers, and at the end you can swim in its cool pool.',
                    'actividades' => ['Horseback ride to the waterfall', 'Hike along the trail', 'Swim in the pool', 'Creole lunch in El Limón', 'Morón and El Limón beaches'],
                ],
                'fr' => [
                    'descripcion' => 'Une cascade en pleine jungle. Une cascade d\'environ 40 mètres cachée dans les montagnes de Samaná. On y arrive à pied ou à cheval par des sentiers entre cocotiers et rivières, et on peut se baigner dans son bassin d\'eau fraîche.',
                    'actividades' => ['Balade à cheval jusqu\'à la cascade', 'Randonnée sur le sentier', 'Baignade dans le bassin', 'Déjeuner créole à El Limón', 'Plages Morón et El Limón'],
                ],
            ],
        ],
    ];

    public function run(): void
    {
        foreach (self::DESTINOS as $datos) {
            $destino = Destino::firstOrCreate(['nombre' => $datos['nombre']], $datos);

            // Si ya existía sin ubicación, se le pone (lo demás no se toca)
            if ($destino->latitud === null) {
                $destino->update(['latitud' => $datos['latitud'], 'longitud' => $datos['longitud']]);
            }
        }
    }
}
