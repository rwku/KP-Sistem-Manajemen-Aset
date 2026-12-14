<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KaryawanResource\Pages;
use App\Models\Karyawan;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class KaryawanResource extends Resource
{
    protected static ?string $model = Karyawan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationLabel = 'Karyawan';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengguna & Akses';

    protected static ?string $modelLabel = 'Karyawan';

    protected static ?string $pluralModelLabel = 'Data Karyawan';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Profil Karyawan')->schema([
                TextInput::make('nip')
                    ->label('NIP / ID Karyawan')
                    ->unique(ignoreRecord: true)
                    ->maxLength(30)
                    ->placeholder('UNS-0001'),
                TextInput::make('nama')
                    ->label('Nama Lengkap')
                    ->required()
                    ->maxLength(120),
                TextInput::make('jabatan_fungsional')
                    ->label('Jabatan Fungsional / Posisi')
                    ->maxLength(100)
                    ->placeholder('Pranata Komputer / Staf Administrasi'),
                TextInput::make('no_hp')
                    ->label('No. HP / Telepon')
                    ->tel()
                    ->maxLength(25),
                Select::make('user_id')
                    ->label('Akun Pengguna (Opsional)')
                    ->relationship('user', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record): string => "{$record->name} ({$record->username})")
                    ->unique(ignoreRecord: true)
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->helperText('Hubungkan data karyawan dengan akun login sistem'),
                Toggle::make('is_active')
                    ->label('Karyawan Aktif')
                    ->default(true),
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
                Tables\Columns\TextColumn::make('nip')
                    ->label('NIP / ID')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama Karyawan')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('jabatan_fungsional')
                    ->label('Jabatan Fungsional')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('user.username')
                    ->label('Akun Login')
                    ->badge()
                    ->color('info')
                    ->placeholder('Belum terhubung'),
                Tables\Columns\TextColumn::make('no_hp')
                    ->label('No. HP')
                    ->placeholder('—')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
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
            'index' => Pages\ListKaryawans::route('/'),
            'create' => Pages\CreateKaryawan::route('/create'),
            'edit' => Pages\EditKaryawan::route('/{record}/edit'),
        ];
    }
}
