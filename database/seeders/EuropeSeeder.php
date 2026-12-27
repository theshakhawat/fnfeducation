<?php

namespace Database\Seeders;

use App\Enums\CourseLevel;
use App\Models\Country;
use App\Models\Course;
use App\Models\University;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * European study destinations with their universities and English-taught courses.
 *
 * Safe to run on a live site: existing records are never changed, only missing ones are added.
 *
 *     php artisan db:seed --class=EuropeSeeder
 *
 * World rankings are from the QS World University Rankings 2027 (null = no exact position found).
 * Tuition is per year for non-EU students (null = not confirmed, 0 = no tuition fee).
 */
class EuropeSeeder extends Seeder
{
    use WithoutModelEvents;

    private const BACHELOR = CourseLevel::Bachelor;

    private const MASTER = CourseLevel::Master;

    /**
     * @var array<string, array{name: string, currency: string, intakes: array<int, string>, description: string}> keyed by country code
     */
    public const COUNTRIES = [
        'IT' => [
            'name' => 'Italy', 'currency' => 'EUR', 'intakes' => ['September'],
            'description' => 'Study in Italy at some of the oldest universities in Europe, with income-based tuition fees, regional scholarships and a wide choice of English-taught degrees.',
        ],
        'DK' => [
            'name' => 'Denmark', 'currency' => 'EUR', 'intakes' => ['September'],
            'description' => 'Study in Denmark for project-based learning, close links with industry and a wide range of English-taught master\'s degrees.',
        ],
        'FI' => [
            'name' => 'Finland', 'currency' => 'EUR', 'intakes' => ['August'],
            'description' => 'Study in Finland for high-quality teaching, strong technology and research programmes, and a safe, student-friendly environment.',
        ],
        'SE' => [
            'name' => 'Sweden', 'currency' => 'SEK', 'intakes' => ['August'],
            'description' => 'Study in Sweden at innovative, research-led universities with a large choice of English-taught master\'s degrees.',
        ],
        'DE' => [
            'name' => 'Germany', 'currency' => 'EUR', 'intakes' => ['October'],
            'description' => 'Study in Germany at public universities with little or no tuition fee in many states, and world-class engineering and science programmes.',
        ],
        'HU' => [
            'name' => 'Hungary', 'currency' => 'EUR', 'intakes' => ['September'],
            'description' => 'Study in Hungary for affordable tuition, a low cost of living and long-established English-taught degrees in the heart of Europe.',
        ],
        'MT' => [
            'name' => 'Malta', 'currency' => 'EUR', 'intakes' => ['October'],
            'description' => 'Study in Malta, an English-speaking EU country in the Mediterranean with a friendly, international student community.',
        ],
        'LT' => [
            'name' => 'Lithuania', 'currency' => 'EUR', 'intakes' => ['September'],
            'description' => 'Study in Lithuania for affordable tuition, modern campuses and English-taught degrees in technology, business and medicine.',
        ],
    ];

