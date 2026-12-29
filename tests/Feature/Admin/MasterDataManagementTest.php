<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\EmployeeFamilyMember;
use App\Models\EmployeeProfile;
use App\Models\MasterEducationLevel;
use App\Models\MasterGender;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterReligion;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MasterDataManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_karyawan_cannot_access_master_data_routes(): void
    {
        $this->seed(MasterDataSeeder::class);
        $karyawan = User::factory()->karyawan()->create();
        $religion = MasterReligion::firstOrFail();

        $this->actingAs($karyawan)->get('/master-data/religions')->assertForbidden();
        $this->actingAs($karyawan)->post('/master-data/religions', ['name' => 'Test'])->assertForbidden();
        $this->actingAs($karyawan)->put("/master-data/religions/{$religion->id}", ['name' => 'Edit'])->assertForbidden();
        $this->actingAs($karyawan)->patch("/master-data/religions/{$religion->id}/toggle-status")->assertForbidden();
        $this->actingAs($karyawan)->delete("/master-data/religions/{$religion->id}")->assertForbidden();
    }

    public function test_admin_can_list_all_seven_master_data_types_and_search(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();

        foreach (['genders', 'religions', 'nationalities', 'countries', 'ethnicities', 'marital-statuses', 'education-levels', 'occupations', 'mpps', 'job-titles', 'plants'] as $type) {
            $this->actingAs($admin)
                ->get("/master-data/{$type}")
                ->assertOk();
        }

        $this->actingAs($admin)
            ->get('/master-data/mpps')
            ->assertOk()
            ->assertSee('Master Data MPP')
            ->assertSee('Kelola data referensi mpp karyawan.');

        $this->actingAs($admin)
            ->get('/master-data/countries?q=Indonesia')
            ->assertOk()
            ->assertSee('Indonesia')
            ->assertDontSee('Afghanistan');
    }

    public function test_admin_can_create_update_toggle_and_delete_unused_master_data(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();

        // Create with conditional flag on religions
        $this->actingAs($admin)
            ->post('/master-data/religions', [
                'name' => 'Kepercayaan',
                'requires_custom_text' => '1',
                'sort_order' => 99,
            ])
            ->assertRedirect(route('admin.master-data.index', ['type' => 'religions']))
            ->assertSessionHas('success');

        $created = MasterReligion::where('name', 'Kepercayaan')->firstOrFail();
        $this->assertTrue($created->requires_custom_text);
        $this->assertTrue($created->is_active);

        // Duplicate name rejected
        $this->actingAs($admin)
            ->post('/master-data/religions', ['name' => 'Kepercayaan'])
            ->assertSessionHasErrors('name');

        // Update
        $this->actingAs($admin)
            ->put("/master-data/religions/{$created->id}", [
                'name' => 'Kepercayaan Lokal',
                'requires_custom_text' => '0',
                'sort_order' => 50,
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame('Kepercayaan Lokal', $created->name);
        $this->assertFalse($created->requires_custom_text);
        $this->assertSame(99, $created->sort_order);

        // Toggle active
        $this->actingAs($admin)
            ->patch("/master-data/religions/{$created->id}/toggle-status")
            ->assertRedirect();
        $this->assertFalse($created->fresh()->is_active);

        // Delete unused
        $this->actingAs($admin)
            ->delete("/master-data/religions/{$created->id}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('master_religions', ['id' => $created->id]);
    }

    public function test_admin_cannot_delete_master_data_referenced_by_employee_profile_or_family(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->karyawan()->create();

        $gender = MasterGender::firstOrFail();
        $religion = MasterReligion::where('name', 'Islam')->firstOrFail();
        $nationality = MasterNationality::where('name', 'WNI')->firstOrFail();
        $education = MasterEducationLevel::firstOrFail();

        EmployeeProfile::create([
            'user_id' => $employee->id,
            'full_name' => 'Siti Aminah',
            'gender_id' => $gender->id,
            'religion_id' => $religion->id,
            'nationality_id' => $nationality->id,
        ]);

        EmployeeFamilyMember::create([
            'user_id' => $employee->id,
            'family_group' => 'asal',
            'relation' => 'ayah',
            'sequence' => 1,
            'name' => 'AHMAD',
            'gender_id' => $gender->id,
            'education_level_id' => $education->id,
        ]);

        // Referenced by employee_profiles
        $this->actingAs($admin)
            ->delete("/master-data/religions/{$religion->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('master_religions', ['id' => $religion->id]);

        // Referenced by employee_family_members
        $this->actingAs($admin)
            ->delete("/master-data/education-levels/{$education->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('master_education_levels', ['id' => $education->id]);
    }

    public function test_master_data_table_supports_header_sorting_and_column_filtering(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();

        // Sort descending by name on MPPs
        $this->actingAs($admin)
            ->get('/master-data/mpps?sort=name&direction=desc')
            ->assertOk()
            ->assertSeeInOrder(['Produksi', 'Lain-Lain', 'Inspector QC', 'Engineering']);

        // Number filter on sort_order (Less Than Or Equal 2)
        $this->actingAs($admin)
            ->get('/master-data/mpps?'.http_build_query(['filters' => ['sort_order' => ['op' => 'lte', 'val' => '2']]]))
            ->assertOk()
            ->assertSee('Produksi')
            ->assertSee('Engineering')
            ->assertDontSee('Inspector QC');

        // String filter on name (Contains "QC")
        $this->actingAs($admin)
            ->get('/master-data/mpps?'.http_build_query(['filters' => ['name' => ['op' => 'contains', 'val' => 'QC']]]))
            ->assertOk()
            ->assertSee('Inspector QC')
            ->assertDontSee('Produksi');

        // Multi-column sorting on MPPs (flag desc -> Lain-Lain first, then name asc)
        $this->actingAs($admin)
            ->get('/master-data/mpps?'.http_build_query(['sorts' => ['flag' => 'desc', 'name' => 'asc']]))
            ->assertOk()
            ->assertSeeInOrder(['Lain-Lain', 'Engineering', 'Inspector QC', 'Produksi'])
            ->assertSee('openEditFromDataset($el.dataset)', false)
            ->assertSee('openDeleteFromDataset($el.dataset)', false)
            ->assertDontSee('Urutan Tampil')
            ->assertDontSee('confirm(');

        // Creating without sort_order auto-assigns next sequential sort_order (max + 1)
        $this->actingAs($admin)
            ->post('/master-data/mpps', ['name' => 'Logistik'])
            ->assertRedirect('/master-data/mpps')
            ->assertSessionHas('success');

        $created = MasterMpp::where('name', 'Logistik')->firstOrFail();
        $this->assertSame(5, $created->sort_order);

        // Per-page pagination selector works across Master Data tables (e.g. countries)
        $this->actingAs($admin)
            ->get('/master-data/countries?per_page=10')
            ->assertOk()
            ->assertSee('name="per_page"', false)
            ->assertSee('total 240')
            ->assertSee('Afghanistan')
            ->assertDontSee('Australia'); // Australia is #14 (on page 2 when per_page=10)

        $this->actingAs($admin)
            ->get('/master-data/countries?per_page=50')
            ->assertOk()
            ->assertSee('Australia');
    }
}
