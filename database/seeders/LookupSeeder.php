<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Lga;
use App\Models\State;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $nigeria = Country::firstOrCreate(['name' => 'Nigeria'], ['code' => 'NG', 'is_active' => true]);
        foreach ([
                     ['name' => 'Ghana', 'code' => 'GH'],
                     ['name' => 'Cameroon', 'code' => 'CM'],
                     ['name' => 'Benin Republic', 'code' => 'BJ'],
                     ['name' => 'South Africa', 'code' => 'ZA'],
                     ['name' => 'United Kingdom', 'code' => 'GB'],
                     ['name' => 'United States', 'code' => 'US'],
                 ] as $c) {
            Country::firstOrCreate(['name' => $c['name']], ['code' => $c['code'], 'is_active' => true]);
        }

      $statesAndLgas = [
            'Abia' => ['Aba North', 'Aba South', 'Umuahia North', 'Umuahia South', 'Ohafia'],
            'Adamawa' => ['Yola North', 'Yola South', 'Mubi North', 'Mubi South', 'Numan'],
            'Akwa Ibom' => ['Uyo', 'Eket', 'Ikot Ekpene', 'Oron', 'Etinan', 'Ibesikpo Asutan'],
            'Anambra' => ['Awka South', 'Awka North', 'Onitsha North', 'Onitsha South', 'Nnewi North'],
            'Bauchi' => ['Bauchi', 'Azare', 'Misau', 'Katagum', 'Tafawa Balewa'],
            'Bayelsa' => ['Yenagoa', 'Ogbia', 'Sagbama', 'Brass', 'Southern Ijaw'],
            'Benue' => ['Makurdi', 'Gboko', 'Otukpo', 'Katsina-Ala', 'Vandeikya'],
            'Borno' => ['Maiduguri', 'Jere', 'Biu', 'Bama', 'Konduga'],
            'Cross River' => ['Calabar Municipal', 'Calabar South', 'Ogoja', 'Ikom', 'Obudu'],
            'Delta' => ['Oshimili South', 'Warri South', 'Ughelli North', 'Sapele', 'Ethiope East'],
            'Ebonyi' => ['Abakaliki', 'Afikpo North', 'Ikwo', 'Ezza North', 'Onicha'],
            'Edo' => ['Oredo', 'Egor', 'Ikpoba-Okha', 'Esan West', 'Etsako West'],
            'Ekiti' => ['Ado-Ekiti', 'Ikere', 'Oye', 'Ijero', 'Ikole'],
            'Enugu' => ['Enugu North', 'Enugu South', 'Enugu East', 'Nsukka', 'Udi'],
            'FCT - Abuja' => ['Abuja Municipal (AMAC)', 'Bwari', 'Gwagwalada', 'Kuje', 'Kwali', 'Abaji'],
            'Gombe' => ['Gombe', 'Akko', 'Billiri', 'Kaltungo', 'Dukku'],
            'Imo' => ['Owerri Municipal', 'Owerri North', 'Owerri West', 'Orlu', 'Okigwe'],
            'Jigawa' => ['Dutse', 'Hadejia', 'Gumel', 'Kazaure', 'Ringim'],
            'Kaduna' => ['Kaduna North', 'Kaduna South', 'Zaria', 'Chikun', 'Kafanchan'],
            'Kano' => ['Kano Municipal', 'Nassarawa', 'Fagge', 'Tarauni', 'Dala', 'Gwale'],
            'Katsina' => ['Katsina', 'Daura', 'Funtua', 'Malumfashi', 'Kankia'],
            'Kebbi' => ['Birnin Kebbi', 'Argungu', 'Yauri', 'Zuru', 'Bagudo'],
            'Kogi' => ['Lokoja', 'Okene', 'Idah', 'Kabba/Bunu', 'Ankpa'],
            'Kwara' => ['Ilorin West', 'Ilorin South', 'Ilorin East', 'Offa', 'Omu-Aran'],
            'Lagos' => ['Ikeja', 'Eti-Osa', 'Surulere', 'Alimosho', 'Ikorodu', 'Lekki', 'Lagos Mainland', 'Badagry'],
            'Nasarawa' => ['Lafia', 'Keffi', 'Akwanga', 'Karu', 'Nasarawa'],
            'Niger' => ['Chanchaga', 'Bosso', 'Suleja', 'Bida', 'Kontagora'],
            'Ogun' => ['Abeokuta South', 'Abeokuta North', 'Ado-Odo/Ota', 'Sagamu', 'Ijebu Ode'],
            'Ondo' => ['Akure South', 'Akure North', 'Ondo West', 'Owo', 'Okitipupa'],
            'Osun' => ['Osogbo', 'Olorunda', 'Ife Central', 'Ilesa West', 'Ede North'],
            'Oyo' => ['Ibadan North', 'Ibadan South-West', 'Ogbomosho North', 'Oyo East', 'Akinyele'],
            'Plateau' => ['Jos North', 'Jos South', 'Pankshin', 'Shendam', 'Barkin Ladi'],
            'Rivers' => ['Port Harcourt', 'Obio/Akpor', 'Eleme', 'Ikwerre', 'Bonny'],
            'Sokoto' => ['Sokoto North', 'Sokoto South', 'Wamakko', 'Tambuwal', 'Bodinga'],
            'Taraba' => ['Jalingo', 'Wukari', 'Takum', 'Bali', 'Sardauna'],
            'Yobe' => ['Damaturu', 'Potiskum', 'Nguru', 'Gashua', 'Geidam'],
            'Zamfara' => ['Gusau', 'Kaura Namoda', 'Talata Mafara', 'Anka', 'Maru'],
        ];

        foreach ($statesAndLgas as $stateName => $lgas) {
            $state = State::firstOrCreate(
                ['country_id' => $nigeria->id, 'name' => $stateName],
                ['is_active' => true]
            );

            foreach ($lgas as $lgaName) {
                Lga::firstOrCreate(
                    ['state_id' => $state->id, 'name' => $lgaName],
                    ['is_active' => true]
                );
            }
        }

        $subjects = [
            'English Language',
            'Mathematics',
            'Biology',
            'Chemistry',
            'Physics',
            'Economics',
            'Government',
            'Literature in English',
            'Civic Education',
            'Christian Religious Studies (CRS)',
            'Islamic Religious Studies (IRS)',
            'Geography',
            'Agricultural Science',
            'Commerce',
            'Financial Accounting',
            'Further Mathematics',
            'Computer Studies / ICT',
            'Data Processing',
            'Marketing',
            'History',
            'French',
            'Yoruba',
            'Igbo',
            'Hausa',
            'Technical Drawing',
        ];

        foreach ($subjects as $subjectName) {
            Subject::firstOrCreate(['name' => $subjectName], ['is_active' => true]);
        }
    }
}
