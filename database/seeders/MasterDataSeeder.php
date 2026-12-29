<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\EmployeeProfile;
use App\Models\MasterCountry;
use App\Models\MasterEducationLevel;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterJobTitle;
use App\Models\MasterMaritalStatus;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterOccupation;
use App\Models\MasterPlant;
use App\Models\MasterReligion;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $buildSimpleRows = static fn (array $names): array => array_map(
            static fn (string $name, int $index): array => [
                'name' => $name,
                'is_active' => true,
                'sort_order' => $index + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            $names,
            array_keys($names)
        );

        MasterGender::upsert(
            $buildSimpleRows(['Laki-Laki', 'Perempuan']),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );

        MasterReligion::upsert(
            array_map(
                static fn (array $item, int $index): array => [
                    'name' => $item['name'],
                    'requires_custom_text' => $item['requires_custom_text'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                [
                    ['name' => 'Islam', 'requires_custom_text' => false],
                    ['name' => 'Kristen', 'requires_custom_text' => false],
                    ['name' => 'Katholik', 'requires_custom_text' => false],
                    ['name' => 'Hindu', 'requires_custom_text' => false],
                    ['name' => 'Buddha', 'requires_custom_text' => false],
                    ['name' => 'Konghucu', 'requires_custom_text' => false],
                    ['name' => 'Lainnya', 'requires_custom_text' => true],
                ],
                range(0, 6)
            ),
            ['name'],
            ['requires_custom_text', 'is_active', 'sort_order', 'updated_at']
        );

        MasterNationality::upsert(
            [
                ['name' => 'WNI', 'requires_country' => false, 'is_active' => true, 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'WNA', 'requires_country' => true, 'is_active' => true, 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ],
            ['name'],
            ['requires_country', 'is_active', 'sort_order', 'updated_at']
        );

        MasterMaritalStatus::upsert(
            $buildSimpleRows(['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati']),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );

        MasterEducationLevel::upsert(
            $buildSimpleRows([
                'Tidak / belum sekolah',
                'Belum tamat SD / sederajat',
                'Tamat SD / sederajat',
                'SLTP / sederajat (SMP)',
                'SLTA / sederajat (SMA/SMK)',
                'Diploma I / II',
                'Akademi / Diploma III / S. Muda',
                'Diploma IV / Strata I',
                'Strata II',
                'Strata III',
            ]),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );

        MasterEthnicity::upsert(
            $buildSimpleRows([
                'Jawa', 'Sunda', 'Batak', 'Betawi', 'Dayak', 'Asmat', 'Bugis', 'Madura', 'Minang', 'Baduy',
                'Bali', 'Ambon', 'Gayo', 'Tengger', 'Sasak', 'Sumbawa', 'Flores', 'Toraja', 'Osing', 'Mandar',
                'Kubu', 'Sakai', 'Alas', 'Devayan', 'Haloban', 'Kluet', 'Lekon', 'Pakpak', 'Sigulai', 'Singkil',
                'Tamiang', 'Aneuk Jamee', 'Nias', 'Mentawai', 'Laut', 'Belitung', 'Bangka', 'Anak Dalam', 'Kayu Agung', 'Palembang',
                'Banjar', 'Kutai', 'Berau', 'Paser', 'Loloan', 'Bima', 'Boti', 'Bunak', 'Manggarai', 'Sika',
                'Sumba', 'Rote', 'Ngada', 'Ende', 'Gorontalo', 'Kaidipang', 'Minahasa', 'Mongondow', 'Sangir', 'Bungku',
                'Balesang', 'Balantak', 'Wakatobi', 'Fordata', 'Mamale', 'Nuaulu', 'Morotai', 'Halmahera', 'Wemale', 'Wai Apu',
                'Ternate', 'Tidore', 'Seram', 'Sawai', 'Aero',
            ]),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );

        MasterCountry::upsert(
            $buildSimpleRows([
                'Afghanistan', 'Albania', 'Algeria', 'American Samoa', 'Andorra', 'Angola', 'Anguilla', 'Antarctica',
                'Antigua and Barbuda', 'Argentina', 'Armenia', 'Aruba', 'Australia', 'Austria', 'Azerbaijan', 'Bahamas',
                'Bahrain', 'Bangladesh', 'Barbados', 'Belarus', 'Belgium', 'Belize', 'Benin', 'Bermuda',
                'Bhutan', 'Bolivia', 'Bosnia and Herzegovina', 'Botswana', 'Brazil', 'British Indian Ocean Territory', 'British Virgin Islands', 'Brunei',
                'Bulgaria', 'Burkina Faso', 'Burundi', 'Cambodia', 'Cameroon', 'Canada', 'Cape Verde', 'Cayman Islands',
                'Central African Republic', 'Chad', 'Chile', 'China', 'Christmas Island', 'Cocos Islands', 'Colombia', 'Comoros',
                'Cook Islands', 'Costa Rica', 'Croatia', 'Cuba', 'Curacao', 'Cyprus', 'Czech Republic', 'Democratic Republic of the Congo',
                'Denmark', 'Djibouti', 'Dominica', 'Dominican Republic', 'East Timor', 'Ecuador', 'Egypt', 'El Salvador',
                'Equatorial Guinea', 'Eritrea', 'Estonia', 'Ethiopia', 'Falkland Islands', 'Faroe Islands', 'Fiji', 'Finland',
                'France', 'French Polynesia', 'Gabon', 'Gambia', 'Georgia', 'Germany', 'Ghana', 'Gibraltar',
                'Greece', 'Greenland', 'Grenada', 'Guam', 'Guatemala', 'Guernsey', 'Guinea', 'Guinea-Bissau',
                'Guyana', 'Haiti', 'Honduras', 'Hong Kong', 'Hungary', 'Iceland', 'India', 'Indonesia',
                'Iran', 'Iraq', 'Ireland', 'Isle of Man', 'Israel', 'Italy', 'Ivory Coast', 'Jamaica',
                'Japan', 'Jersey', 'Jordan', 'Kazakhstan', 'Kenya', 'Kiribati', 'Kosovo', 'Kuwait',
                'Kyrgyzstan', 'Laos', 'Latvia', 'Lebanon', 'Lesotho', 'Liberia', 'Libya', 'Liechtenstein',
                'Lithuania', 'Luxembourg', 'Macau', 'Macedonia', 'Madagascar', 'Malawi', 'Malaysia', 'Maldives',
                'Mali', 'Malta', 'Marshall Islands', 'Mauritania', 'Mauritius', 'Mayotte', 'Mexico', 'Micronesia',
                'Moldova', 'Monaco', 'Mongolia', 'Montenegro', 'Montserrat', 'Morocco', 'Mozambique', 'Myanmar',
                'Namibia', 'Nauru', 'Nepal', 'Netherlands', 'Netherlands Antilles', 'New Caledonia', 'New Zealand', 'Nicaragua',
                'Niger', 'Nigeria', 'Niue', 'North Korea', 'Northern Mariana Islands', 'Norway', 'Oman', 'Pakistan',
                'Palau', 'Palestine', 'Panama', 'Papua New Guinea', 'Paraguay', 'Peru', 'Philippines', 'Pitcairn',
                'Poland', 'Portugal', 'Puerto Rico', 'Qatar', 'Republic of the Congo', 'Reunion', 'Romania', 'Russia',
                'Rwanda', 'Saint Barthelemy', 'Saint Helena', 'Saint Kitts and Nevis', 'Saint Lucia', 'Saint Martin', 'Saint Pierre and Miquelon', 'Saint Vincent and the Grenadines',
                'Samoa', 'San Marino', 'Sao Tome and Principe', 'Saudi Arabia', 'Senegal', 'Serbia', 'Seychelles', 'Sierra Leone',
                'Singapore', 'Sint Maarten', 'Slovakia', 'Slovenia', 'Solomon Islands', 'Somalia', 'South Africa', 'South Korea',
                'South Sudan', 'Spain', 'Sri Lanka', 'Sudan', 'Suriname', 'Svalbard and Jan Mayen', 'Swaziland', 'Sweden',
                'Switzerland', 'Syria', 'Taiwan', 'Tajikistan', 'Tanzania', 'Thailand', 'Togo', 'Tokelau',
                'Tonga', 'Trinidad and Tobago', 'Tunisia', 'Turkey', 'Turkmenistan', 'Turks and Caicos Islands', 'Tuvalu', 'U.S. Virgin Islands',
                'Uganda', 'Ukraine', 'United Arab Emirates', 'United Kingdom', 'United States', 'Uruguay', 'Uzbekistan', 'Vanuatu',
                'Vatican', 'Venezuela', 'Vietnam', 'Wallis and Futuna', 'Western Sahara', 'Yemen', 'Zambia', 'Zimbabwe',
            ]),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );

        $occupationNames = [
            'Belum/Tidak Bekerja',
            'Mengurus Rumah Tangga',
            'Pelajar/Mahasiswa',
            'Pensiunan',
            'Aparatur Sipil Negara (ASN)',
            'Tentara Nasional Indonesia (TNI)',
            'Kepolisian RI (POLRI)',
            'Perdagangan',
            'Petani/Pekebun',
            'Peternak',
            'Nelayan/Perikanan',
            'Industri',
            'Konstruksi',
            'Transportasi',
            'Karyawan Swasta',
            'Karyawan BUMN',
            'Karyawan BUMD',
            'Karyawan Honorer',
            'Buruh Harian Lepas',
            'Buruh Tani/Perkebunan',
            'Buruh Nelayan/ Perikanan',
            'Buruh Peternakan',
            'Pembantu Rumah Tangga',
            'Tukang Cukur',
            'Tukang Listrik',
            'Tukang Batu',
            'Tukang Kayu',
            'Tukang Sol Sepatu',
            'Tukang Las/Pandai Besi',
            'Tukang Jahit',
            'Tukang Gigi',
            'Penata Rias',
            'Penata Busana',
            'Penata Rambut',
            'Mekanik',
            'Seniman',
            'Tabib',
            'Paraji',
            'Perancang Busana',
            'Penerjemah',
            'Imam Masjid',
            'Pendeta',
            'Pastor',
            'Wartawan',
            'Ustadz/Mubaligh',
            'Juru Masak',
            'Promotor Acara',
            'Anggota DPR-RI',
            'Anggota DPD',
            'Anggota BPK',
            'Presiden',
            'Wakil Presiden',
            'Anggota Mahkamah Konstitusi',
            'Anggota Kabinet/Kementerian',
            'Duta Besar/Kepala Perwakilan',
            'Gubernur',
            'Wakil Gubernur',
            'Bupati',
            'Wakil Bupati',
            'Walikota',
            'Wakil Walikota',
            'Anggota DPRD Provinsi',
            'Anggota DPRD Kab/Kota',
            'Dosen',
            'Guru',
            'Pilot',
            'Pengacara',
            'Notaris',
            'Arsitek',
            'Akuntan',
            'Konsultan',
            'Dokter',
            'Bidan',
            'Perawat',
            'Apoteker',
            'Psikiater/Psikolog',
            'Penyiar Televisi',
            'Penyiar Radio',
            'Pelaut',
            'Peneliti',
            'Sopir',
            'Pialang',
            'Paranormal',
            'Pedagang',
            'Perangkat Desa',
            'Kepala Desa',
            'Biarawati',
            'Wiraswasta',
            'Anggota Lembaga Tinggi Lainnya',
            'Artis',
            'Atlet',
            'Chef',
            'Manajer',
            'Tenaga Tata Usaha',
            'Operator',
            'Pekerja Pengolahan, Kerajinan',
            'Teknisi',
            'Asisten Ahli',
            'Gembala',
            'Uskup',
            'Biarawan',
            'Pandita',
            'Pinandita',
            'Bhikkhu',
            'Xueshi',
            'Wenshi',
            'Jiaosheng',
            'Lainnya',
        ];

        MasterOccupation::upsert(
            array_map(
                static fn (string $name, int $index): array => [
                    'name' => $name,
                    'requires_custom_text' => $name === 'Lainnya',
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $occupationNames,
                array_keys($occupationNames)
            ),
            ['name'],
            ['requires_custom_text', 'is_active', 'sort_order', 'updated_at']
        );

        $mppNames = ['Produksi', 'Engineering', 'Inspector QC', 'Lain-Lain'];
        MasterMpp::whereNotIn('name', $mppNames)->delete();
        MasterMpp::upsert(
            array_map(
                static fn (string $name, int $index): array => [
                    'name' => $name,
                    'requires_custom_text' => $name === 'Lain-Lain',
                    'is_active' => true,
                    'sort_order' => $index + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
                $mppNames,
                array_keys($mppNames)
            ),
            ['name'],
            ['requires_custom_text', 'is_active', 'sort_order', 'updated_at']
        );

        $jobTitles = [
            'Operator',
            'Supervisor',
            'Ka Shift/Ka Sie',
            'Manager Produksi',
            'Manager Operasional',
            'Teknisi',
            'Manager Engineering',
            'Inspector',
            'Manager QC',
            'Magang',
            'Training',
            'Penerjemah',
            'Dokter',
            'Ekspedisi',
            'Sopir',
            'Petugas Muat',
            'Admin',
        ];
        MasterJobTitle::whereNotIn('name', $jobTitles)->delete();
        MasterJobTitle::upsert(
            $buildSimpleRows($jobTitles),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );

        $plants = ['DMST 1', 'DMST 2', 'DMST 3'];
        $usedPlantIds = EmployeeProfile::query()
            ->select(['payroll_plant_id', 'work_plant_id', 'unit_plant_id'])
            ->get()
            ->flatMap(static fn (EmployeeProfile $p): array => [
                $p->payroll_plant_id,
                $p->work_plant_id,
                $p->unit_plant_id,
            ])
            ->filter()
            ->unique()
            ->all();

        MasterPlant::whereNotIn('name', $plants)
            ->when($usedPlantIds !== [], fn ($q) => $q->whereNotIn('id', $usedPlantIds))
            ->delete();
        MasterPlant::upsert(
            $buildSimpleRows($plants),
            ['name'],
            ['is_active', 'sort_order', 'updated_at']
        );
    }
}
