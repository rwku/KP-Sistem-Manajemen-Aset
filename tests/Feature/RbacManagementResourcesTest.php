<?php

namespace Tests\Feature;

use App\Filament\Resources\KaryawanResource\Pages\CreateKaryawan;
use App\Filament\Resources\RoleResource\Pages\CreateRole;
use App\Filament\Resources\SatkerResource\Pages\CreateSatker;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Filament\Resources\UserResource\RelationManagers\RoleUserRelationManager;
use App\Models\Karyawan;
use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class RbacManagementResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
    }

    public function test_super_admin_can_create_satker_role_karyawan_and_assign_role_user(): void
    {
        Livewire::actingAs($this->admin);

        // 1. Create Satker
        Livewire::test(CreateSatker::class)
            ->fillForm([
                'kode_satker' => 'LPPM',
                'nama_satker' => 'Lembaga Penelitian dan Pengabdian Masyarakat',
                'jenis_satker' => 'Lembaga',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $satker = Satker::where('kode_satker', 'LPPM')->firstOrFail();

        // 2. Create Role with permissions
        $permView = Permission::where('name', 'aset.view')->firstOrFail();
        $permExport = Permission::where('name', 'aset.export')->firstOrFail();

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'Koordinator Lab',
                'kode_role' => 'KOOR_LAB',
                'jenjang' => 2,
                'scope_data' => Role::SCOPE_SATKER_SENDIRI,
                'permissions' => [$permView->id, $permExport->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::where('kode_role', 'KOOR_LAB')->firstOrFail();
        $this->assertTrue($role->hasPermissionTo('aset.view'));
        $this->assertTrue($role->hasPermissionTo('aset.export'));

        // 3. Create Karyawan linked to a new User
        $newUser = User::factory()->create(['username' => 'koor_lppm']);

        Livewire::test(CreateKaryawan::class)
            ->fillForm([
                'nip' => 'UNS-0999',
                'nama' => 'Dr. Andi Peneliti',
                'jabatan_fungsional' => 'Kepala Laboratorium',
                'user_id' => $newUser->id,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas(Karyawan::class, [
            'nip' => 'UNS-0999',
            'user_id' => $newUser->id,
        ]);

        // 4. Assign Role + Satker via RoleUserRelationManager
        Livewire::test(RoleUserRelationManager::class, [
            'ownerRecord' => $newUser,
            'pageClass' => EditUser::class,
        ])
            ->callTableAction('create', data: [
                'role_id' => $role->id,
                'satker_id' => $satker->id,
                'is_active' => true,
                'custom_permissions' => [
                    'allow' => ['aset.adjust_depreciation'],
                    'deny' => [],
                ],
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas(UserRoleSatker::class, [
            'user_id' => $newUser->id,
            'role_id' => $role->id,
            'satker_id' => $satker->id,
        ]);

        $newUser->refresh();
        $this->assertTrue($newUser->hasUnitPermission('aset.adjust_depreciation', $satker->id));
    }

    public function test_non_admin_is_forbidden_from_rbac_management_resources(): void
    {
        $staff = User::where('email', 'teknisi@kp.ac.id')->firstOrFail();

        $this->actingAs($staff)->get('/admin/users')->assertForbidden();
        $this->actingAs($staff)->get('/admin/karyawans')->assertForbidden();
        $this->actingAs($staff)->get('/admin/satkers')->assertForbidden();
        $this->actingAs($staff)->get('/admin/roles')->assertForbidden();
    }
}
