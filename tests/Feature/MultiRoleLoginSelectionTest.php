<?php

namespace Tests\Feature;

use App\Filament\Pages\Auth\Login;
use App\Filament\Pages\Auth\SelectRole;
use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MultiRoleLoginSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_guest_cannot_access_select_role_page(): void
    {
        $this->get(route('filament.admin.auth.select-role'))
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_single_role_user_logs_in_directly_to_dashboard(): void
    {
        $kepala = User::where('username', 'kepala_ijk')->firstOrFail();
        $singleAssignment = $kepala->availableRoleAssignments()->firstOrFail();

        Livewire::test(Login::class)
            ->fillForm([
                'email' => $kepala->username,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin');

        $this->assertSame($singleAssignment->id, session(User::ACTIVE_ROLE_SESSION_KEY));
        $this->assertNull(session(User::ROLE_SELECTION_PENDING_SESSION_KEY));
    }

    public function test_multi_role_user_must_select_active_role_after_login_and_permissions_follow_choice(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $viewerRole = Role::where('name', 'Viewer')->firstOrFail();
        $satkerBpk = Satker::where('kode_satker', 'BPK')->firstOrFail();

        $superAdminAssignment = $admin->availableRoleAssignments()->firstOrFail();
        $viewerAssignment = UserRoleSatker::create([
            'user_id' => $admin->id,
            'role_id' => $viewerRole->id,
            'satker_id' => $satkerBpk->id,
            'is_active' => true,
        ]);

        // 1. Login redirects multi-role user to SelectRole page
        Livewire::test(Login::class)
            ->fillForm([
                'email' => $admin->email,
                'password' => 'password',
            ])
            ->call('authenticate')
            ->assertHasNoFormErrors()
            ->assertRedirect(route('filament.admin.auth.select-role'));

        $this->assertTrue(session(User::ROLE_SELECTION_PENDING_SESSION_KEY));
        $this->assertNull(session(User::ACTIVE_ROLE_SESSION_KEY));

        // 2. Trying to bypass role selection redirects back to SelectRole
        $this->get('/admin')->assertRedirect(route('filament.admin.auth.select-role'));
        $this->get('/')->assertRedirect(route('filament.admin.auth.select-role'));
        $this->get(route('admin.reports.assets.pdf'))->assertRedirect(route('filament.admin.auth.select-role'));

        // 3. SelectRole page lists both assignments
        $this->get(route('filament.admin.auth.select-role'))
            ->assertSuccessful()
            ->assertSee('Pilih Jabatan Aktif')
            ->assertSee('Super Admin')
            ->assertSee('Viewer')
            ->assertSee('BPK');

        // 4. Choosing Viewer @ BPK scopes permissions strictly to Viewer @ BPK
        Livewire::test(SelectRole::class)
            ->call('selectAssignment', $viewerAssignment->id)
            ->assertRedirect('/admin');

        $this->assertSame($viewerAssignment->id, session(User::ACTIVE_ROLE_SESSION_KEY));
        $this->assertNull(session(User::ROLE_SELECTION_PENDING_SESSION_KEY));

        $freshAdmin = $admin->fresh();
        $this->assertFalse($freshAdmin->isSuperAdmin());
        $this->assertFalse($freshAdmin->hasUnitPermission('aset.create'));
        $this->assertTrue($freshAdmin->hasUnitPermission('aset.view', $satkerBpk->id));
        $this->assertSame([$satkerBpk->id], $freshAdmin->accessibleSatkerIds('aset.view'));

        // Dashboard renders successfully with Ganti Jabatan menu item
        $this->get('/admin')
            ->assertSuccessful()
            ->assertSee('Ganti Jabatan (Viewer @ BPK)');

        // 5. Switching role mid-session to Super Admin @ UPT-IJK restores full access
        Livewire::test(SelectRole::class)
            ->call('selectAssignment', $superAdminAssignment->id)
            ->assertRedirect('/admin');

        $this->assertSame($superAdminAssignment->id, session(User::ACTIVE_ROLE_SESSION_KEY));

        $restoredAdmin = $admin->fresh();
        $this->assertTrue($restoredAdmin->isSuperAdmin());
        $this->assertTrue($restoredAdmin->hasUnitPermission('aset.create'));
        $this->assertNull($restoredAdmin->accessibleSatkerIds('aset.view'));
    }

    public function test_user_cannot_select_another_users_role_assignment(): void
    {
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $kepala = User::where('username', 'kepala_ijk')->firstOrFail();
        $viewerRole = Role::where('name', 'Viewer')->firstOrFail();
        $satkerBpk = Satker::where('kode_satker', 'BPK')->firstOrFail();

        $otherAssignment = $admin->availableRoleAssignments()->firstOrFail();

        UserRoleSatker::create([
            'user_id' => $kepala->id,
            'role_id' => $viewerRole->id,
            'satker_id' => $satkerBpk->id,
            'is_active' => true,
        ]);

        $this->actingAs($kepala);
        session([User::ROLE_SELECTION_PENDING_SESSION_KEY => true]);

        Livewire::test(SelectRole::class)
            ->call('selectAssignment', $otherAssignment->id)
            ->assertNoRedirect();

        $this->assertNull(session(User::ACTIVE_ROLE_SESSION_KEY));
        $this->assertTrue(session(User::ROLE_SELECTION_PENDING_SESSION_KEY));
    }

    public function test_revoked_selected_assignment_triggers_reselection_for_multi_role_user(): void
    {
        $user = User::where('username', 'kepala_ijk')->firstOrFail();
        $viewerRole = Role::where('name', 'Viewer')->firstOrFail();
        $staffRole = Role::where('name', 'Staff')->firstOrFail();
        $satkerBpk = Satker::where('kode_satker', 'BPK')->firstOrFail();
        $satkerRek = Satker::where('kode_satker', 'REK')->firstOrFail();

        $assignmentToRevoke = UserRoleSatker::create([
            'user_id' => $user->id,
            'role_id' => $viewerRole->id,
            'satker_id' => $satkerBpk->id,
            'is_active' => true,
        ]);

        UserRoleSatker::create([
            'user_id' => $user->id,
            'role_id' => $staffRole->id,
            'satker_id' => $satkerRek->id,
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $user->setActiveRoleAssignment($assignmentToRevoke);

        $assignmentToRevoke->update(['is_active' => false]);

        $this->get('/admin')
            ->assertRedirect(route('filament.admin.auth.select-role'));

        $this->assertNull(session(User::ACTIVE_ROLE_SESSION_KEY));
        $this->assertTrue(session(User::ROLE_SELECTION_PENDING_SESSION_KEY));
    }
}
