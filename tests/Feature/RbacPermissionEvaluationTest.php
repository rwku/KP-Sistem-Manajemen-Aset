<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class RbacPermissionEvaluationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_super_admin_has_all_permissions_across_all_satkers(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $bpk = Satker::where('kode_satker', 'BPK')->firstOrFail();

        $this->assertTrue($admin->isSuperAdmin());
        $this->assertNull($admin->accessibleSatkerIds('aset.view'));
        $this->assertTrue($admin->hasUnitPermission('aset.delete', $bpk->id));
        $this->assertTrue($admin->hasUnitPermission('akses.role.manage'));
        $this->assertFalse(Gate::forUser($admin)->allows('delete', $admin));
    }

    public function test_staff_keuangan_can_view_and_adjust_depreciation_across_satkers_but_cannot_delete(): void
    {
        $keuangan = User::where('email', 'keuangan@kp.ac.id')->firstOrFail();
        $ijk = Satker::where('kode_satker', 'UPT-IJK')->firstOrFail();

        $this->assertNull($keuangan->accessibleSatkerIds('aset.view'));
        $this->assertTrue($keuangan->hasUnitPermission('aset.view', $ijk->id));
        $this->assertTrue($keuangan->hasUnitPermission('aset.adjust_depreciation', $ijk->id));
        $this->assertTrue($keuangan->hasUnitPermission('aset.export', $ijk->id));
        $this->assertFalse($keuangan->hasUnitPermission('aset.delete', $ijk->id));
        $this->assertFalse($keuangan->hasUnitPermission('maintenance.create', $ijk->id));
    }

    public function test_multi_unit_assignment_evaluates_permissions_per_satker(): void
    {
        $user = User::factory()->create();
        $ijk = Satker::where('kode_satker', 'UPT-IJK')->firstOrFail();
        $ft = Satker::where('kode_satker', 'FT')->firstOrFail();
        $bpk = Satker::where('kode_satker', 'BPK')->firstOrFail();

        $kepalaRole = Role::where('name', 'Kepala Satker')->firstOrFail();
        $viewerRole = Role::where('name', 'Viewer')->firstOrFail();

        UserRoleSatker::create([
            'user_id' => $user->id,
            'role_id' => $kepalaRole->id,
            'satker_id' => $ijk->id,
            'is_active' => true,
        ]);

        UserRoleSatker::create([
            'user_id' => $user->id,
            'role_id' => $viewerRole->id,
            'satker_id' => $ft->id,
            'is_active' => true,
        ]);

        $user->refresh();

        $this->assertEqualsCanonicalizing([$ijk->id, $ft->id], $user->accessibleSatkerIds('aset.view'));
        $this->assertTrue($user->hasUnitPermission('aset.update', $ijk->id));
        $this->assertTrue($user->hasUnitPermission('aset.adjust_depreciation', $ijk->id));
        $this->assertTrue($user->hasUnitPermission('aset.view', $ft->id));
        $this->assertFalse($user->hasUnitPermission('aset.update', $ft->id));
        $this->assertFalse($user->hasUnitPermission('aset.adjust_depreciation', $ft->id));
        $this->assertFalse($user->hasUnitPermission('aset.view', $bpk->id));
    }

    public function test_custom_permissions_override_allow_and_deny_on_specific_unit(): void
    {
        $user = User::factory()->create();
        $ijk = Satker::where('kode_satker', 'UPT-IJK')->firstOrFail();
        $staffRole = Role::where('name', 'Staff')->firstOrFail();

        UserRoleSatker::create([
            'user_id' => $user->id,
            'role_id' => $staffRole->id,
            'satker_id' => $ijk->id,
            'custom_permissions' => [
                'allow' => ['aset.adjust_depreciation'],
                'deny' => ['aset.update'],
            ],
            'is_active' => true,
        ]);

        $user->refresh();

        $this->assertTrue($user->hasUnitPermission('aset.adjust_depreciation', $ijk->id));
        $this->assertFalse($user->hasUnitPermission('aset.update', $ijk->id));
        $this->assertTrue($user->hasUnitPermission('aset.create', $ijk->id));
    }

    public function test_inactive_user_cannot_access_panel_or_hold_permissions(): void
    {
        $user = User::where('email', 'kepala.ijk@kp.ac.id')->firstOrFail();
        $user->update(['status' => User::STATUS_NONAKTIF]);
        $user->refresh();

        $this->assertFalse($user->canAccessPanel(Filament::getPanel('admin')));
        $this->assertFalse($user->hasUnitPermission('aset.view'));
        $this->assertSame([], $user->accessibleSatkerIds('aset.view'));
    }
}
