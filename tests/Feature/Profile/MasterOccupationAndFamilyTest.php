<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\EmployeeFamilyMember;
use App\Models\MasterEducationLevel;
use App\Models\MasterGender;
use App\Models\MasterOccupation;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterOccupationAndFamilyTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_populates_all_108_occupations_with_lainnya_flag(): void
    {
        $this->seed(MasterDataSeeder::class);
        $this->seed(MasterDataSeeder::class);

        $this->assertSame(108, MasterOccupation::count());

        $lainnya = MasterOccupation::where('name', 'Lainnya')->first();
        $this->assertNotNull($lainnya);
        $this->assertTrue($lainnya->requires_custom_text);

        $swasta = MasterOccupation::where('name', 'Karyawan Swasta')->first();
        $this->assertNotNull($swasta);
        $this->assertFalse($swasta->requires_custom_text);
    }

    public function test_admin_can_manage_occupations_and_cannot_delete_in_use_occupation(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->karyawan()->create();
        $swasta = MasterOccupation::where('name', 'Karyawan Swasta')->firstOrFail();

        $this->actingAs($admin)
            ->get('/master-data/occupations?q=Karyawan+Swasta')
            ->assertOk()
            ->assertSee('Karyawan Swasta');

        EmployeeFamilyMember::create([
            'user_id' => $employee->id,
            'family_group' => 'asal',
            'relation' => 'ayah',
            'sequence' => 1,
            'name' => 'BUDI',
            'occupation_id' => $swasta->id,
        ]);

        $this->actingAs($admin)
            ->delete("/master-data/occupations/{$swasta->id}")
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('master_occupations', ['id' => $swasta->id]);
    }

    public function test_family_member_occupation_lainnya_requires_free_text_and_clears_when_changed(): void
    {
        $this->seed(MasterDataSeeder::class);

        $user = User::factory()->karyawan()->create();
        $gender = MasterGender::firstOrFail();
        $edu = MasterEducationLevel::firstOrFail();
        $lainnya = MasterOccupation::where('name', 'Lainnya')->firstOrFail();
        $swasta = MasterOccupation::where('name', 'Karyawan Swasta')->firstOrFail();

        // Missing occupation_other when Lainnya selected must fail validation
        $this->actingAs($user)
            ->put(route('profile.family.update'), [
                'members' => [
                    [
                        'family_group' => 'asal',
                        'relation' => 'ayah',
                        'name' => 'slamet',
                        'gender_id' => $gender->id,
                        'age' => 58,
                        'education_level_id' => $edu->id,
                        'occupation_id' => $lainnya->id,
                        'occupation_other' => '',
                        'marital_status' => 'M',
                    ],
                ],
            ])
            ->assertSessionHasErrors('members.0.occupation_other');

        // Valid Lainnya + free text persists properly
        $this->actingAs($user)
            ->put(route('profile.family.update'), [
                'members' => [
                    [
                        'family_group' => 'asal',
                        'relation' => 'ayah',
                        'name' => 'slamet',
                        'gender_id' => $gender->id,
                        'age' => 58,
                        'education_level_id' => $edu->id,
                        'occupation_id' => $lainnya->id,
                        'occupation_other' => 'Konten Kreator Digital',
                        'marital_status' => 'M',
                    ],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $member = $user->familyMembers()->with('occupationMaster')->firstOrFail();
        $this->assertSame($lainnya->id, $member->occupation_id);
        $this->assertSame('Konten Kreator Digital', $member->occupation_other);
        $this->assertSame('Lainnya (Konten Kreator Digital)', $member->occupationDisplay());

        // Switching to Karyawan Swasta clears occupation_other
        $this->actingAs($user)
            ->put(route('profile.family.update'), [
                'members' => [
                    [
                        'family_group' => 'asal',
                        'relation' => 'ayah',
                        'name' => 'slamet',
                        'gender_id' => $gender->id,
                        'age' => 58,
                        'education_level_id' => $edu->id,
                        'occupation_id' => $swasta->id,
                        'occupation_other' => 'Should be cleared',
                        'marital_status' => 'M',
                    ],
                ],
            ])
            ->assertRedirect();

        $member = $user->familyMembers()->with('occupationMaster')->firstOrFail();
        $this->assertSame($swasta->id, $member->occupation_id);
        $this->assertNull($member->occupation_other);
        $this->assertSame('Karyawan Swasta', $member->occupationDisplay());
    }
}
