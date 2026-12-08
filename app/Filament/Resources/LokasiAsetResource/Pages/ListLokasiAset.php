<?php

namespace App\Filament\Resources\LokasiAsetResource\Pages;

use App\Filament\Resources\LokasiAsetResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListLokasiAset extends ListRecords
{
    protected static string $resource = LokasiAsetResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
