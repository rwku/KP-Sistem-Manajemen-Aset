<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ListAssets;
use App\Filament\Resources\AssetResource\Pages\ViewAsset;
use App\Filament\Resources\AssetResource\RelationManagers\MaintenanceLogsRelationManager;
use App\Filament\Resources\AssetResource\RelationManagers\StatusLogsRelationManager;
use App\Models\Asset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TableRowIndexTest extends TestCase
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

    public function test_asset_table_renders_row_index_column(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/assets');

        $response->assertSuccessful();
        $response->assertSee('No.');
    }

    public function test_asset_table_columns_are_toggleable(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListAssets::class)
            ->assertTableColumnVisible('index')
            ->assertTableColumnVisible('kode_aset')
            ->assertTableColumnVisible('nama_aset')
            ->assertTableColumnVisible('kategori.nama_kategori')
            ->assertTableColumnVisible('lokasi.nama_lokasi')
            ->assertTableColumnVisible('status')
            ->assertTableColumnVisible('harga_beli')
            ->assertTableColumnVisible('tanggal_beli')
            ->assertTableColumnVisible('maintenance_logs_count');
    }

    public function test_view_asset_page_renders_successfully(): void
    {
        $asset = Asset::first();

        $response = $this->actingAs($this->admin)->get('/admin/assets/'.$asset->getKey());

        $response->assertSuccessful();
    }

    public function test_status_logs_relation_manager_renders_row_index_column(): void
    {
        Livewire::actingAs($this->admin);

        $asset = Asset::first();

        Livewire::test(StatusLogsRelationManager::class, [
            'ownerRecord' => $asset,
            'pageClass' => ViewAsset::class,
        ])
            ->assertSuccessful()
            ->assertSee('No.');
    }

    public function test_maintenance_logs_relation_manager_renders_row_index_column(): void
    {
        Livewire::actingAs($this->admin);

        $asset = Asset::first();

        Livewire::test(MaintenanceLogsRelationManager::class, [
            'ownerRecord' => $asset,
            'pageClass' => ViewAsset::class,
        ])
            ->assertSuccessful()
            ->assertSee('No.');
    }

    public function test_kategori_aset_table_renders_row_index_column(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/kategori-asets');

        $response->assertSuccessful();
        $response->assertSee('No.');
    }

    public function test_lokasi_aset_table_renders_row_index_column(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/lokasi-asets');

        $response->assertSuccessful();
        $response->assertSee('No.');
    }

    public function test_maintenance_log_table_renders_row_index_column(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/maintenance-logs');

        $response->assertSuccessful();
        $response->assertSee('No.');
    }

    public function test_user_table_renders_row_index_column(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/users');

        $response->assertSuccessful();
        $response->assertSee('No.');
    }
}
