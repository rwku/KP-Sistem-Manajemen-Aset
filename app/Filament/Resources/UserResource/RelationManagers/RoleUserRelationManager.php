<?php

namespace App\Filament\Resources\UserResource\RelationManagers;

use App\Models\Role;
use App\Models\Satker;
use App\Models\UserRoleSatker;
use App\Support\PermissionCatalog;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class RoleUserRelationManager extends RelationManager
{
    protected static string $relationship = 'userRoleSatkers';

    protected static ?string $title = 'Role User (Penugasan Jabatan & Satker)';

    protected static ?string $modelLabel = 'Penugasan Role & Satker';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('role_id')
                ->label('Role / Jabatan')
                ->relationship('role', 'name')
                ->getOptionLabelFromRecordUsing(fn (Role $record): string => "{$record->name} ({$record->scope_label})")
                ->searchable()
                ->preload()
                ->required(),
            Select::make('satker_id')
                ->label('Satker / Unit Kerja')
                ->relationship('satker', 'nama_satker', fn ($query) => $query->where('is_active', true))
                ->getOptionLabelFromRecordUsing(fn (Satker $record): string => $record->label_lengkap)
                ->searchable()
                ->preload()
                ->required(),
            Toggle::make('is_active')
                ->label('Penugasan Aktif')
                ->default(true)
                ->columnSpanFull(),
            Section::make('Penyesuaian Perilaku Khusus Unit (Opsional)')
                ->description('Gunakan jika penugasan di satker ini membutuhkan tambahan atau pencabutan izin khusus di luar bawaan role.')
                ->collapsed()
                ->schema([
                    Select::make('custom_permissions.allow')
                        ->label('Tambah Izin Khusus (Allow)')
                        ->options(PermissionCatalog::all())
                        ->multiple()
                        ->searchable()
                        ->helperText('Izin tambahan yang diberikan khusus untuk penugasan satker ini'),
                    Select::make('custom_permissions.deny')
                        ->label('Cabut Izin Bawaan (Deny)')
                        ->options(PermissionCatalog::all())
                        ->multiple()
                        ->searchable()
                        ->helperText('Izin bawaan role yang dicabut khusus untuk penugasan satker ini'),
                ])
                ->columns(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('role.name')
                    ->label('Role / Jabatan')
                    ->badge()
                    ->color('primary')
                    ->sortable(),
                Tables\Columns\TextColumn::make('satker.kode_satker')
                    ->label('Kode Satker')
                    ->badge()
                    ->color('info')
                    ->sortable(),
                Tables\Columns\TextColumn::make('satker.nama_satker')
                    ->label('Nama Satker / Unit')
                    ->searchable(),
                Tables\Columns\TextColumn::make('role.scope_label')
                    ->label('Cakupan Data')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('override_summary')
                    ->label('Perilaku Khusus')
                    ->state(function (UserRoleSatker $record): string {
                        $allow = count((array) ($record->custom_permissions['allow'] ?? []));
                        $deny = count((array) ($record->custom_permissions['deny'] ?? []));
                        if ($allow === 0 && $deny === 0) {
                            return 'Standar Role';
                        }

                        return "+{$allow} izin / -{$deny} dicabut";
                    })
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Standar Role' ? 'gray' : 'warning'),
                Tables\Columns\IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()->label('Tambah Penugasan'),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
