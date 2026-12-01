<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ListAssets;
use App\Filament\Resources\AssetResource\Pages\ViewAsset;
use App\Models\Asset;
use App\Models\Satker;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RbacDataScopingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_staff_upt_ijk_only_sees_assets_in_upt_ijk_and_cannot_view_bpk_assets(): void
    {
        $staffIjk = User::where('email', 'teknisi@kp.ac.id')->firstOrFail();
        $ijk = Satker::where('kode_satker', 'UPT-IJK')->firstOrFail();
        $bpk = Satker::where('kode_satker', 'BPK')->firstOrFail();

        $ijkAssets = Asset::where('satker_id', $ijk->id)->get();
        $bpkAsset = Asset::where('satker_id', $bpk->id)->firstOrFail();

        Livewire::actingAs($staffIjk);

        Livewire::test(ListAssets::class)
            ->assertCanSeeTableRecords($ijkAssets)
            ->assertCanNotSeeTableRecords([$bpkAsset])
            ->assertActionHidden('export_laporan');

        $this->assertFalse($staffIjk->can('view', $bpkAsset));

        $this->actingAs($staffIjk)
            ->get('/admin/assets/'.$bpkAsset->id)
            ->assertNotFound();

        $this->actingAs($staffIjk)
            ->get(route('admin.reports.assets.pdf'))
            ->assertForbidden();
    }

    public function test_warek_and_staff_keuangan_can_see_assets_across_all_satkers_with_proper_action_guards(): void
    {
        $warek = User::where('email', 'warek@kp.ac.id')->firstOrFail();
        $keuangan = User::where('email', 'keuangan@kp.ac.id')->firstOrFail();
        $allAssets = Asset::all();
        $ijkAsset = Asset::whereHas('satker', fn ($q) => $q->where('kode_satker', 'UPT-IJK'))->firstOrFail();

        // Warek: lihat semua satker & boleh export, tapi tidak bisa ubah depresiasi
        Livewire::actingAs($warek);
        Livewire::test(ListAssets::class)
            ->assertCanSeeTableRecords($allAssets)
            ->assertActionVisible('export_laporan');

        Livewire::test(ViewAsset::class, ['record' => $ijkAsset->getKey()])
            ->assertActionHidden('sesuaikan_depresiasi');

        // Staff Keuangan: lihat semua satker, boleh export & boleh sesuaikan depresiasi
        Livewire::actingAs($keuangan);
        Livewire::test(ListAssets::class)
            ->assertCanSeeTableRecords($allAssets)
            ->assertActionVisible('export_laporan');

        Livewire::test(ViewAsset::class, ['record' => $ijkAsset->getKey()])
            ->assertActionVisible('sesuaikan_depresiasi');

        $this->actingAs($keuangan)
            ->get(route('admin.reports.assets.pdf'))
            ->assertSuccessful();
    }
}
