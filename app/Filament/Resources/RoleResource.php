<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RoleResource\Pages;
use App\Models\Role;
use App\Support\PermissionCatalog;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Spatie\Permission\Models\Permission;

class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Role Manager';

    protected static string|\UnitEnum|null $navigationGroup = 'Pengguna & Akses';

    protected static ?string $modelLabel = 'Role / Jabatan';

    protected static ?string $pluralModelLabel = 'Role Manager';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        $catalog = PermissionCatalog::all();
        $moduleByKey = [];
        foreach (PermissionCatalog::grouped() as $module => $items) {
            foreach (array_keys($items) as $key) {
                $moduleByKey[$key] = $module;
            }
        }

        return $schema->components([
            Section::make('Identitas Role & Jenjang Jabatan')->schema([
                TextInput::make('name')
                    ->label('Nama Role / Jabatan')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(100)
                    ->placeholder('Contoh: Kepala Satker / Staff Keuangan'),
                TextInput::make('kode_role')
                    ->label('Kode Role')
                    ->unique(ignoreRecord: true)
                    ->maxLength(30)
                    ->placeholder('KEPALA_SATKER'),
                Select::make('jenjang')
                    ->label('Jenjang Hierarki')
                    ->options(Role::JENJANG_OPTIONS)
                    ->default(3)
                    ->required()
                    ->native(false),
                Select::make('scope_data')
                    ->label('Cakupan Data Satker')
                    ->options(Role::SCOPE_OPTIONS)
                    ->default(Role::SCOPE_SATKER_SENDIRI)
                    ->required()
                    ->native(false)
                    ->helperText('Pilih "Semua Satker" untuk pimpinan/keuangan lintas unit, atau "Hanya Satker Sendiri" untuk operasional unit.'),
                Hidden::make('guard_name')
                    ->default('web'),
                Textarea::make('deskripsi')
                    ->label('Deskripsi Tugas & Kewenangan')
                    ->rows(2)
                    ->columnSpanFull(),
            ])->columns(2)->columnSpanFull(),

            Section::make('Pengaturan Hak Akses (Permissions)')
                ->description('Centang fitur dan aksi yang diizinkan untuk role/jabatan ini.')
                ->schema([
                    CheckboxList::make('permissions')
                        ->hiddenLabel()
                        ->relationship('permissions', 'name')
                        ->getOptionLabelFromRecordUsing(function (Permission $record) use ($catalog, $moduleByKey): string {
                            $module = $moduleByKey[$record->name] ?? 'Lainnya';
                            $label = $catalog[$record->name] ?? $record->name;

                            return "[{$module}] {$label}";
                        })
                        ->columns(3)
                        ->bulkToggleable()
                        ->searchable()
                        ->columnSpanFull(),
                ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('index')
                    ->label('No.')
                    ->rowIndex(),
                Tables\Columns\TextColumn::make('name')
                    ->label('Nama Role / Jabatan')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold'),
                Tables\Columns\TextColumn::make('kode_role')
                    ->label('Kode')
                    ->badge()
                    ->color('gray')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('jenjang')
                    ->label('Jenjang')
                    ->formatStateUsing(fn (int $state): string => Role::JENJANG_OPTIONS[$state] ?? "Level {$state}")
                    ->badge()
                    ->color(fn (int $state): string => match ($state) {
                        0 => 'danger',
                        1 => 'warning',
                        2 => 'info',
                        3 => 'primary',
                        default => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('scope_data')
                    ->label('Cakupan Data')
                    ->formatStateUsing(fn (string $state): string => Role::SCOPE_OPTIONS[$state] ?? $state)
                    ->badge()
                    ->color(fn (string $state): string => $state === Role::SCOPE_SEMUA_SATKER ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('permissions_count')
                    ->label('Hak Akses')
                    ->counts('permissions')
                    ->suffix(' izin')
                    ->badge()
                    ->color('info'),
                Tables\Columns\TextColumn::make('user_role_satkers_count')
                    ->label('Penugasan')
                    ->counts('userRoleSatkers')
                    ->badge()
                    ->color('gray'),
            ])
            ->defaultSort('jenjang', 'asc')
            ->filters([
                Tables\Filters\SelectFilter::make('scope_data')
                    ->label('Cakupan Data')
                    ->options(Role::SCOPE_OPTIONS),
                Tables\Filters\SelectFilter::make('jenjang')
                    ->label('Jenjang')
                    ->options(Role::JENJANG_OPTIONS),
            ])
            ->actions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoles::route('/'),
            'create' => Pages\CreateRole::route('/create'),
            'edit' => Pages\EditRole::route('/{record}/edit'),
        ];
    }
}
