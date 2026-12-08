<?php

namespace App\Filament\Resources\LokasiAsetResource\Pages;

use App\Filament\Resources\LokasiAsetResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditLokasiAset extends EditRecord
{
    protected static string $resource = LokasiAsetResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
