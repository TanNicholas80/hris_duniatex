<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\EmployeeFamilyMember;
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
use Illuminate\Database\Eloquent\Model;

final class MasterDataRegistry
{
    /**
     * @return array<string, array{
     *     slug: string,
     *     label: string,
     *     table: string,
     *     model: class-string<Model>,
     *     flag_column: ?string,
     *     flag_label: ?string,
     *     references: array<int, array{model: class-string<Model>, column: string}>
     * }>
     */
    public static function all(): array
    {
        return [
            'genders' => [
                'slug' => 'genders',
                'label' => 'Jenis Kelamin',
                'table' => 'master_genders',
                'model' => MasterGender::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'gender_id'],
                    ['model' => EmployeeFamilyMember::class, 'column' => 'gender_id'],
                ],
            ],
            'religions' => [
                'slug' => 'religions',
                'label' => 'Agama',
                'table' => 'master_religions',
                'model' => MasterReligion::class,
                'flag_column' => 'requires_custom_text',
                'flag_label' => 'Tampilkan Input Teks Bebas (mis. Lainnya)',
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'religion_id'],
                ],
            ],
            'nationalities' => [
                'slug' => 'nationalities',
                'label' => 'Kewarganegaraan',
                'table' => 'master_nationalities',
                'model' => MasterNationality::class,
                'flag_column' => 'requires_country',
                'flag_label' => 'Tampilkan Pilihan Negara Asal (mis. WNA)',
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'nationality_id'],
                ],
            ],
            'countries' => [
                'slug' => 'countries',
                'label' => 'Negara (WNA)',
                'table' => 'master_countries',
                'model' => MasterCountry::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'country_id'],
                ],
            ],
            'ethnicities' => [
                'slug' => 'ethnicities',
                'label' => 'Suku Bangsa',
                'table' => 'master_ethnicities',
                'model' => MasterEthnicity::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'ethnicity_id'],
                ],
            ],
            'marital-statuses' => [
                'slug' => 'marital-statuses',
                'label' => 'Status',
                'table' => 'master_marital_statuses',
                'model' => MasterMaritalStatus::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'marital_status_id'],
                ],
            ],
            'education-levels' => [
                'slug' => 'education-levels',
                'label' => 'Pendidikan',
                'table' => 'master_education_levels',
                'model' => MasterEducationLevel::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeFamilyMember::class, 'column' => 'education_level_id'],
                ],
            ],
            'occupations' => [
                'slug' => 'occupations',
                'label' => 'Pekerjaan',
                'table' => 'master_occupations',
                'model' => MasterOccupation::class,
                'flag_column' => 'requires_custom_text',
                'flag_label' => 'Tampilkan Input Teks Bebas (mis. Lainnya)',
                'references' => [
                    ['model' => EmployeeFamilyMember::class, 'column' => 'occupation_id'],
                ],
            ],
            'mpps' => [
                'slug' => 'mpps',
                'label' => 'MPP',
                'table' => 'master_mpps',
                'model' => MasterMpp::class,
                'flag_column' => 'requires_custom_text',
                'flag_label' => 'Tampilkan Input Teks Bebas (mis. Lain-Lain)',
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'mpp_id'],
                ],
            ],
            'job-titles' => [
                'slug' => 'job-titles',
                'label' => 'Jabatan',
                'table' => 'master_job_titles',
                'model' => MasterJobTitle::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'job_title_id'],
                ],
            ],
            'plants' => [
                'slug' => 'plants',
                'label' => 'Plant',
                'table' => 'master_plants',
                'model' => MasterPlant::class,
                'flag_column' => null,
                'flag_label' => null,
                'references' => [
                    ['model' => EmployeeProfile::class, 'column' => 'payroll_plant_id'],
                    ['model' => EmployeeProfile::class, 'column' => 'work_plant_id'],
                    ['model' => EmployeeProfile::class, 'column' => 'unit_plant_id'],
                ],
            ],
        ];
    }

    /**
     * @return array{
     *     slug: string,
     *     label: string,
     *     table: string,
     *     model: class-string<Model>,
     *     flag_column: ?string,
     *     flag_label: ?string,
     *     references: array<int, array{model: class-string<Model>, column: string}>
     * }
     */
    public static function resolve(string $type): array
    {
        $items = self::all();

        if (! isset($items[$type])) {
            abort(404, 'Tipe master data tidak ditemukan.');
        }

        return $items[$type];
    }
}
