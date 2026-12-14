<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SatkerResource\Pages;
use App\Models\Satker;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class SatkerResource extends Resource
{
    protected static ?string $model = Satker::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationLabel = 'Manage Satker';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengguna & Akses';

    protected static ?string $modelLabel = 'Satker / Unit';

    protected static ?string $pluralModelLabel = 'Manage Satker';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Satuan Kerja (Unit)')->schema([
                TextInput::make('kode_satker')
                    ->label('Kode Satker')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(20)
                    ->placeholder('UPT-IJK'),
                TextInput::make('nama_satker')
                    ->label('Nama Satker / Unit')
                    ->required()
                    ->maxLength(120)
                    ->placeholder('UPT Infrastruktur dan Jaringan Komputer'),
                Select::make('jenis_satker')
                    ->label('Jenis Satker')
                    ->options(Satker::JENIS_OPTIONS)
                    ->default('UPT')
                    ->required()
                    ->native(false),
                Toggle::make('is_active')
                    ->label('Satker Aktif')
                    ->default(true),
                Textarea::make('deskripsi')
                    ->label('Deskripsi / Tugas Pokok')
                    ->rows(3)
                    ->columnSpanFull(),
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
                Tables\Columns\TextColumn::make('kode_satker')
                    ->label('Kode')
                    ->badge()
                    ->color('primary')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('nama_satker')
                    ->label('Nama Satker / Unit')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('jenis_satker')
                    ->label('Jenis')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Pimpinan' => 'danger',
                        'Biro' => 'warning',
                        'UPT' => 'info',
                        'Fakultas' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('user_role_satkers_count')
                    ->label('Penugasan')
                    ->counts('userRoleSatkers')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('assets_count')
                    ->label('Aset')
                    ->counts('assets')
                    ->badge()
                    ->color('info'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('jenis_satker')
                    ->label('Jenis Satker')
                    ->options(Satker::JENIS_OPTIONS),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSatkers::route('/'),
            'create' => Pages\CreateSatker::route('/create'),
            'edit' => Pages\EditSatker::route('/{record}/edit'),
        ];
    }
}
