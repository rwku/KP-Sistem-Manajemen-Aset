<?php

namespace Tests\Feature;

use App\Filament\Resources\AssetResource;
use App\Models\Asset;
use App\Models\Role;
use App\Models\Satker;
use App\Models\User;
use App\Models\UserRoleSatker;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ViewAssetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_view_asset_page_renders_successfully_with_empty_purchase_document_placeholder(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->image('asset.jpg', 600, 600);
        $path = $file->store('foto-aset', 'public');

        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $asset = Asset::firstOrFail();
        $asset->update([
            'foto' => $path,
            'dokumen_pembelian' => null,
        ]);

        $response = $this->actingAs($admin)->get('/admin/assets/'.$asset->getKey());

        $response->assertSuccessful();
        $response->assertSee('Dokumen Pembelian');
        $response->assertSee('Belum ada dokumen pembelian yang diunggah.');
    }

    public function test_view_asset_shows_adaptive_pdf_card_and_allows_authorized_view_and_download(): void
    {
        Storage::fake('public');
        $pdfPath = 'dokumen-pembelian/faktur-laptop.pdf';
        Storage::disk('public')->put($pdfPath, '%PDF-1.4 dummy invoice content');

        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $asset = Asset::firstOrFail();
        $asset->update(['dokumen_pembelian' => $pdfPath]);

        $viewUrl = route('admin.assets.purchase-document.view', $asset);
        $downloadUrl = route('admin.assets.purchase-document.download', $asset);

        $pageResponse = $this->actingAs($admin)->get('/admin/assets/'.$asset->getKey());
        $pageResponse->assertSuccessful();
        $pageResponse->assertSee('faktur-laptop.pdf');
        $pageResponse->assertSee('Lihat PDF');
        $pageResponse->assertSee('Unduh');
        $pageResponse->assertSee($viewUrl);
        $pageResponse->assertSee($downloadUrl);

        $inlineResponse = $this->actingAs($admin)->get($viewUrl);
        $inlineResponse->assertSuccessful();
        $this->assertStringContainsString('inline;', (string) $inlineResponse->headers->get('Content-Disposition'));

        $downloadResponse = $this->actingAs($admin)->get($downloadUrl);
        $downloadResponse->assertSuccessful();
        $this->assertStringContainsString('attachment;', (string) $downloadResponse->headers->get('Content-Disposition'));
    }

    public function test_view_asset_shows_adaptive_image_thumbnail_preview_for_image_document(): void
    {
        Storage::fake('public');
        $image = UploadedFile::fake()->image('kwitansi.jpg', 400, 400);
        $imagePath = $image->store('dokumen-pembelian', 'public');

        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $asset = Asset::firstOrFail();
        $asset->update(['dokumen_pembelian' => $imagePath]);

        $response = $this->actingAs($admin)->get('/admin/assets/'.$asset->getKey());

        $response->assertSuccessful();
        $response->assertSee('Lihat Penuh');
        $response->assertSee('Gambar (JPG)');
        $response->assertSee('doc-thumb-img');
        $response->assertSee(route('admin.assets.purchase-document.view', $asset));
    }

    public function test_purchase_document_routes_enforce_authentication_and_satker_rbac(): void
    {
        Storage::fake('public');
        $pdfPath = 'dokumen-pembelian/faktur-rahasia.pdf';
        Storage::disk('public')->put($pdfPath, '%PDF-1.4 confidential');

        $satkerIjk = Satker::where('kode_satker', 'UPT-IJK')->firstOrFail();
        $otherSatker = Satker::where('kode_satker', '!=', 'UPT-IJK')->firstOrFail();

        $asset = Asset::firstOrFail();
        $asset->update([
            'satker_id' => $satkerIjk->id,
            'dokumen_pembelian' => $pdfPath,
        ]);

        $viewUrl = route('admin.assets.purchase-document.view', $asset);
        $downloadUrl = route('admin.assets.purchase-document.download', $asset);

        // 1. Guest redirected to login
        $this->get($viewUrl)->assertRedirect(route('filament.admin.auth.login'));
        $this->get($downloadUrl)->assertRedirect(route('filament.admin.auth.login'));

        // 2. Active user in DIFFERENT satker (unit-scoped role) is forbidden
        $viewerRole = Role::where('name', 'Viewer')->firstOrFail();
        $otherSatkerUser = User::factory()->create(['status' => User::STATUS_AKTIF]);
        UserRoleSatker::create([
            'user_id' => $otherSatkerUser->id,
            'role_id' => $viewerRole->id,
            'satker_id' => $otherSatker->id,
            'is_active' => true,
        ]);

        $this->actingAs($otherSatkerUser)->get($viewUrl)->assertForbidden();
        $this->actingAs($otherSatkerUser)->get($downloadUrl)->assertForbidden();

        // 3. Inactive user in same satker is forbidden
        $inactiveUser = User::where('username', 'teknisi_ijk')->firstOrFail();
        $inactiveUser->update(['status' => User::STATUS_NONAKTIF]);

        $this->actingAs($inactiveUser)->get($viewUrl)->assertForbidden();
        $this->actingAs($inactiveUser)->get($downloadUrl)->assertForbidden();

        // 4. Asset with missing document returns 404 for authorized user
        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $asset->update(['dokumen_pembelian' => null]);

        $this->actingAs($admin)->get($viewUrl)->assertNotFound();
    }

    public function test_asset_resource_query_eager_loads_active_loan_and_cleans_up_replaced_or_force_deleted_files(): void
    {
        Storage::fake('public');

        $oldFoto = 'foto-aset/old-photo.jpg';
        $newFoto = 'foto-aset/new-photo.jpg';
        $oldDoc = 'dokumen-pembelian/old-invoice.pdf';
        $newDoc = 'dokumen-pembelian/new-invoice.pdf';

        Storage::disk('public')->put($oldFoto, 'old-photo');
        Storage::disk('public')->put($newFoto, 'new-photo');
        Storage::disk('public')->put($oldDoc, '%PDF-1.4 old');
        Storage::disk('public')->put($newDoc, '%PDF-1.4 new');

        $admin = User::where('email', 'admin@kp.ac.id')->firstOrFail();
        $this->actingAs($admin);

        $asset = AssetResource::getEloquentQuery()->firstOrFail();
        $this->assertTrue($asset->relationLoaded('peminjamanAktif'));

        $asset->update([
            'foto' => $oldFoto,
            'dokumen_pembelian' => $oldDoc,
        ]);

        // Replacing files removes old files while preserving new ones
        $asset->update([
            'foto' => $newFoto,
            'dokumen_pembelian' => $newDoc,
        ]);

        Storage::disk('public')->assertMissing($oldFoto);
        Storage::disk('public')->assertMissing($oldDoc);
        Storage::disk('public')->assertExists($newFoto);
        Storage::disk('public')->assertExists($newDoc);

        // Soft delete keeps files intact for restore
        $asset->delete();
        Storage::disk('public')->assertExists($newFoto);
        Storage::disk('public')->assertExists($newDoc);

        // Force delete cleans up files permanently
        $asset->forceDelete();
        Storage::disk('public')->assertMissing($newFoto);
        Storage::disk('public')->assertMissing($newDoc);
    }
}
