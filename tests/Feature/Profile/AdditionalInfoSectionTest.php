<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\EmployeeProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdditionalInfoSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_additional_info_validates_all_conditional_fields_and_work_principles_order(): void
    {
        $user = User::factory()->karyawan()->create();

        // When "Pernah" / "Iya" selected without details, validation must fail
        $this->actingAs($user)
            ->put(route('profile.additional.update'), [
                'weight_kg' => 70,
                'is_smoker' => false,
                'has_vision_impairment' => true,
                'has_severe_illness' => true,
                'has_traffic_accident' => true,
                'has_psychotest' => true,
                'has_psychological_treatment' => false,
                'has_military_training' => false,
                'has_manipulated_data' => false,
                'has_misused_funds' => false,
                'has_police_record' => true,
                'has_drug_involvement' => true,
                'likes_reading' => true,
                'work_principles_order' => ['Keahlian'], // incomplete list
            ])
            ->assertSessionHasErrors([
                'vision_impairment_detail',
                'severe_illness_year',
                'severe_illness_duration',
                'severe_illness_type',
                'traffic_accident_year',
                'traffic_accident_type',
                'traffic_accident_impact',
                'psychotest_year',
                'psychotest_location',
                'psychotest_purpose',
                'police_record_detail',
                'drug_involvement_detail',
                'favorite_reading',
                'work_principles_order',
            ]);
    }

    public function test_additional_info_saves_all_fields_and_clears_conditional_fields_when_switched_to_tidak(): void
    {
        $user = User::factory()->karyawan()->create();
        $orderedPrinciples = [
            'Kejujuran',
            'Tanggung Jawab',
            'Kedisiplinan',
            'Kerja Sama',
            'Keahlian',
            'Komunikasi',
            'Sopan Santun',
            'Religiusitas',
        ];

        $this->actingAs($user)
            ->put(route('profile.additional.update'), [
                'weight_kg' => 72.5,
                'is_smoker' => true,
                'has_vision_impairment' => true,
                'vision_impairment_detail' => 'Minus 1.0',
                'has_severe_illness' => true,
                'severe_illness_year' => 2018,
                'severe_illness_duration' => '2 Minggu',
                'severe_illness_type' => 'Tifus',
                'has_traffic_accident' => true,
                'traffic_accident_year' => 2020,
                'traffic_accident_type' => 'Jatuh dari motor',
                'traffic_accident_impact' => 'Luka ringan',
                'has_psychotest' => true,
                'psychotest_year' => 2023,
                'psychotest_location' => 'Jakarta',
                'psychotest_purpose' => 'Rekrutmen Kerja',
                'has_psychological_treatment' => false,
                'has_military_training' => true,
                'has_manipulated_data' => false,
                'has_misused_funds' => false,
                'has_police_record' => true,
                'police_record_detail' => 'Tilang lalu lintas',
                'has_drug_involvement' => true,
                'drug_involvement_detail' => 'Tidak pernah, contoh uji',
                'likes_reading' => true,
                'favorite_reading' => 'Buku teknologi dan biografi',
                'work_principles_order' => $orderedPrinciples,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        /** @var EmployeeProfile $profile */
        $profile = $user->profile()->firstOrFail();
        $this->assertTrue($profile->is_smoker);
        $this->assertSame(2018, $profile->severe_illness_year);
        $this->assertSame('2 Minggu', $profile->severe_illness_duration);
        $this->assertSame('Tifus', $profile->severe_illness_type);
        $this->assertSame(2020, $profile->traffic_accident_year);
        $this->assertSame('Jatuh dari motor', $profile->traffic_accident_type);
        $this->assertSame('Luka ringan', $profile->traffic_accident_impact);
        $this->assertSame(2023, $profile->psychotest_year);
        $this->assertSame('Jakarta', $profile->psychotest_location);
        $this->assertSame('Rekrutmen Kerja', $profile->psychotest_purpose);
        $this->assertTrue($profile->has_military_training);
        $this->assertSame('Tilang lalu lintas', $profile->police_record_detail);
        $this->assertSame('Tidak pernah, contoh uji', $profile->drug_involvement_detail);
        $this->assertSame('Buku teknologi dan biografi', $profile->favorite_reading);
        $this->assertSame($orderedPrinciples, $profile->work_principles_order);

        // Switching flags to false/Tidak clears all conditional details
        $this->actingAs($user)
            ->put(route('profile.additional.update'), [
                'weight_kg' => 72.5,
                'is_smoker' => false,
                'has_vision_impairment' => false,
                'vision_impairment_detail' => 'Should clear',
                'has_severe_illness' => false,
                'severe_illness_year' => 2018,
                'severe_illness_duration' => 'Should clear',
                'severe_illness_type' => 'Should clear',
                'has_traffic_accident' => false,
                'traffic_accident_year' => 2020,
                'traffic_accident_type' => 'Should clear',
                'traffic_accident_impact' => 'Should clear',
                'has_psychotest' => false,
                'psychotest_year' => 2023,
                'psychotest_location' => 'Should clear',
                'psychotest_purpose' => 'Should clear',
                'has_psychological_treatment' => false,
                'has_military_training' => false,
                'has_manipulated_data' => false,
                'has_misused_funds' => false,
                'has_police_record' => false,
                'police_record_detail' => 'Should clear',
                'has_drug_involvement' => false,
                'drug_involvement_detail' => 'Should clear',
                'likes_reading' => false,
                'favorite_reading' => 'Should clear',
                'work_principles_order' => $orderedPrinciples,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertNull($profile->vision_impairment_detail);
        $this->assertNull($profile->severe_illness_year);
        $this->assertNull($profile->severe_illness_duration);
        $this->assertNull($profile->severe_illness_type);
        $this->assertNull($profile->severe_illness_detail);
        $this->assertNull($profile->traffic_accident_year);
        $this->assertNull($profile->traffic_accident_type);
        $this->assertNull($profile->traffic_accident_impact);
        $this->assertNull($profile->psychotest_year);
        $this->assertNull($profile->psychotest_location);
        $this->assertNull($profile->psychotest_purpose);
        $this->assertNull($profile->police_record_detail);
        $this->assertNull($profile->drug_involvement_detail);
        $this->assertNull($profile->favorite_reading);
    }
}
