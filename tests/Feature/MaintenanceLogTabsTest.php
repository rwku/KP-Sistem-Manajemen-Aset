<?php

namespace Tests\Feature;

use App\Filament\Resources\MaintenanceLogResource\Pages\ListMaintenanceLogs;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaintenanceLogTabsTest extends TestCase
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

    public function test_can_switch_tabs_on_maintenance_logs(): void
    {
        Livewire::actingAs($this->admin);

        Livewire::test(ListMaintenanceLogs::class)
            ->assertSuccessful()
            ->set('activeTab', 'proses')
            ->assertSuccessful()
            ->set('activeTab', 'pending')
            ->assertSuccessful()
            ->set('activeTab', 'selesai')
            ->assertSuccessful()
            ->set('activeTab', 'gagal')
            ->assertSuccessful()
            ->set('activeTab', 'semua')
            ->assertSuccessful();
    }
}
