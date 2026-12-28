<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\MasterCountry;
use App\Models\MasterEducationLevel;
use App\Models\MasterEthnicity;
use App\Models\MasterGender;
use App\Models\MasterMaritalStatus;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use Illuminate\Database\Seeder;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $genders = ['Laki-Laki', 'Perempuan'];
        foreach ($genders as $index => $name) {
            MasterGender::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        $religions = [
            ['name' => 'Islam', 'requires_custom_text' => false],
            ['name' => 'Kristen', 'requires_custom_text' => false],
            ['name' => 'Katholik', 'requires_custom_text' => false],
            ['name' => 'Hindu', 'requires_custom_text' => false],
            ['name' => 'Buddha', 'requires_custom_text' => false],
            ['name' => 'Konghucu', 'requires_custom_text' => false],
            ['name' => 'Lainnya', 'requires_custom_text' => true],
        ];
        foreach ($religions as $index => $item) {
            MasterReligion::updateOrCreate(
                ['name' => $item['name']],
                [
                    'requires_custom_text' => $item['requires_custom_text'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }

        $nationalities = [
            ['name' => 'WNI', 'requires_country' => false],
            ['name' => 'WNA', 'requires_country' => true],
        ];
        foreach ($nationalities as $index => $item) {
            MasterNationality::updateOrCreate(
                ['name' => $item['name']],
                [
                    'requires_country' => $item['requires_country'],
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ]
            );
        }

        $maritalStatuses = ['Belum Menikah', 'Menikah', 'Cerai Hidup', 'Cerai Mati'];
        foreach ($maritalStatuses as $index => $name) {
            MasterMaritalStatus::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        $educationLevels = [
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
        ];
        foreach ($educationLevels as $index => $name) {
            MasterEducationLevel::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        $ethnicities = [
            'Jawa', 'Sunda', 'Batak', 'Betawi', 'Dayak', 'Asmat', 'Bugis', 'Madura', 'Minang', 'Baduy',
            'Bali', 'Ambon', 'Gayo', 'Tengger', 'Sasak', 'Sumbawa', 'Flores', 'Toraja', 'Osing', 'Mandar',
            'Kubu', 'Sakai', 'Alas', 'Devayan', 'Haloban', 'Kluet', 'Lekon', 'Pakpak', 'Sigulai', 'Singkil',
            'Tamiang', 'Aneuk Jamee', 'Nias', 'Mentawai', 'Laut', 'Belitung', 'Bangka', 'Anak Dalam', 'Kayu Agung', 'Palembang',
            'Banjar', 'Kutai', 'Berau', 'Paser', 'Loloan', 'Bima', 'Boti', 'Bunak', 'Manggarai', 'Sika',
            'Sumba', 'Rote', 'Ngada', 'Ende', 'Gorontalo', 'Kaidipang', 'Minahasa', 'Mongondow', 'Sangir', 'Bungku',
            'Balesang', 'Balantak', 'Wakatobi', 'Fordata', 'Mamale', 'Nuaulu', 'Morotai', 'Halmahera', 'Wemale', 'Wai Apu',
            'Ternate', 'Tidore', 'Seram', 'Sawai', 'Aero',
        ];
        foreach ($ethnicities as $index => $name) {
            MasterEthnicity::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }

        $countries = [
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
        ];
        foreach ($countries as $index => $name) {
            MasterCountry::updateOrCreate(
                ['name' => $name],
                ['is_active' => true, 'sort_order' => $index + 1]
            );
        }
    }
}
