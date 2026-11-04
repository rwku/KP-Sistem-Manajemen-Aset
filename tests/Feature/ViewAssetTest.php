<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ViewAssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_view_asset_page_renders_successfully(): void
    {
        $this->seed();

        Storage::fake('public');
        $file = UploadedFile::fake()->image('asset.jpg', 600, 600);
        $path = $file->store('foto-aset', 'public');

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $admin = User::where('email', 'admin@kp.ac.id')->first();
        $asset = Asset::first();
        $asset->update(['foto' => $path]);

        $response = $this->actingAs($admin)->get('/admin/assets/' . $asset->getKey());
        $response->assertSuccessful();

        file_put_contents(base_path('storage/logs/view_asset_rendered.html'), $response->getContent());
    }
}
