<?php

namespace App\Filament\Pages;

use App\Models\Impostazione;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class Impostazioni extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static ?string $navigationLabel = 'Impostazioni';

    protected static ?string $title = 'Impostazioni';

    protected static string $view = 'filament.pages.impostazioni';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill([
            'tariffa_km' => Impostazione::tariffaKm(),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                TextInput::make('tariffa_km')
                    ->label('Tariffa €/km')
                    ->helperText('Usata per calcolare i nuovi rimborsi chilometrici. I rimborsi già chiusi non vengono ricalcolati.')
                    ->numeric()
                    ->required()
                    ->minValue(0.01)
                    ->step(0.01)
                    ->prefix('€'),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Impostazione::set('tariffa_km', (string) $data['tariffa_km']);

        Notification::make()
            ->title('Impostazioni salvate')
            ->success()
            ->send();
    }
}
