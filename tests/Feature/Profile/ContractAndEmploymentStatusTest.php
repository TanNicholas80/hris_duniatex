<?php

declare(strict_types=1);

namespace Tests\Feature\Profile;

use App\Models\MasterJobTitle;
use App\Models\MasterMpp;
use App\Models\MasterNationality;
use App\Models\MasterPlant;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContractAndEmploymentStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_manage_mpp_job_title_and_plant_masters_and_cannot_delete_in_use(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $employee = User::factory()->karyawan()->create();

        $mpp = MasterMpp::firstOrFail();
        $jobTitle = MasterJobTitle::firstOrFail();
        $plant = MasterPlant::firstOrFail();

        $this->actingAs($admin)->get('/master-data/mpps')->assertOk()->assertSee($mpp->name);
        $this->actingAs($admin)->get('/master-data/job-titles')->assertOk()->assertSee($jobTitle->name);
        $this->actingAs($admin)->get('/master-data/plants')->assertOk()->assertSee($plant->name);

        $employee->profile()->create([
            'mpp_id' => $mpp->id,
            'job_title_id' => $jobTitle->id,
            'payroll_plant_id' => $plant->id,
            'work_plant_id' => $plant->id,
        ]);

        $this->actingAs($admin)->delete("/master-data/mpps/{$mpp->id}")->assertRedirect()->assertSessionHas('error');
        $this->actingAs($admin)->delete("/master-data/job-titles/{$jobTitle->id}")->assertRedirect()->assertSessionHas('error');
        $this->actingAs($admin)->delete("/master-data/plants/{$plant->id}")->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseHas('master_mpps', ['id' => $mpp->id]);
        $this->assertDatabaseHas('master_job_titles', ['id' => $jobTitle->id]);
        $this->assertDatabaseHas('master_plants', ['id' => $plant->id]);
    }

    public function test_contract_section_adapts_to_wni_and_wna_and_clears_wna_fields_for_wni(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->admin()->create();
        $wni = MasterNationality::where('name', 'WNI')->firstOrFail();
        $wna = MasterNationality::where('name', 'WNA')->firstOrFail();

        // Set WNA first
        $user->profile()->create(['nationality_id' => $wna->id]);

        $this->actingAs($user)
            ->put(route('profile.contract.update'), [
                'contract_start_date' => '2026-01-01',
                'contract_end_date' => '2027-01-01',
                'salary' => 25000000,
                'leave_entitlement' => '14 Hari / Tahun',
                'accommodation_allowance' => 15000000,
                'facility_house' => true,
                'facility_car' => true,
                'bank_name' => 'BCA',
                'bank_account_number' => '0123456789',
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'contract']))
            ->assertSessionHas('success');

        $profile = $user->profile()->firstOrFail();
        $this->assertSame('14 Hari / Tahun', $profile->leave_entitlement);
        $this->assertSame(15000000.0, $profile->accommodation_allowance);
        $this->assertTrue($profile->facility_house);
        $this->assertTrue($profile->facility_car);
        $this->assertSame('0123456789', $profile->bank_account_number);

        // Switch nationality to WNI and save contract -> WNA-only fields must be cleared
        $profile->update(['nationality_id' => $wni->id]);

        $this->actingAs($user)
            ->put(route('profile.contract.update'), [
                'contract_start_date' => '2026-02-01',
                'contract_end_date' => '2027-02-01',
                'salary' => 10000000,
                'leave_entitlement' => 'Should be cleared',
                'accommodation_allowance' => 5000000,
                'facility_house' => true,
                'facility_car' => true,
                'bank_name' => 'Mandiri',
                'bank_account_number' => '0099887766',
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'contract']))
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertNull($profile->leave_entitlement);
        $this->assertNull($profile->accommodation_allowance);
        $this->assertFalse($profile->facility_house);
        $this->assertFalse($profile->facility_car);
        $this->assertSame(10000000.0, $profile->salary);
        $this->assertSame('Mandiri', $profile->bank_name);
        $this->assertSame('0099887766', $profile->bank_account_number);
    }

    public function test_employment_status_section_validates_nine_digit_id_and_persists_plant_and_blacklist(): void
    {
        $this->seed(MasterDataSeeder::class);
        $user = User::factory()->admin()->create();
        $mpp = MasterMpp::firstOrFail();
        $jobTitle = MasterJobTitle::firstOrFail();
        $plant = MasterPlant::firstOrFail();

        // Invalid 8-digit employee_code must fail
        $this->actingAs($user)
            ->put(route('profile.employment-status.update'), [
                'employee_code' => '12345678',
                'join_date' => '2025-03-01',
                'mpp_id' => $mpp->id,
                'job_title_id' => $jobTitle->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
                'is_blacklisted' => true,
            ])
            ->assertSessionHasErrors('employee_code');

        // Valid 9-digit employee_code succeeds
        $this->actingAs($user)
            ->put(route('profile.employment-status.update'), [
                'employee_code' => '001234567',
                'join_date' => '2025-03-01',
                'resign_date' => null,
                'mpp_id' => $mpp->id,
                'job_title_id' => $jobTitle->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
                'is_blacklisted' => true,
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'employment']))
            ->assertSessionHas('success');

        $profile = $user->profile()->firstOrFail();
        $this->assertSame('001234567', $profile->employee_code);
        $this->assertSame($mpp->id, $profile->mpp_id);
        $this->assertSame($jobTitle->id, $profile->job_title_id);
        $this->assertSame($plant->id, $profile->payroll_plant_id);
        $this->assertSame($plant->id, $profile->work_plant_id);
        $this->assertTrue($profile->is_blacklisted);
    }

    public function test_mpp_lain_lain_requires_custom_text_and_clears_when_switched_to_other_mpp(): void
    {
        $this->seed(MasterDataSeeder::class);
        $admin = User::factory()->admin()->create();
        $mppProduksi = MasterMpp::where('name', 'Produksi')->firstOrFail();
        $mppLain = MasterMpp::where('name', 'Lain-Lain')->firstOrFail();
        $jobTitle = MasterJobTitle::firstOrFail();
        $plant = MasterPlant::firstOrFail();

        $this->assertTrue($mppLain->requires_custom_text);
        $this->actingAs($admin)
            ->get('/master-data/mpps')
            ->assertOk()
            ->assertSee('Perilaku Kondisional');

        // Selecting Lain-Lain without mpp_other must fail validation
        $this->actingAs($admin)
            ->put(route('profile.employment-status.update'), [
                'employee_code' => '001234568',
                'join_date' => '2025-04-01',
                'mpp_id' => $mppLain->id,
                'job_title_id' => $jobTitle->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
            ])
            ->assertSessionHasErrors('mpp_other');

        // Providing mpp_other saves and formats mppDisplay()
        $this->actingAs($admin)
            ->put(route('profile.employment-status.update'), [
                'employee_code' => '001234568',
                'join_date' => '2025-04-01',
                'mpp_id' => $mppLain->id,
                'mpp_other' => 'Logistik Eksternal',
                'job_title_id' => $jobTitle->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'employment']))
            ->assertSessionHas('success');

        $profile = $admin->profile()->firstOrFail();
        $this->assertSame('Logistik Eksternal', $profile->mpp_other);
        $this->assertSame('Lain-Lain (Logistik Eksternal)', $profile->mppDisplay());

        // Switching to Produksi clears mpp_other
        $this->actingAs($admin)
            ->put(route('profile.employment-status.update'), [
                'employee_code' => '001234568',
                'join_date' => '2025-04-01',
                'mpp_id' => $mppProduksi->id,
                'mpp_other' => 'Should be cleared',
                'job_title_id' => $jobTitle->id,
                'payroll_plant_id' => $plant->id,
                'work_plant_id' => $plant->id,
            ])
            ->assertRedirect(route('profile.edit', ['tab' => 'employment']))
            ->assertSessionHas('success');

        $profile->refresh();
        $this->assertNull($profile->mpp_other);
        $this->assertSame('Produksi', $profile->mppDisplay());
    }
}
