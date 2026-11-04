<?php
namespace App\Filament\Resources\AssetResource\Pages;
use App\Filament\Resources\AssetResource;
use App\Models\AssetStatusLog;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Auth;

class CreateAsset extends CreateRecord
{
    protected static string $resource = AssetResource::class;

    protected function afterCreate(): void
    {
        AssetStatusLog::create([
            'asset_id'    => $this->record->id,
            'status_lama' => null,
            'status_baru' => $this->record->status,
            'lokasi_baru_id' => $this->record->lokasi_id,
            'catatan'     => 'Aset baru didaftarkan',
            'changed_by'  => Auth::id(),
            'changed_at'  => now(),
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->record]);
    }
}



