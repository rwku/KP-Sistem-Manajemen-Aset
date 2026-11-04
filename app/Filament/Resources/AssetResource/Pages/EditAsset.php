<?php

namespace App\Filament\Resources\AssetResource\Pages;

use App\Filament\Resources\AssetResource;
use App\Models\AssetStatusLog;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;

class EditAsset extends EditRecord
{
    protected static string $resource = AssetResource::class;

    private ?string $oldStatus = null;

    private ?int $oldLokasiId = null;

    protected function beforeSave(): void
    {
        $this->oldStatus = $this->record->status;
        $this->oldLokasiId = $this->record->lokasi_id;
    }

    protected function afterSave(): void
    {
        if ($this->oldStatus !== null && ($this->record->status !== $this->oldStatus || $this->record->lokasi_id !== $this->oldLokasiId)) {
            AssetStatusLog::create([
                'asset_id' => $this->record->id,
                'status_lama' => $this->oldStatus,
                'status_baru' => $this->record->status,
                'lokasi_lama_id' => $this->oldLokasiId,
                'lokasi_baru_id' => $this->record->lokasi_id,
                'catatan' => 'Diperbarui melalui form edit',
                'changed_by' => Auth::id(),
                'changed_at' => now(),
            ]);
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\ViewAction::make(),
            Actions\DeleteAction::make(),
        ];
    }
}
