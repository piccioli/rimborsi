<?php

namespace App\Filament\Resources;

use App\Enums\TipoGruppo;
use App\Filament\Resources\GruppoResource\Pages;
use App\Models\Gruppo;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class GruppoResource extends Resource
{
    protected static ?string $model = Gruppo::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $slug = 'gruppi';

    protected static ?string $modelLabel = 'Gruppo';

    protected static ?string $pluralModelLabel = 'Gruppi';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nome')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('tipo')
                    ->options(TipoGruppo::class)
                    ->required(),
                Forms\Components\TextInput::make('codice_cai')
                    ->label('Codice CAI')
                    ->maxLength(255),
                Forms\Components\TextInput::make('regione')
                    ->maxLength(255),
                Forms\Components\TextInput::make('provincia')
                    ->maxLength(255),
                Forms\Components\Select::make('gruppo_padre_id')
                    ->label('Gruppo padre')
                    ->relationship('padre', 'nome')
                    ->searchable()
                    ->preload(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nome')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tipo')
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('regione')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('padre.nome')
                    ->label('Gruppo padre')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Creato il')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('tipo')
                    ->options(TipoGruppo::class),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageGruppos::route('/'),
        ];
    }
}
