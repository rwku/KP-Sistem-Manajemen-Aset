<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource\Pages\ListAssets;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AssetResourceDepreciationTableTest extends TestCase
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

    public function test_asset_table_renders_depreciation_columns(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListAssets::class)
            ->assertTableColumnVisible('nilai_buku_saat_ini')
            ->assertTableColumnVisible('status_depresiasi');
    }
}
