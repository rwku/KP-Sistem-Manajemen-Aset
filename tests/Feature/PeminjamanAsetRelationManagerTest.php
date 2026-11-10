<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource;
use App\Filament\Resources\AssetResource\Pages\ViewAsset;
use App\Filament\Resources\AssetResource\RelationManagers\PeminjamanAsetRelationManager;
use App\Models\Asset;
use App\Models\PeminjamanAset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeminjamanAsetRelationManagerTest extends TestCase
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

    public function test_relation_manager_is_registered_in_asset_resource(): void
    {
        $managers = AssetResource::getRelationManagers();
        $this->assertContains(PeminjamanAsetRelationManager::class, $managers);
    }

    public function test_relation_manager_renders_loan_history(): void
    {
        Livewire::actingAs($this->admin);
        $asset = Asset::where('status', 'Baik')->first();
        $borrower = User::factory()->create(['name' => 'Prof. Haryono']);

        $loan = PeminjamanAset::create([
            'asset_id' => $asset->id,
            'peminjam_id' => $borrower->id,
            'tanggal_mulai' => '2026-11-10',
            'tanggal_selesai' => '2026-11-15',
            'status' => 'Sedang Digunakan',
            'keperluan' => 'Kuliah Umum',
        ]);

        Livewire::test(PeminjamanAsetRelationManager::class, [
            'ownerRecord' => $asset,
            'pageClass' => ViewAsset::class,
        ])
            ->assertCanSeeTableRecords([$loan])
            ->assertTableColumnVisible('tanggal_mulai')
            ->assertTableColumnVisible('status');
    }
}
