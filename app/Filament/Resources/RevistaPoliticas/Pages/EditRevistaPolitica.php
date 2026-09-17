<?php

namespace App\Filament\Resources\RevistaPoliticas\Pages;

use App\Filament\Resources\RevistaPoliticas\RevistaPoliticaResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRevistaPolitica extends EditRecord
{
    protected static string $resource = RevistaPoliticaResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
