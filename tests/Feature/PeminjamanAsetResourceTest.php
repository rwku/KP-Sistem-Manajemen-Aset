<?php

namespace Tests\Feature;

use App\Filament\Resources\PeminjamanAsetResource\Pages\CreatePeminjamanAset;
use App\Models\Asset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeminjamanAsetResourceTest extends TestCase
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

    public function test_peminjaman_aset_list_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/peminjaman-asets');
        $response->assertSuccessful();
    }

    public function test_peminjaman_aset_create_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/peminjaman-asets/create');
        $response->assertSuccessful();
    }

    public function test_can_create_peminjaman_aset_via_resource_form(): void
    {
        Livewire::actingAs($this->admin);
        $asset = Asset::where('status', 'Baik')->first();
        $borrower = User::factory()->create(['name' => 'Dr. Rian']);

        Livewire::test(CreatePeminjamanAset::class)
            ->fillForm([
                'asset_id' => $asset->id,
                'peminjam_id' => $borrower->id,
                'tanggal_mulai' => '2026-11-10',
                'tanggal_selesai' => '2026-11-14',
                'status' => 'Sedang Digunakan',
                'keperluan' => 'Ujian Skripsi',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('peminjaman_aset', [
            'asset_id' => $asset->id,
            'peminjam_id' => $borrower->id,
            'status' => 'Sedang Digunakan',
            'keperluan' => 'Ujian Skripsi',
        ]);
    }
}
