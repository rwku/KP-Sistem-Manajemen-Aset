<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KategoriAsetResource\Pages;
use App\Models\KategoriAset;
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

class KategoriAsetResource extends Resource
{
    protected static ?string $model = KategoriAset::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'Kategori Aset';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $modelLabel = 'Kategori Aset';

    protected static ?string $pluralModelLabel = 'Kategori Aset';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Kategori')->schema([
                TextInput::make('kode_kategori')
                    ->label('Kode Kategori')
                    ->required()->maxLength(10)
                    ->unique(ignoreRecord: true)
                    ->placeholder('KMP, ELK, dll')
                    ->columnSpan(1),
                TextInput::make('nama_kategori')
                    ->label('Nama Kategori')
                    ->required()->maxLength(100)
                    ->columnSpan(1),
                Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->rows(3)->columnSpanFull(),
                Toggle::make('is_aktif')
                    ->label('Aktif')->default(true),
            ])->columns(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('kode_kategori')
                    ->label('Kode')->badge()->color('primary')
                    ->searchable()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('nama_kategori')
                    ->label('Nama Kategori')->searchable()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('assets_count')
                    ->label('Jumlah Aset')->counts('assets')
                    ->badge()->color('info')->toggleable(),
                Tables\Columns\IconColumn::make('is_aktif')
                    ->label('Status')->boolean()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')->dateTime('d/m/Y')->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            'index' => Pages\ListKategoriAset::route('/'),
            'create' => Pages\CreateKategoriAset::route('/create'),
            'edit' => Pages\EditKategoriAset::route('/{record}/edit'),
        ];
    }
}
