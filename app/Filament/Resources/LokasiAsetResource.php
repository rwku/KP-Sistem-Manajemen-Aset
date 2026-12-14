<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LokasiAsetResource\Pages;
use App\Models\LokasiAset;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class LokasiAsetResource extends Resource
{
    protected static ?string $model = LokasiAset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationLabel = 'Lokasi Aset';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Lokasi Aset';

    protected static ?string $pluralModelLabel = 'Lokasi Aset';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Lokasi')->schema([
                TextInput::make('kode_lokasi')
                    ->label('Kode Lokasi')->required()->maxLength(10)
                    ->unique(ignoreRecord: true)->placeholder('GDG-A-L1'),
                TextInput::make('nama_lokasi')
                    ->label('Nama Lokasi')->required()->maxLength(100),
                TextInput::make('gedung')->label('Gedung')->maxLength(50),
                TextInput::make('lantai')->label('Lantai')->maxLength(20),
                TextInput::make('ruangan')->label('Ruangan')->maxLength(50),
                Textarea::make('alamat')->label('Alamat Lengkap')->rows(2)->columnSpanFull(),
                Toggle::make('is_aktif')->label('Aktif')->default(true),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('kode_lokasi')
                    ->label('Kode')->badge()->color('primary')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('nama_lokasi')
                    ->label('Nama Lokasi')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('gedung')->label('Gedung')->searchable(),
                Tables\Columns\TextColumn::make('lantai')->label('Lantai'),
                Tables\Columns\TextColumn::make('ruangan')->label('Ruangan'),
                Tables\Columns\TextColumn::make('assets_count')
                    ->label('Jumlah Aset')->counts('assets')->badge()->color('info'),
                Tables\Columns\IconColumn::make('is_aktif')->label('Status')->boolean(),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_aktif')->label('Status Aktif'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLokasiAset::route('/'),
            'create' => Pages\CreateLokasiAset::route('/create'),
            'edit' => Pages\EditLokasiAset::route('/{record}/edit'),
        ];
    }
}
