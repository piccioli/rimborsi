<?php

namespace App\Filament\Resources\GruppoResource\Pages;

use App\Filament\Resources\GruppoResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageGruppos extends ManageRecords
{
    protected static string $resource = GruppoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
