<?php

namespace App\Filament\Resources\RevistaEnvios\RelationManagers;

use App\Models\RevistaEnvio;
use App\Models\RevistaEnvioEvento;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Livewire\Attributes\On;

/**
 * El historial del manuscrito, tal como quedó escrito.
 *
 * No tiene acciones de crear, editar ni borrar, y no es un descuido: los
 * eventos los escribe BitacoraDeEnvios cuando se toma una decisión, para que
 * mover el estado y dejar constancia sean siempre lo mismo. Una fila añadida a
 * mano sería constancia de una decisión que nadie tomó, y una fila editable
 * dejaría sin valor a todas las demás.
 *
 * La columna «Lo ve el autor» está a la vista a propósito: un editor tiene que
 * poder saber, de un vistazo, qué parte de esto está leyendo la persona que
 * mandó el trabajo.
 */
class EventosRelationManager extends RelationManager
{
    protected static string $relationship = 'eventos';

    protected static ?string $title = 'Historial del manuscrito';

    protected static ?string $modelLabel = 'evento';

    protected static ?string $pluralModelLabel = 'eventos';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-clock';

    /**
     * Se vuelve a dibujar cuando la página de arriba toma una decisión.
     *
     * Un gestor de relaciones es un componente Livewire independiente: no se
     * entera de lo que pasa en la página que lo contiene. Sin este aviso, el
     * editor registraba una decisión y el historial seguía mostrando lo de
     * antes hasta recargar, que es justo el momento en que uno quiere ver que
     * ha quedado escrito.
     *
     * El método está vacío a propósito: basta con que Livewire vuelva a pintar
     * el componente, y al pintarlo la tabla vuelve a consultar.
     */
    #[On('refrescar-historial')]
    public function refrescar(): void {}

    public function form(Schema $schema): Schema
    {
        // Sin formulario: aquí no se crea ni se edita nada.
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('ocurrido_en')->label('Cuándo')->dateTime('d/m/Y H:i')->sortable()
                    // «Anotado el» solo aparece cuando difiere: si el editor
                    // registró en el momento —lo normal— repetir la fecha solo
                    // añadiría ruido. Así la columna «created_at» deja de ser un
                    // dato guardado que nadie ve nunca.
                    ->description(fn (RevistaEnvioEvento $record): ?string => $record->created_at
                        && $record->ocurrido_en->diffInMinutes($record->created_at) > 1
                            ? 'Anotado el '.$record->created_at->translatedFormat('d/m/Y H:i')
                            : null),
                TextColumn::make('tipo')->label('Qué pasó')->badge()
                    ->formatStateUsing(fn (string $state): string => RevistaEnvioEvento::TIPOS[$state] ?? $state),
                TextColumn::make('a_estado')->label('Estado resultante')
                    ->formatStateUsing(fn (?string $state): string => $state === null
                        ? '— (no cambia)'
                        : (RevistaEnvio::ESTADOS[$state] ?? $state)),
                TextColumn::make('actor_para_mostrar')->label('Quién')->placeholder('El sistema'),
                TextColumn::make('nota_publica')->label('Nota al autor')->limit(60)->wrap()->placeholder('—'),
                TextColumn::make('nota_interna')->label('Nota interna')->limit(60)->wrap()->placeholder('—')
                    ->color('gray'),
                IconColumn::make('visible_para_autor')->label('Lo ve el autor')->boolean(),
            ])
            ->defaultSort('ocurrido_en', 'desc')
            ->paginated([25, 50])
            ->emptyStateHeading('Todavía no hay historial')
            ->emptyStateDescription('Cada decisión editorial que tomes sobre este manuscrito se irá anotando aquí.');
    }
}
