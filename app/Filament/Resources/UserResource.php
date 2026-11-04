<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-users';
    protected static ?string $navigationLabel = 'Pengguna';
    protected static string|\UnitEnum|null $navigationGroup = 'Pengguna & Akses';
    protected static ?string $modelLabel = 'Pengguna';
    protected static ?string $pluralModelLabel = 'Pengguna';
    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Informasi Akun')->schema([
                TextInput::make('name')->label('Nama Lengkap')
                    ->required()->maxLength(100),
                TextInput::make('email')->label('Email')->email()
                    ->required()->unique(ignoreRecord: true)->maxLength(150),
                TextInput::make('password')->label('Password')->password()
                    ->dehydrateStateUsing(fn ($state) => filled($state) ? Hash::make($state) : null)
                    ->dehydrated(fn ($state) => filled($state))
                    ->required(fn (string $context) => $context === 'create')
                    ->minLength(8)
                    ->helperText('Kosongkan jika tidak ingin mengubah password'),
                Select::make('roles')->label('Role / Hak Akses')
                    ->multiple()->relationship('roles', 'name')
                    ->preload()->required(),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama')
                    ->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label('Email')
                    ->searchable()->sortable()->icon('heroicon-m-envelope'),
                Tables\Columns\TextColumn::make('roles.name')->label('Role')
                    ->badge()->color(fn (string $state): string => match ($state) {
                        'Admin'   => 'danger',
                        'Teknisi' => 'warning',
                        'Viewer'  => 'success',
                        default   => 'gray',
                    })->separator(', '),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Bergabung')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('roles')->label('Role')
                    ->relationship('roles', 'name'),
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
            'index'  => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit'   => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
