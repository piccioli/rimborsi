<?php

namespace App\Filament\Resources;

use App\Enums\RuoloUtente;
use App\Filament\Resources\UserResource\Pages;
use App\Models\Gruppo;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $slug = 'utenti';

    protected static ?string $modelLabel = 'Utente';

    protected static ?string $pluralModelLabel = 'Utenti';

    private static function richiedeGruppo(?string $role): bool
    {
        return in_array($role, [RuoloUtente::Utente->value, RuoloUtente::Responsabile->value], true);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Dati anagrafici')
                    ->schema([
                        Forms\Components\TextInput::make('nome')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('cognome')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('email')
                            ->email()
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\TextInput::make('password')
                            ->password()
                            ->revealable()
                            ->required(fn (?User $record) => $record === null)
                            ->dehydrated(fn (?string $state) => filled($state))
                            ->dehydrateStateUsing(fn (string $state) => Hash::make($state))
                            ->maxLength(255),
                        Forms\Components\TextInput::make('indirizzo')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('cap')
                            ->label('CAP')
                            ->maxLength(10),
                        Forms\Components\TextInput::make('citta')
                            ->label('Città')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('codice_fiscale')
                            ->label('Codice fiscale')
                            ->maxLength(16),
                        Forms\Components\TextInput::make('telefono')
                            ->tel()
                            ->maxLength(255),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Coordinate bancarie')
                    ->schema([
                        Forms\Components\TextInput::make('istituto_bancario')
                            ->label('Istituto bancario')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('iban')
                            ->label('IBAN')
                            ->maxLength(34),
                    ])
                    ->columns(2),
                Forms\Components\Section::make('Ruolo e accesso')
                    ->schema([
                        Forms\Components\Select::make('role')
                            ->label('Ruolo')
                            ->options(RuoloUtente::class)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Forms\Set $set, ?string $state) {
                                if (! self::richiedeGruppo($state)) {
                                    $set('gruppo_id', null);
                                }
                            }),
                        Forms\Components\Select::make('gruppo_id')
                            ->label('Gruppo')
                            ->options(fn () => Gruppo::query()->pluck('nome', 'id'))
                            ->searchable()
                            ->required(fn (Forms\Get $get) => self::richiedeGruppo($get('role')))
                            ->visible(fn (Forms\Get $get) => self::richiedeGruppo($get('role')))
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Forms\Get $get, $state) => self::richiedeGruppo($get('role')) ? $state : null),
                        Forms\Components\Toggle::make('active')
                            ->label('Attivo')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('cognome')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('role')
                    ->label('Ruolo')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('gruppo.nome')
                    ->label('Gruppo')
                    ->placeholder('—')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('active')
                    ->label('Attivo'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creato il')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->label('Ruolo')
                    ->options(RuoloUtente::class),
                Tables\Filters\TernaryFilter::make('active')
                    ->label('Attivo'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
