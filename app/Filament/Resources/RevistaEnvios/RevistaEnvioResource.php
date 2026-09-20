<?php

namespace App\Filament\Resources\RevistaEnvios;

use App\Filament\Resources\RevistaEnvios\Pages\EditRevistaEnvio;
use App\Filament\Resources\RevistaEnvios\Pages\ListRevistaEnvios;
use App\Filament\Resources\RevistaEnvios\RelationManagers\EventosRelationManager;
use App\Filament\Resources\RevistaEnvios\RelationManagers\VersionesRelationManager;
use App\Models\RevistaEnvio;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RevistaEnvioResource extends Resource
{
    protected static ?string $model = RevistaEnvio::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static string|\UnitEnum|null $navigationGroup = 'Revista Derecho y Cultura';

    protected static ?int $navigationSort = 9;

    protected static ?string $modelLabel = 'envío';

    protected static ?string $pluralModelLabel = 'Envíos de manuscritos';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $pending = RevistaEnvio::query()
            ->whereIn('estado', ['recibido', 'correccion_recibida'])
            ->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Envíos que requieren atención editorial';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            /*
             * El estado ya no se edita aquí.
             *
             * Era un desplegable con los nueve estados: se movía sin dejar
             * rastro de quién lo movió ni por qué, permitía saltos imposibles
             * —publicar un manuscrito rechazado— y no le decía nada al autor.
             * Ahora se mueve con las decisiones explícitas de la cabecera
             * («Observar», «Aceptar», «Rechazar»…), que piden la nota para el
             * autor y escriben el historial en la misma operación.
             *
             * Se queda a la vista, apagado, porque el editor necesita saber en
             * qué estado está antes de decidir.
             */
            Section::make('Seguimiento editorial')->columns(2)->schema([
                TextInput::make('codigo_seguimiento')->disabled()->dehydrated(false),
                TextInput::make('estado')->label('Estado actual')->disabled()->dehydrated(false)
                    ->formatStateUsing(fn (?string $state): string => RevistaEnvio::ESTADOS[$state] ?? (string) $state)
                    ->helperText('Se cambia con los botones de decisión de arriba, que dejan constancia en el historial.'),
                Textarea::make('observaciones_internas')->label('Observaciones internas')->columnSpanFull()
                    ->helperText('Notas de trabajo del equipo. No se le muestran al autor en ningún momento.'),
            ]),
            /*
             * La cuenta desde la que se envió, separada de lo declarado.
             *
             * Son dos cosas distintas y conviene que se vean así: abajo está lo
             * que el autor declaró el día del envío —congelado, es la
             * evidencia— y aquí la cuenta que lo mandó, que puede haber
             * cambiado de datos desde entonces. Sin esta sección el panel no
             * sabía responder «¿quién mandó esto?»: la relación existía en la
             * base y no se veía en ninguna pantalla.
             */
            Section::make('Cuenta que lo envió')->columns(2)->schema([
                TextInput::make('autor.nombre_completo')->label('Cuenta')->disabled()->dehydrated(false)
                    ->placeholder('Envío anterior a las cuentas'),
                TextInput::make('autor.email')->label('Correo de la cuenta')->disabled()->dehydrated(false)
                    ->placeholder('—')
                    ->helperText('Si no coincide con el correo declarado, el autor cambió el de su cuenta después de enviar.'),
            ]),
            // Todas las etiquetas escritas a mano, aunque parezcan obvias:
            // Filament las deduce del nombre de la columna y las columnas no
            // llevan tildes, así que sin esto el panel decía «Pais»,
            // «Afiliacion», «Orcid» y «Tipo contribucion».
            Section::make('Autor y contacto')->columns(2)->schema([
                TextInput::make('nombres')->disabled()->dehydrated(false),
                TextInput::make('apellidos')->disabled()->dehydrated(false)
                    ->placeholder('Envío anterior a la separación de nombre y apellidos'),
                TextInput::make('email_institucional')->label('Correo institucional')->disabled()->dehydrated(false),
                TextInput::make('documento_identidad')->label('DNI o pasaporte')->disabled()->dehydrated(false),
                TextInput::make('whatsapp')->disabled()->dehydrated(false),
                TextInput::make('afiliacion')->label('Afiliación')->disabled()->dehydrated(false),
                TextInput::make('orcid')->label('ORCID')->disabled()->dehydrated(false),
                TextInput::make('ciudad')->disabled()->dehydrated(false),
                TextInput::make('pais')->label('País')->disabled()->dehydrated(false),
            ]),
            Section::make('Manuscrito')->columns(2)->schema([
                TextInput::make('titulo')->label('Título')->disabled()->dehydrated(false)->columnSpanFull(),
                TextInput::make('tipo_contribucion')->label('Tipo de contribución')->disabled()->dehydrated(false),
                TextInput::make('lineaInvestigacion.nombre')->label('Línea de investigación')->disabled()->dehydrated(false),
                Textarea::make('resumen')->disabled()->dehydrated(false)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('codigo_seguimiento')->label('Código')->searchable()->copyable(),
            // Se enseña el nombre reunido, pero se busca y se ordena por las
            // columnas reales: «nombre_completo» es un accesor y la base de
            // datos no sabe nada de él.
            // Misma ordenación que en AutorResource, y por el mismo motivo.
            TextColumn::make('nombre_completo')->label('Autor')
                ->searchable(['nombres', 'apellidos'])
                ->sortable(query: function (Builder $query, string $direction): Builder {
                    /*
                     * Se ordena por apellido, con el nombre de pila como
                     * respaldo cuando no hay apellidos.
                     *
                     * Un «sortable(['nombres','apellidos'])» a secas dejaba a
                     * las filas sin apellidos amontonadas en un extremo, y en
                     * un extremo distinto según el motor: PostgreSQL pone los
                     * nulos al final y SQLite al principio, así que el panel
                     * se comportaba de una manera en producción y de otra en
                     * la suite. Con coalesce, quien solo tiene un nombre se
                     * ordena por ese nombre, que es donde uno lo buscaría.
                     */
                    $sentido = $direction === 'desc' ? 'desc' : 'asc';

                    return $query
                        ->orderByRaw("coalesce(apellidos, nombres) {$sentido}")
                        ->orderBy('nombres', $sentido);
                }),
            // Las columnas de búsqueda de una columna de relación van RELATIVAS
            // a la relación: «nombres», no «autor.nombres». Filament las pasa
            // tal cual a whereRelation('autor', …), y el punto que sobrara lo
            // tomaría por una ruta JSON —«autor->>'nombres'» dentro de la
            // subconsulta de autores, donde no existe ninguna columna «autor»—,
            // con un error 500 en cada pulsación del buscador.
            TextColumn::make('autor.nombre_completo')->label('Cuenta')
                ->searchable(['nombres', 'apellidos'])
                ->placeholder('Sin cuenta')
                ->description(fn (RevistaEnvio $record): ?string => $record->autor?->email),
            TextColumn::make('email_institucional')->label('Correo')->searchable(),
            TextColumn::make('documento_enmascarado')->label('Documento'),
            TextColumn::make('whatsapp_enmascarado')->label('WhatsApp'),
            TextColumn::make('titulo')->limit(45)->wrap(),
            TextColumn::make('estado')->badge()->formatStateUsing(fn (string $state): string => RevistaEnvio::ESTADOS[$state] ?? $state),
            TextColumn::make('created_at')->label('Recibido')->dateTime('d/m/Y H:i')->sortable(),
        ])->filters([SelectFilter::make('estado')->options(RevistaEnvio::ESTADOS)])
            ->defaultSort('created_at', 'desc')
            ->recordActions([
                Action::make('correo')->label('Responder')->icon('heroicon-o-envelope')
                    ->url(fn (RevistaEnvio $record): string => 'mailto:'.$record->email_institucional.'?subject='.rawurlencode('Revista Derecho y Cultura · '.$record->codigo_seguimiento).'&body='.rawurlencode("Estimado/a {$record->nombre_completo}:\n\nRespecto de su envío {$record->codigo_seguimiento}:\n\n")),
                EditAction::make()->label('Gestionar'),
            ]);
    }

    public static function getRelations(): array
    {
        return [EventosRelationManager::class, VersionesRelationManager::class];
    }

    public static function getPages(): array
    {
        return ['index' => ListRevistaEnvios::route('/'), 'edit' => EditRevistaEnvio::route('/{record}/edit')];
    }
}
