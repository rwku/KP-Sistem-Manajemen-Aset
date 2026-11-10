<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ListAssets;
use App\Models\Asset;
use App\Models\PeminjamanAset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetResourceUsageActionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->admin = User::where('email', 'admin@kp.ac.id')->first();
    }

    public function test_asset_table_renders_status_penggunaan_column(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListAssets::class)
            ->assertTableColumnVisible('status_penggunaan');
    }

    public function test_can_borrow_asset_via_table_action(): void
    {
        Livewire::actingAs($this->admin);
        $asset = Asset::where('status', 'Baik')->first();
        $borrower = User::factory()->create(['name' => 'Dr. Budi']);

        Livewire::test(ListAssets::class)
            ->assertTableActionExists('pinjam')
            ->callTableAction('pinjam', $asset, data: [
                'peminjam_id' => $borrower->id,
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-15',
                'keperluan' => 'Penelitian Dosen',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('peminjaman_aset', [
            'asset_id' => $asset->id,
            'peminjam_id' => $borrower->id,
            'status' => 'Sedang Digunakan',
        ]);

        $asset->refresh();
        $this->assertEquals('Sedang Digunakan', $asset->status_penggunaan);
    }

    public function test_can_return_asset_via_table_action(): void
    {
        Livewire::actingAs($this->admin);
        $asset = Asset::where('status', 'Baik')->first();
        $borrower = User::factory()->create(['name' => 'Siti']);

        PeminjamanAset::create([
            'asset_id' => $asset->id,
            'peminjam_id' => $borrower->id,
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-15',
            'status' => 'Sedang Digunakan',
        ]);

        $asset->refresh();
        $this->assertEquals('Sedang Digunakan', $asset->status_penggunaan);

        Livewire::test(ListAssets::class)
            ->assertTableActionExists('kembalikan')
            ->callTableAction('kembalikan', $asset, data: [
                'tanggal_kembali' => '2026-11-12',
                'catatan_pengembalian' => 'Selesai digunakan',
            ])
            ->assertHasNoTableActionErrors();

        $asset->refresh();
        $this->assertEquals('Tersedia', $asset->status_penggunaan);
    }
}