    /**
     * Each course is [title, level, duration, tuition fee per year]. "ielts" is the usual minimum per level;
     * "currency" replaces the country's currency.
     *
     * @var array<string, array<int, array{name: string, city: string, ranking: int|null, website: string, currency?: string, ielts?: array<string, float>, courses: array<int, array{0: string, 1: CourseLevel, 2: string|null, 3: int|null}>}>> keyed by country code
     */
    public const UNIVERSITIES = [
        'IT' => [
            ['name' => 'Politecnico di Milano', 'city' => 'Milan', 'ranking' => 87, 'website' => 'https://www.polimi.it', 'courses' => [
                ['MSc Computer Science and Engineering', self::MASTER, '2 years', 3943],
                ['MSc Management Engineering', self::MASTER, '2 years', 3943],
                ['MSc Mechanical Engineering', self::MASTER, '2 years', 3943],
                ['MSc Automation and Control Engineering', self::MASTER, '2 years', 3943],
            ]],
            ['name' => 'Sapienza University of Rome', 'city' => 'Rome', 'ranking' => 111, 'website' => 'https://www.uniroma1.it', 'courses' => [
                ['BSc Applied Computer Science and Artificial Intelligence', self::BACHELOR, '3 years', null],
                ['MSc Data Science', self::MASTER, '2 years', null],
                ['MSc Artificial Intelligence and Robotics', self::MASTER, '2 years', null],
                ['MSc Cybersecurity', self::MASTER, '2 years', null],
            ]],
            ['name' => 'University of Bologna', 'city' => 'Bologna', 'ranking' => 123, 'website' => 'https://www.unibo.it', 'courses' => [
                ['BSc Business and Economics', self::BACHELOR, '3 years', null],
                ['MSc Artificial Intelligence', self::MASTER, '2 years', null],
                ['Medicine and Surgery (Single-Cycle)', self::MASTER, '6 years', null],
            ]],
            ['name' => 'University of Padua', 'city' => 'Padua', 'ranking' => 204, 'website' => 'https://www.unipd.it', 'courses' => [
                ['BSc Psychological Science', self::BACHELOR, '3 years', null],
                ['MSc Data Science', self::MASTER, '2 years', null],
                ['MSc Computer Engineering', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Politecnico di Torino', 'city' => 'Turin', 'ranking' => 206, 'website' => 'https://www.polito.it', 'courses' => [
                ['BSc Computer Engineering', self::BACHELOR, '3 years', null],
                ['BSc Automotive Engineering', self::BACHELOR, '3 years', null],
                ['MSc Data Science and Engineering', self::MASTER, '2 years', null],
                ['MSc Mechatronic Engineering', self::MASTER, '2 years', null],
            ]],
            ['name' => 'University of Milan', 'city' => 'Milan', 'ranking' => 270, 'website' => 'https://www.unimi.it', 'courses' => [
                ['BA International Politics, Law and Economics', self::BACHELOR, '3 years', null],
                ['MSc Data Science for Economics', self::MASTER, '2 years', null],
                ['MSc Economics and Political Science', self::MASTER, '2 years', null],
            ]],
            ['name' => 'University of Pisa', 'city' => 'Pisa', 'ranking' => 341, 'website' => 'https://www.unipi.it', 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Data Science and Business Informatics', self::MASTER, '2 years', null],
            ]],
        ],
        'DK' => [
            ['name' => 'University of Copenhagen', 'city' => 'Copenhagen', 'ranking' => 90, 'website' => 'https://www.ku.dk', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Economics', self::MASTER, '2 years', null],
                ['MSc Bioinformatics', self::MASTER, '2 years', null],
                ['MSc Global Health', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Technical University of Denmark', 'city' => 'Kongens Lyngby', 'ranking' => 105, 'website' => 'https://www.dtu.dk', 'ielts' => ['bachelor' => 6.5, 'master' => 6.5], 'courses' => [
                ['BSc General Engineering', self::BACHELOR, '3 years', null],
                ['MSc Computer Science and Engineering', self::MASTER, '2 years', null],
                ['MSc Business Analytics', self::MASTER, '2 years', null],
                ['MSc Wind Energy', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Aarhus University', 'city' => 'Aarhus', 'ranking' => 128, 'website' => 'https://international.au.dk', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Data Science', self::MASTER, '2 years', null],
                ['MSc Economics and Business Administration', self::MASTER, '2 years', null],
            ]],
            ['name' => 'University of Southern Denmark', 'city' => 'Odense', 'ranking' => 283, 'website' => 'https://www.sdu.dk', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Robot Systems Engineering', self::MASTER, '2 years', 17300],
                ['MSc Mechatronics Engineering', self::MASTER, '2 years', 17300],
                ['MSc Economics and Business Administration', self::MASTER, '2 years', 15000],
            ]],
            ['name' => 'Aalborg University', 'city' => 'Aalborg', 'ranking' => 329, 'website' => 'https://www.en.aau.dk', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Architecture', self::MASTER, '2 years', 15490],
                ['MSc Energy Engineering', self::MASTER, '2 years', null],
                ['MSc Structural and Civil Engineering', self::MASTER, '2 years', null],
            ]],
            ['name' => 'IT University of Copenhagen', 'city' => 'Copenhagen', 'ranking' => null, 'website' => 'https://en.itu.dk', 'currency' => 'DKK', 'ielts' => ['bachelor' => 6.5, 'master' => 6.5], 'courses' => [
                ['BSc Global Business Informatics', self::BACHELOR, '3 years', null],
                ['MSc Computer Science', self::MASTER, '2 years', 110000],
                ['MSc Data Science', self::MASTER, '2 years', 110000],
                ['MSc Software Design', self::MASTER, '2 years', 110000],
            ]],
        ],
        'FI' => [
            ['name' => 'University of Helsinki', 'city' => 'Helsinki', 'ranking' => 123, 'website' => 'https://www.helsinki.fi', 'ielts' => ['master' => 6.5], 'courses' => [
                ['BSc Science', self::BACHELOR, '3 years', 13000],
                ['MSc Data Science', self::MASTER, '2 years', null],
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Economics', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Aalto University', 'city' => 'Espoo', 'ranking' => 126, 'website' => 'https://www.aalto.fi', 'ielts' => ['master' => 6.5], 'courses' => [
                ['BSc Data Science', self::BACHELOR, '3 years', 12000],
                ['BSc International Business', self::BACHELOR, '3 years', 12000],
                ['MSc Computer, Communication and Information Sciences', self::MASTER, '2 years', 17000],
                ['MSc Finance', self::MASTER, '2 years', 15000],
                ['MSc Architecture', self::MASTER, '2 years', 20000],
            ]],
            ['name' => 'University of Oulu', 'city' => 'Oulu', 'ranking' => 360, 'website' => 'https://www.oulu.fi', 'courses' => [
                ['MSc Computer Science and Engineering', self::MASTER, '2 years', null],
                ['MSc Wireless Communications Engineering', self::MASTER, '2 years', null],
                ['MSc Economics', self::MASTER, '2 years', null],
            ]],
            ['name' => 'LUT University', 'city' => 'Lappeenranta', 'ranking' => 390, 'website' => 'https://www.lut.fi', 'courses' => [
                ['BSc Software and Systems Engineering', self::BACHELOR, '3 years', null],
                ['BSc Mechanical Engineering', self::BACHELOR, '3 years', null],
                ['MSc Software Engineering', self::MASTER, '2 years', null],
                ['MSc Business Analytics', self::MASTER, '2 years', null],
                ['MSc Supply Management', self::MASTER, '2 years', null],
            ]],
            ['name' => 'University of Turku', 'city' => 'Turku', 'ranking' => 398, 'website' => 'https://www.utu.fi', 'courses' => [
                ['BSc Information and Communication Technology', self::BACHELOR, '3 years', 10000],
                ['MSc Information and Communication Technology', self::MASTER, '2 years', 12000],
                ['MSc Mechanical Engineering', self::MASTER, '2 years', 12000],
                ['MSc Biomedical Imaging', self::MASTER, '2 years', 12000],
                ['MSc Global Innovation Management', self::MASTER, '2 years', 10000],
            ]],
            ['name' => 'Tampere University', 'city' => 'Tampere', 'ranking' => 436, 'website' => 'https://www.tuni.fi', 'courses' => [
                ['BSc Science and Engineering', self::BACHELOR, '3 years', null],
                ['MSc Computing Sciences', self::MASTER, '2 years', null],
            ]],
        ],
        'SE' => [
            ['name' => 'Lund University', 'city' => 'Lund', 'ranking' => 71, 'website' => 'https://www.lunduniversity.lu.se', 'ielts' => ['bachelor' => 6.5, 'master' => 6.5], 'courses' => [
                ['BSc International Business', self::BACHELOR, '3 years', null],
                ['MSc Data Analytics and Business Economics', self::MASTER, '1 year', null],
                ['MSc Finance', self::MASTER, '1 year', null],
                ['MSc International Development and Management', self::MASTER, '2 years', null],
            ]],
            ['name' => 'KTH Royal Institute of Technology', 'city' => 'Stockholm', 'ranking' => 82, 'website' => 'https://www.kth.se', 'ielts' => ['bachelor' => 6.5, 'master' => 6.5], 'courses' => [
                ['BSc Information and Communication Technology', self::BACHELOR, '3 years', null],
                ['MSc Computer Science', self::MASTER, '2 years', 171000],
                ['MSc Machine Learning', self::MASTER, '2 years', null],
                ['MSc Sustainable Energy Engineering', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Uppsala University', 'city' => 'Uppsala', 'ranking' => 87, 'website' => 'https://www.uu.se', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Data Science', self::MASTER, '2 years', null],
                ['MSc Public Health', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Stockholm University', 'city' => 'Stockholm', 'ranking' => 167, 'website' => 'https://www.su.se', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Computer and Systems Sciences', self::MASTER, '2 years', null],
                ['MSc Economics', self::MASTER, '2 years', null],
                ['MSc Banking and Finance', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Chalmers University of Technology', 'city' => 'Gothenburg', 'ranking' => 174, 'website' => 'https://www.chalmers.se', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Computer Science - Algorithms, Languages and Logic', self::MASTER, '2 years', 190000],
                ['MSc Data Science and AI', self::MASTER, '2 years', 190000],
                ['MSc Supply Chain Management', self::MASTER, '2 years', 190000],
            ]],
            ['name' => 'University of Gothenburg', 'city' => 'Gothenburg', 'ranking' => 225, 'website' => 'https://www.gu.se', 'ielts' => ['bachelor' => 6.5, 'master' => 6.5], 'courses' => [
                ['BSc Software Engineering and Management', self::BACHELOR, '3 years', null],
                ['MSc Applied Data Science', self::MASTER, '2 years', null],
                ['MSc Finance', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Linköping University', 'city' => 'Linköping', 'ranking' => 308, 'website' => 'https://liu.se', 'ielts' => ['master' => 6.5], 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Statistics and Machine Learning', self::MASTER, '2 years', null],
                ['MSc Mechanical Engineering', self::MASTER, '2 years', null],
            ]],
        ],
        'DE' => [
            ['name' => 'Technical University of Munich', 'city' => 'Munich', 'ranking' => 25, 'website' => 'https://www.tum.de', 'ielts' => ['master' => 6.5], 'courses' => [
                ['BSc Information Engineering', self::BACHELOR, '3 years', null],
                ['MSc Informatics', self::MASTER, '2 years', null],
                ['MSc Data Engineering and Analytics', self::MASTER, '2 years', null],
                ['MSc Management', self::MASTER, '2 years', null],
            ]],
            ['name' => 'LMU Munich', 'city' => 'Munich', 'ranking' => 61, 'website' => 'https://www.lmu.de', 'courses' => [
                ['MSc Statistics and Data Science', self::MASTER, '2 years', 0],
                ['MSc Economics', self::MASTER, '2 years', 0],
                ['MSc Physics', self::MASTER, '2 years', 0],
            ]],
            ['name' => 'Heidelberg University', 'city' => 'Heidelberg', 'ranking' => 86, 'website' => 'https://www.uni-heidelberg.de', 'courses' => [
                ['MSc Data and Computer Science', self::MASTER, '2 years', 3000],
                ['MSc Molecular Biosciences', self::MASTER, '2 years', 3000],
                ['MSc Physics', self::MASTER, '2 years', 3000],
            ]],
            ['name' => 'RWTH Aachen University', 'city' => 'Aachen', 'ranking' => 104, 'website' => 'https://www.rwth-aachen.de', 'courses' => [
                ['MSc Data Science', self::MASTER, '2 years', 0],
                ['MSc Software Systems Engineering', self::MASTER, '2 years', 0],
            ]],
            ['name' => 'Karlsruhe Institute of Technology', 'city' => 'Karlsruhe', 'ranking' => 110, 'website' => 'https://www.kit.edu', 'courses' => [
                ['BSc Mechanical Engineering (International)', self::BACHELOR, '3 years', null],
                ['MSc Optics and Photonics', self::MASTER, '2 years', 3000],
                ['MSc Water Science and Engineering', self::MASTER, '2 years', 3000],
            ]],
            ['name' => 'Technische Universität Berlin', 'city' => 'Berlin', 'ranking' => 158, 'website' => 'https://www.tu.berlin', 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', 0],
                ['MSc Computer Engineering', self::MASTER, '2 years', 0],
                ['MSc Scientific Computing', self::MASTER, '2 years', 0],
            ]],
            ['name' => 'TU Dresden', 'city' => 'Dresden', 'ranking' => 185, 'website' => 'https://tu-dresden.de', 'courses' => [
                ['MSc Computational Modeling and Simulation', self::MASTER, '2 years', 0],
                ['MSc Nanoelectronic Systems', self::MASTER, '2 years', 0],
                ['MSc Molecular Bioengineering', self::MASTER, '2 years', 0],
            ]],
            ['name' => 'University of Stuttgart', 'city' => 'Stuttgart', 'ranking' => null, 'website' => 'https://www.uni-stuttgart.de', 'courses' => [
                ['MSc Computer Science', self::MASTER, '2 years', 3000],
                ['MSc Information Technology (INFOTECH)', self::MASTER, '2 years', 3000],
                ['MSc Water Resources Engineering and Management', self::MASTER, '2 years', 3000],
            ]],
        ],
        'HU' => [
            ['name' => 'Eötvös Loránd University', 'city' => 'Budapest', 'ranking' => 595, 'website' => 'https://www.elte.hu', 'courses' => [
                ['BSc Computer Science', self::BACHELOR, '3 years', null],
                ['MSc Computer Science', self::MASTER, '2 years', null],
                ['MSc Data Science', self::MASTER, '2 years', null],
            ]],
            ['name' => 'University of Debrecen', 'city' => 'Debrecen', 'ranking' => 600, 'website' => 'https://edu.unideb.hu', 'currency' => 'USD', 'courses' => [
                ['BSc Computer Science Engineering', self::BACHELOR, '3.5 years', 7000],
                ['BSc Business Administration and Management', self::BACHELOR, '3.5 years', 7500],
                ['BSc Civil Engineering', self::BACHELOR, '4 years', 7500],
                ['MSc Computer Science', self::MASTER, '2 years', 7500],
                ['MSc Data Science', self::MASTER, '2 years', 7500],
                ['MSc International Economy and Business', self::MASTER, '2 years', 8000],
            ]],
            ['name' => 'University of Szeged', 'city' => 'Szeged', 'ranking' => 633, 'website' => 'https://u-szeged.hu', 'courses' => [
                ['BSc Computer Science', self::BACHELOR, '3 years', 6400],
                ['MSc Computer Science', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Budapest University of Technology and Economics', 'city' => 'Budapest', 'ranking' => null, 'website' => 'https://www.bme.hu', 'courses' => [
                ['BSc Computer Science Engineering', self::BACHELOR, '3.5 years', 6400],
                ['BSc Electrical Engineering', self::BACHELOR, '3.5 years', 6400],
                ['BSc Civil Engineering', self::BACHELOR, '4 years', 6400],
                ['BSc Mechanical Engineering', self::BACHELOR, '3.5 years', 7000],
                ['MSc Computer Science Engineering', self::MASTER, '2 years', null],
            ]],
            ['name' => 'Corvinus University of Budapest', 'city' => 'Budapest', 'ranking' => null, 'website' => 'https://www.uni-corvinus.hu', 'courses' => [
                ['BSc International Business', self::BACHELOR, '3.5 years', null],
                ['BA International Relations', self::BACHELOR, '3 years', null],
                ['MSc Marketing', self::MASTER, '2 years', null],
            ]],
        ],
        'MT' => [
            ['name' => 'University of Malta', 'city' => 'Msida', 'ranking' => 696, 'website' => 'https://www.um.edu.mt', 'courses' => [
                ['BSc (Hons) Computing Science', self::BACHELOR, '3 years', null],
                ['BSc IT (Hons) Artificial Intelligence', self::BACHELOR, '3 years', null],
                ['BSc (Hons) Computational Statistics and Artificial Intelligence', self::BACHELOR, '3 years', null],
                ['MSc Artificial Intelligence', self::MASTER, '1.5 years', null],
                ['MA International Relations', self::MASTER, null, null],
                ['International MBA', self::MASTER, null, null],
            ]],
            ['name' => 'Malta College of Arts, Science and Technology', 'city' => 'Paola', 'ranking' => null, 'website' => 'https://mcast.edu.mt', 'courses' => [
                ['BSc (Hons) Creative Computing', self::BACHELOR, '3 years', null],
                ['BSc (Hons) Digital Games Development', self::BACHELOR, '3 years', null],
                ['BSc (Hons) Cybersecurity', self::BACHELOR, '3 years', null],
            ]],
        ],
        'LT' => [
            ['name' => 'Vilnius University', 'city' => 'Vilnius', 'ranking' => 465, 'website' => 'https://www.vu.lt', 'courses' => [
                ['BSc Global Marketing', self::BACHELOR, null, null],
                ['BSc International Business', self::BACHELOR, null, null],
                ['Medicine (Integrated)', self::MASTER, '6 years', null],
            ]],
            ['name' => 'Kaunas University of Technology', 'city' => 'Kaunas', 'ranking' => 696, 'website' => 'https://ktu.edu', 'ielts' => ['bachelor' => 5.5, 'master' => 6.0], 'courses' => [
                ['BSc Informatics', self::BACHELOR, null, 4201],
                ['BSc Artificial Intelligence', self::BACHELOR, null, 4201],
                ['BSc Mechanical Engineering', self::BACHELOR, null, 4201],
                ['BSc Economics', self::BACHELOR, null, 3250],
                ['MSc Data Science and Artificial Intelligence', self::MASTER, '2 years', 5641],
                ['MSc International Business', self::MASTER, null, 4690],
            ]],
            ['name' => 'Vilnius Gediminas Technical University', 'city' => 'Vilnius', 'ranking' => null, 'website' => 'https://vilniustech.lt', 'courses' => [
                ['BSc Applied Artificial Intelligence', self::BACHELOR, '4 years', 4950],
                ['BSc Artificial Intelligence Systems', self::BACHELOR, '4 years', 4950],
                ['BA Business Management', self::BACHELOR, null, 3950],
                ['BA Creative Industries', self::BACHELOR, null, 3950],
                ['MSc Artificial Intelligence Systems', self::MASTER, '2 years', 6450],
                ['MSc Aerospace Engineering', self::MASTER, '2 years', 6450],
                ['MSc International Business', self::MASTER, null, 5450],
            ]],
            ['name' => 'Lithuanian University of Health Sciences', 'city' => 'Kaunas', 'ranking' => null, 'website' => 'https://lsmu.lt', 'courses' => [
                ['Medicine (Integrated)', self::MASTER, '6 years', 12800],
                ['Odontology (Integrated)', self::MASTER, '5 years', 13600],
                ['Veterinary Medicine (Integrated)', self::MASTER, null, null],
            ]],
        ],
    ];

    public function run(): void
    {
        DB::transaction(function (): void {
            foreach (self::COUNTRIES as $code => $data) {
                $country = $this->seedCountry($code, $data);

                foreach (self::UNIVERSITIES[$code] as $universityData) {
                    $this->seedUniversity($country, $universityData, $data);
                }
            }
        });
    }

    /**
     * @param  array{name: string, currency: string, intakes: array<int, string>, description: string}  $data
     */
    private function seedCountry(string $code, array $data): Country
    {
        $slug = Str::slug($data['name']);

        $country = Country::where('code', $code)->orWhere('slug', $slug)->first() ?? Country::create([
            'name' => $data['name'],
            'slug' => $slug,
            'code' => $code,
            'description' => $data['description'],
            'is_active' => true,
        ]);

        if (! $country->cover_image && ($cover = $this->storeCover($code))) {
            $country->update(['cover_image' => $cover]);
        }

        return $country;
    }

    /**
     * @param  array{name: string, city: string, ranking: int|null, website: string, currency?: string, ielts?: array<string, float>, courses: array<int, array{0: string, 1: CourseLevel, 2: string|null, 3: int|null}>}  $data
     * @param  array{name: string, currency: string, intakes: array<int, string>, description: string}  $countryData
     */
    private function seedUniversity(Country $country, array $data, array $countryData): void
    {
        $university = University::firstOrCreate(['slug' => Str::slug($data['name'])], [
            'country_id' => $country->id,
            'name' => $data['name'],
            'city' => $data['city'],
            'world_ranking' => $data['ranking'],
            'website' => $data['website'],
            'description' => "{$data['name']} is a university in {$data['city']}, {$countryData['name']}, offering English-taught degrees to international students.",
            'is_active' => true,
        ]);

        foreach ($data['courses'] as [$title, $level, $duration, $tuitionFee]) {
            $ielts = $data['ielts'][$level->value] ?? null;

            Course::firstOrCreate(['slug' => Str::slug("{$title} {$data['name']}")], [
                'university_id' => $university->id,
                'title' => $title,
                'level' => $level,
                'duration' => $duration,
                'tuition_fee' => $tuitionFee,
                'currency' => $data['currency'] ?? $countryData['currency'],
                'intakes' => $countryData['intakes'],
                'language_tests' => $ielts ? [['test' => 'ielts', 'name' => null, 'score' => number_format($ielts, 1)]] : [],
                'description' => "{$title} at {$data['name']}, taught in English in {$data['city']}, {$countryData['name']}. Fees and entry requirements can change every year, so please confirm them with our counsellors before you apply.",
                'is_active' => true,
            ]);
        }
    }

    /**
     * Copy the bundled cover photo (resources/images/countries) into storage.
     */
    private function storeCover(string $code): ?string
    {
        $file = Str::lower($code).'.jpg';
        $source = resource_path("images/countries/{$file}");

        if (! File::exists($source)) {
            return null;
        }

        Storage::disk('public')->put("countries/covers/{$file}", File::get($source));

        return "countries/covers/{$file}";
    }
}
