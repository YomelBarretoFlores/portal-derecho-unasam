<?php

namespace App\Filament\Resources\RevistaPoliticas\Pages;

use App\Filament\Resources\RevistaPoliticas\RevistaPoliticaResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRevistaPoliticas extends ListRecords
{
    protected static string $resource = RevistaPoliticaResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
