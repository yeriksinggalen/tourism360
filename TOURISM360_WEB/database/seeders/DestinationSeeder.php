<?php

namespace Database\Seeders;

use App\Models\Destination;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DestinationSeeder extends Seeder
{
    public function run(): void
    {
        // The locations are real. Their operational capacity is synthetic.
        $destinations = [
            'ubud' => [
                'name' => 'Ubud',
                'category' => 'Budaya',
                'province' => 'Bali',
                'province_en' => 'Bali',
                'lat' => '-8.506900',
                'lng' => '115.262300',
                'capacity' => 120,
                'description' => 'Jelajahi galeri seni, kerajinan, dan lanskap persawahan di kawasan Ubud, Kabupaten Gianyar.',
                'name_en' => 'Ubud',
                'category_en' => 'Culture',
                'regency_en' => 'Gianyar Regency',
                'description_en' => 'Explore art galleries, traditional crafts, and rice terrace landscapes around Ubud in Gianyar Regency.',
                'regency' => 'Kabupaten Gianyar',
                'timezone' => 'Asia/Makassar',
                'official_url' => 'https://www.indonesia.travel/sg/en/destination/bali-nusa-tenggara/bali/ubud',
                'visit_notes' => 'Susun kunjungan di pusat Ubud untuk melihat galeri, museum seni, dan Puri Saren. Rencanakan waktu terpisah untuk menyusuri kawasan persawahan Tegallalang.',
                'visit_notes_en' => 'Plan time for central Ubud galleries, art museums, and Puri Saren. Allow a separate visit for the Tegallalang rice terraces.',
                'travel_references' => [
                    ['label' => 'Agoda · Penginapan di Ubud', 'url' => 'https://www.agoda.com/en-us/ubud/maps/bali-id.html', 'kind' => 'stays'],
                ],
                'source_verified_at' => '2026-11-27',
            ],
            'borobudur' => [
                'name' => 'Borobudur',
                'category' => 'Warisan',
                'province' => 'Jawa Tengah',
                'province_en' => 'Central Java',
                'lat' => '-7.608000',
                'lng' => '110.204000',
                'capacity' => 100,
                'description' => 'Kenali relief dan arsitektur Candi Borobudur serta lanskap desa di sekitarnya, di Kabupaten Magelang.',
                'name_en' => 'Borobudur Temple',
                'category_en' => 'Heritage',
                'regency_en' => 'Magelang Regency',
                'description_en' => 'Explore the reliefs and architecture of Borobudur Temple, with the surrounding village landscape in Magelang Regency.',
                'regency' => 'Kabupaten Magelang',
                'timezone' => 'Asia/Jakarta',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/java/central-java/magelang---regency-borobudur',
                'visit_notes' => 'Candi Buddha dari abad ke-8 hingga ke-9. Periksa ketentuan kunjungan untuk akses pelataran dan struktur candi sebelum menentukan jadwal.',
                'visit_notes_en' => 'This Buddhist temple dates from the 8th to 9th centuries. Check current visitor rules for access to the platforms and monument before planning your visit.',
                'travel_references' => [
                    ['label' => 'InJourney · Informasi pengelola candi', 'url' => 'https://injourneydestination.id/destinations/borobudur/', 'kind' => 'official'],
                    ['label' => 'Tripadvisor · Ulasan Candi Borobudur', 'url' => 'https://www.tripadvisor.com/Attraction_Review-g790291-d320054-Reviews-Borobudur_Temple-Borobudur_Magelang_Central_Java_Java.html', 'kind' => 'reviews'],
                ],
                'source_verified_at' => '2026-11-27',
            ],
            'labuan-bajo' => [
                'name' => 'Labuan Bajo',
                'category' => 'Bahari',
                'province' => 'Nusa Tenggara Timur',
                'province_en' => 'East Nusa Tenggara',
                'lat' => '-8.496400',
                'lng' => '119.887700',
                'capacity' => 80,
                'description' => 'Susuri pesisir barat Flores, nikmati pemandangan perbukitan, dan kenali Labuan Bajo sebagai pintu masuk Kepulauan Komodo.',
                'name_en' => 'Labuan Bajo',
                'category_en' => 'Coastal',
                'regency_en' => 'West Manggarai Regency',
                'description_en' => 'Explore the western Flores coast, its hilltop views, and Labuan Bajo as a gateway to the Komodo Islands.',
                'regency' => 'Kabupaten Manggarai Barat',
                'timezone' => 'Asia/Makassar',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/bali-nusa-tenggara/east-nusa-tenggara/labuan-bajo',
                'visit_notes' => 'Jelajahi pesisir dan tradisi Manggarai. Untuk kunjungan ke pulau sekitar, konfirmasi pelabuhan keberangkatan, jadwal kapal, kondisi cuaca, dan izin dengan operator resmi.',
                'visit_notes_en' => 'Explore the coast and Manggarai traditions. For nearby islands, confirm your departure port, boat schedule, weather, and permits with an authorized operator.',
                'travel_references' => [
                    ['label' => 'Agoda · Penginapan di Labuan Bajo', 'url' => 'https://www.agoda.com/en-us/city/labuan-bajo-id.html', 'kind' => 'stays'],
                    ['label' => 'Traveloka · Aktivitas di Labuan Bajo', 'url' => 'https://www.traveloka.com/id-id/activities/indonesia/area/labuan-bajo-107706', 'kind' => 'activities'],
                ],
                'source_verified_at' => '2026-11-27',
            ],
            'bromo' => [
                'name' => 'Gunung Bromo',
                'category' => 'Alam',
                'province' => 'Jawa Timur',
                'province_en' => 'East Java',
                'lat' => '-7.942500',
                'lng' => '112.953000',
                'capacity' => 160,
                'description' => 'Jelajahi lanskap vulkanik Tengger, lautan pasir, dan jalur pandang di sekitar Gunung Bromo.',
                'name_en' => 'Mount Bromo',
                'category_en' => 'Nature',
                'regency_en' => 'The national park spans Malang, Lumajang, Pasuruan, and Probolinggo regencies',
                'description_en' => 'Explore the Tengger volcanic landscape, sea of sand, and viewpoints around Mount Bromo.',
                'regency' => 'Taman nasional mencakup Kabupaten Malang, Lumajang, Pasuruan, dan Probolinggo',
                'timezone' => 'Asia/Jakarta',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/java/east-java/bromo-tengger-semeru-national-park---mount-bromo',
                'visit_notes' => 'Akses darat antara lain melalui Ngadisari di Probolinggo dan Tosari di Pasuruan. Periksa pengumuman pengelola mengenai jalur yang dibuka dan aturan kawasan konservasi.',
                'visit_notes_en' => 'Road access includes Ngadisari in Probolinggo and Tosari in Pasuruan. Check park authority notices for open routes and conservation rules.',
                'travel_references' => [
                    ['label' => 'Traveloka · Tur di kawasan Bromo', 'url' => 'https://www.traveloka.com/id-id/activities/indonesia/area/bromo-area-30072927/day-tour', 'kind' => 'activities'],
                ],
                'source_verified_at' => '2026-11-27',
            ],
            'danau-toba' => [
                'name' => 'Danau Toba',
                'category' => 'Alam',
                'province' => 'Sumatera Utara',
                'province_en' => 'North Sumatra',
                'lat' => '2.679429',
                'lng' => '98.932011',
                'capacity' => 140,
                'description' => 'Kunjungi danau kaldera di Sumatera Utara serta temukan lanskap Pulau Samosir dan warisan budaya Batak.',
                'name_en' => 'Lake Toba',
                'category_en' => 'Nature',
                'regency_en' => 'Parapat, Simalungun Regency',
                'description_en' => 'Visit the North Sumatra caldera lake and explore Samosir Island and Batak cultural heritage.',
                'regency' => 'Parapat, Kabupaten Simalungun',
                'timezone' => 'Asia/Jakarta',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/sumatra/north-sumatra/lake-toba',
                'visit_notes' => 'Titik peta berada di kawasan Parapat. Jika perjalanan mencakup Samosir, alokasikan waktu untuk penyeberangan dan kunjungan ke desa budaya seperti Tomok atau Ambarita.',
                'visit_notes_en' => 'The map point is in Parapat. If your trip includes Samosir, allow time for the ferry and cultural villages such as Tomok or Ambarita.',
                'travel_references' => [
                    ['label' => 'Traveloka · Aktivitas di Danau Toba', 'url' => 'https://www.traveloka.com/id-id/activities/indonesia/city/danau-toba-107827', 'kind' => 'activities'],
                ],
                'source_verified_at' => '2026-11-27',
            ],
            'raja-ampat' => [
                'name' => 'Raja Ampat',
                'category' => 'Bahari',
                'province' => 'Papua Barat Daya',
                'province_en' => 'Southwest Papua',
                'lat' => '-0.433000',
                'lng' => '130.808000',
                'capacity' => 70,
                'description' => 'Jelajahi gugusan pulau karst, kampung pesisir, dan kawasan konservasi laut Raja Ampat.',
                'name_en' => 'Raja Ampat',
                'category_en' => 'Coastal',
                'regency_en' => 'Raja Ampat Regency',
                'description_en' => 'Explore Raja Ampat’s karst islands, coastal villages, and marine conservation areas.',
                'regency' => 'Kabupaten Raja Ampat',
                'timezone' => 'Asia/Jayapura',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/maluku-papua/southwest-papua/raja-ampat',
                'visit_notes' => 'Titik peta merujuk ke Waisai. Rencanakan penyeberangan lebih dahulu dan ikuti ketentuan kawasan konservasi untuk aktivitas perairan.',
                'visit_notes_en' => 'The map point refers to Waisai. Plan your ferry crossing ahead and follow conservation rules for marine activities.',
                'travel_references' => [
                    ['label' => 'Traveloka · Aktivitas di Raja Ampat', 'url' => 'https://www.traveloka.com/id-id/activities/indonesia/city/raja-ampat-107217', 'kind' => 'activities'],
                ],
                'source_verified_at' => '2026-11-27',
            ],
            'wakatobi' => [
                'name' => 'Wakatobi', 'name_en' => 'Wakatobi',
                'category' => 'Bahari', 'category_en' => 'Coastal',
                'province' => 'Sulawesi Tenggara', 'province_en' => 'Southeast Sulawesi',
                'lat' => '-5.315670', 'lng' => '123.585044', 'capacity' => 0,
                'description' => 'Jelajahi kepulauan Wangi-Wangi, Kaledupa, Tomia, dan Binongko dengan memperhatikan kawasan konservasi Taman Nasional Wakatobi.',
                'description_en' => 'Explore the Wangi-Wangi, Kaledupa, Tomia, and Binongko islands while respecting Wakatobi National Park conservation areas.',
                'regency' => 'Kabupaten Wakatobi', 'regency_en' => 'Wakatobi Regency',
                'timezone' => 'Asia/Makassar',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/sulawesi/southeast-sulawesi/wakatobi',
                'visit_notes' => 'Wangi-Wangi menjadi salah satu pintu masuk. Konfirmasikan penerbangan, jadwal kapal antarpulau, izin, dan operator aktivitas bahari sebelum berangkat.',
                'visit_notes_en' => 'Wangi-Wangi is one of the gateways. Confirm flights, inter-island boat schedules, permits, and marine activity operators before departure.',
                'travel_references' => [['label' => 'Traveloka · Panduan wisata Wakatobi', 'url' => 'https://www.traveloka.com/id-id/explore/destination/rekomendasi-wisata-wakatobi-favorit-traveller-acc/1001638', 'kind' => 'activities']],
                'source_verified_at' => '2026-11-27',
            ],
            'likupang' => [
                'name' => 'Pantai Likupang', 'name_en' => 'Likupang Beach',
                'category' => 'Bahari', 'category_en' => 'Coastal',
                'province' => 'Sulawesi Utara', 'province_en' => 'North Sulawesi',
                'lat' => '1.672000', 'lng' => '125.055300', 'capacity' => 0,
                'description' => 'Nikmati pantai berpasir putih dan perairan Likupang di Minahasa Utara, sekitar 48 km dari Manado.',
                'description_en' => 'Visit Likupang’s white-sand beaches and coastal waters in North Minahasa, about 48 km from Manado.',
                'regency' => 'Kabupaten Minahasa Utara', 'regency_en' => 'North Minahasa Regency',
                'timezone' => 'Asia/Makassar',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/sulawesi/north-sulawesi/likupang',
                'visit_notes' => 'Rute bus tersedia dari terminal Paal di Manado. Periksa tujuan akhir dan jadwal setempat; beberapa pantai dan pulau memerlukan perjalanan lanjutan.',
                'visit_notes_en' => 'Buses to Likupang are available from Manado’s Paal terminal. Confirm the final stop and local schedule; some beaches and islands require onward transport.',
                'travel_references' => [], 'source_verified_at' => '2026-11-27',
            ],
            'mandalika' => [
                'name' => 'Mandalika', 'name_en' => 'Mandalika',
                'category' => 'Alam', 'category_en' => 'Nature',
                'province' => 'Nusa Tenggara Barat', 'province_en' => 'West Nusa Tenggara',
                'lat' => '-8.871700', 'lng' => '116.279769', 'capacity' => 0,
                'description' => 'Kenali pesisir selatan Lombok, lanskap perbukitan, tradisi Sasak, dan kawasan Mandalika di Kabupaten Lombok Tengah.',
                'description_en' => 'Explore southern Lombok’s coastline, hills, Sasak traditions, and the Mandalika area in Central Lombok Regency.',
                'regency' => 'Kabupaten Lombok Tengah', 'regency_en' => 'Central Lombok Regency',
                'timezone' => 'Asia/Makassar',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/bali-nusa-tenggara/west-nusa-tenggara/lombok---mandalika',
                'visit_notes' => 'Bandara Internasional Lombok menjadi salah satu akses udara. Cek informasi operasional sirkuit, pantai, dan kegiatan budaya sesuai tanggal kunjungan.',
                'visit_notes_en' => 'Lombok International Airport is one air gateway. Check circuit, beach, and cultural event information for your travel dates.',
                'travel_references' => [], 'source_verified_at' => '2026-11-27',
            ],
            'tanjung-kelayang' => [
                'name' => 'Tanjung Kelayang', 'name_en' => 'Tanjung Kelayang',
                'category' => 'Bahari', 'category_en' => 'Coastal',
                'province' => 'Kepulauan Bangka Belitung', 'province_en' => 'Bangka Belitung Islands',
                'lat' => '-2.559783', 'lng' => '107.669519', 'capacity' => 0,
                'description' => 'Kunjungi kawasan pantai dan batu granit Belitung yang menjadi titik keberangkatan menuju pulau-pulau sekitar.',
                'description_en' => 'Visit Belitung’s beach and granite formations, a departure point for nearby island-hopping routes.',
                'regency' => 'Kecamatan Sijuk, Kabupaten Belitung', 'regency_en' => 'Sijuk District, Belitung Regency',
                'timezone' => 'Asia/Jakarta',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/sumatra/bangka-belitung-islands/belitung---tanjung-kelayang',
                'visit_notes' => 'Perjalanan island hopping bergantung pada cuaca laut dan operator perahu. Konfirmasikan titik keberangkatan dan keselamatan pelayaran sebelum berangkat.',
                'visit_notes_en' => 'Island-hopping trips depend on sea conditions and boat operators. Confirm the departure point and sailing safety before leaving.',
                'travel_references' => [['label' => 'Traveloka · Panduan wisata Belitung', 'url' => 'https://www.traveloka.com/id-id/explore/destination/rekomendasi-hotel-belitung-dengan-view-pantai-acc/1002076', 'kind' => 'stays']],
                'source_verified_at' => '2026-11-27',
            ],
            'morotai' => [
                'name' => 'Pulau Morotai', 'name_en' => 'Morotai Island',
                'category' => 'Bahari', 'category_en' => 'Coastal',
                'province' => 'Maluku Utara', 'province_en' => 'North Maluku',
                'lat' => '2.051459', 'lng' => '128.292485', 'capacity' => 0,
                'description' => 'Jelajahi pantai, lokasi selam, dan peninggalan sejarah Perang Dunia II di Pulau Morotai, Maluku Utara.',
                'description_en' => 'Explore beaches, dive sites, and World War II heritage on Morotai Island in North Maluku.',
                'regency' => 'Kabupaten Pulau Morotai', 'regency_en' => 'Morotai Island Regency',
                'timezone' => 'Asia/Jayapura',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/maluku-papua/north-maluku/halmahera-island---morotai-island',
                'visit_notes' => 'Daruba menjadi pusat akses di pulau. Perjalanan dapat melibatkan penerbangan atau feri melalui Ternate dan Tobelo; konfirmasikan jadwal transportasi sebelum berangkat.',
                'visit_notes_en' => 'Daruba is the island’s main access town. Travel may involve flights or ferries via Ternate and Tobelo; confirm transport schedules before departure.',
                'travel_references' => [], 'source_verified_at' => '2026-11-27',
            ],
            'jakarta' => [
                'name' => 'Jakarta', 'name_en' => 'Jakarta',
                'category' => 'Kota', 'category_en' => 'City',
                'province' => 'DKI Jakarta', 'province_en' => 'Jakarta Special Capital Region',
                'lat' => '-6.175402', 'lng' => '106.827169', 'capacity' => 0,
                'description' => 'Jelajahi museum, kawasan bersejarah, taman, dan kuliner di pusat kota Jakarta.',
                'description_en' => 'Explore museums, historic districts, parks, and food around central Jakarta.',
                'regency' => 'Kota Administrasi Jakarta Pusat', 'regency_en' => 'Central Jakarta Administrative City',
                'timezone' => 'Asia/Jakarta',
                'official_url' => 'https://www.indonesia.travel/id/id/destination/java/jakarta/dki-jakarta',
                'visit_notes' => 'Sesuaikan waktu perjalanan dengan kondisi lalu lintas dan jam operasional lokasi. Gunakan informasi resmi untuk layanan transportasi dan akses kawasan.',
                'visit_notes_en' => 'Plan around traffic and venue hours. Check official sources for transport services and access to each area.',
                'travel_references' => [], 'source_verified_at' => '2026-11-27',
            ],
            'nusa-penida' => [
                'name' => 'Nusa Penida', 'name_en' => 'Nusa Penida',
                'category' => 'Bahari', 'category_en' => 'Coastal',
                'province' => 'Bali', 'province_en' => 'Bali',
                'lat' => '-8.745588', 'lng' => '115.534681', 'capacity' => 0,
                'description' => 'Kenali tebing kapur, pantai, dan situs budaya di Nusa Penida, Kabupaten Klungkung.',
                'description_en' => 'Explore Nusa Penida’s limestone cliffs, beaches, and cultural sites in Klungkung Regency.',
                'regency' => 'Kabupaten Klungkung', 'regency_en' => 'Klungkung Regency',
                'timezone' => 'Asia/Makassar',
                'official_url' => 'https://www.indonesia.travel/id/id/travel-ideas/adventure/nusa-penida',
                'visit_notes' => 'Akses pulau menggunakan kapal dari pelabuhan Bali. Beberapa jalur pantai curam dan tidak memiliki pagar lengkap; nilai kemampuan fisik dan kondisi lokasi sebelum turun.',
                'visit_notes_en' => 'Reach the island by boat from Bali. Some coastal paths are steep and have limited barriers; assess your mobility and local conditions before descending.',
                'travel_references' => [], 'source_verified_at' => '2026-11-27',
            ],
        ];

        foreach ($destinations as $slug => $destination) {
            $destination = array_merge($destination, config("destination_logistics.{$slug}", []));

            if (! app()->environment('local', 'testing')) {
                $destination['capacity'] = 0;
            }

            $record = Destination::query()->firstOrCreate(['slug' => $slug], $destination + ['status' => 'published']);
            foreach ([
                'regency', 'timezone', 'official_url', 'visit_notes', 'travel_references',
                'name_en', 'category_en', 'province_en', 'regency_en', 'description_en', 'visit_notes_en', 'source_verified_at',
                'transport_options', 'accommodation_areas',
            ] as $field) {
                if ($record->getAttribute($field) === null) {
                    $record->setAttribute($field, $destination[$field]);
                }
            }

            $accommodationAreas = $record->getAttribute('accommodation_areas');
            if (is_array($accommodationAreas)) {
                foreach ($accommodationAreas as $index => $area) {
                    if (is_array($area) && ($area['provider_label'] ?? null) === 'Cari penginapan di Traveloka' && blank($area['provider_label_en'] ?? null)) {
                        $accommodationAreas[$index]['provider_label_en'] = 'Find stays on Traveloka';
                    }
                }
                $record->setAttribute('accommodation_areas', $accommodationAreas);
            }

            $transportOptions = $record->getAttribute('transport_options');
            if (is_array($transportOptions)) {
                foreach ($transportOptions as $index => $option) {
                    if (is_array($option) && ($option['source_label'] ?? null) === 'Indonesia Travel · panduan destinasi' && blank($option['source_label_en'] ?? null)) {
                        $transportOptions[$index]['source_label_en'] = 'Indonesia Travel · destination guide';
                    }
                }
                $record->setAttribute('transport_options', $transportOptions);
            }

            if ($slug === 'ubud' && $record->official_url === 'https://www.indonesia.travel/globalassets/inspiration/6-destinasi-wisata-petualangan-indonesia.pdf') {
                $record->official_url = $destination['official_url'];
            }

            $destinationActivityPages = [
                'labuan-bajo' => ['Traveloka · Aktivitas di Labuan Bajo', 'https://www.traveloka.com/id-id/activities/indonesia/area/labuan-bajo-107706'],
                'bromo' => ['Traveloka · Tur di kawasan Bromo', 'https://www.traveloka.com/id-id/activities/indonesia/area/bromo-area-30072927/day-tour'],
                'raja-ampat' => ['Traveloka · Aktivitas di Raja Ampat', 'https://www.traveloka.com/id-id/activities/indonesia/city/raja-ampat-107217'],
            ];
            $travelReferences = $record->getAttribute('travel_references');
            if (isset($destinationActivityPages[$slug]) && is_array($travelReferences)) {
                foreach ($travelReferences as $index => $reference) {
                    if (is_array($reference) && ($reference['url'] ?? null) === 'https://www.traveloka.com/id-id/activities/indonesia/country/indonesia-100003/tour/nature-adventure') {
                        [$label, $url] = $destinationActivityPages[$slug];
                        $travelReferences[$index]['label'] = $label;
                        $travelReferences[$index]['url'] = $url;
                    }
                }
                $record->setAttribute('travel_references', $travelReferences);
            }

            $record->save();
        }

        $borobudur = Destination::query()->where('slug', 'borobudur')->firstOrFail();
        DB::table('virtual_tours')->updateOrInsert(
            ['destination_id' => $borobudur->id, 'title' => 'Jelajah Candi Borobudur'],
            ['panorama_url' => 'https://artsandculture.google.com/streetview/borobudur-temple/EgFSMuYLNZ53Zg', 'updated_at' => now()],
        );
    }
}
