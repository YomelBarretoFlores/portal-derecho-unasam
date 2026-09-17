<?php

namespace App\Filament\Resources\Autores\RelationManagers;

use App\Filament\Resources\RevistaEnvios\RevistaEnvioResource;
use App\Models\RevistaEnvio;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Lo que ha enviado esta persona.
 *
 * Faltaba, y era la mitad que se echaba en falta: el envío ya podía decir de
 * qué cuenta vino, pero la cuenta no sabía decir qué había mandado. Un editor
 * que recibe una consulta por teléfono —«soy fulano, ¿cómo va lo mío?»— tenía
 * que buscar envío por envío.
 *
 * Es de solo consulta: los manuscritos llegan por el portal y se gestionan en
 * su propia pantalla, a la que se llega desde aquí.
 */
class EnviosRelationManager extends RelationManager
{
    protected static string $relationship = 'envios';

    protected static ?string $title = 'Manuscritos enviados';

    protected static ?string $modelLabel = 'envío';

    protected static ?string $pluralModelLabel = 'envíos';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-inbox-arrow-down';

    public function form(Schema $schema): Schema
    {
        // Sin formulario: aquí no se crea ni se edita nada.
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo_seguimiento')->label('Código')->searchable()->copyable(),
                TextColumn::make('titulo')->label('Título')->limit(45)->wrap()->searchable(),
                TextColumn::make('estado')->badge()
                    ->formatStateUsing(fn (string $state): string => RevistaEnvio::ESTADOS[$state] ?? $state),
                TextColumn::make('created_at')->label('Enviado')->dateTime('d/m/Y')->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('gestionar')
                    ->label('Gestionar')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (RevistaEnvio $record): string => RevistaEnvioResource::getUrl('edit', ['record' => $record])),
            ])
            ->emptyStateHeading('Esta cuenta todavía no ha enviado nada');
    }
}
