<?php

namespace App\Filament\Resources\Autores;

use App\Filament\Resources\Autores\Pages\ListAutores;
use App\Filament\Resources\Autores\Pages\ViewAutor;
use App\Filament\Resources\Autores\RelationManagers\EnviosRelationManager;
use App\Models\Autor;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Las cuentas de quienes envían manuscritos.
 *
 * Es un recurso de consulta, no de edición: no hay formulario ni página de
 * edición a propósito. Los datos de una cuenta los declara su dueño, y son los
 * que quedan copiados en cada envío; si un editor pudiera cambiarlos estaría
 * reescribiendo una declaración ajena. Lo explica entero AutorPolicy.
 *
 * Tampoco se crean cuentas desde aquí: nacen en el portal, con su verificación
 * de correo. Una cuenta creada a mano no tendría contraseña que su dueño
 * conozca ni dirección confirmada.
 */
class AutorResource extends Resource
{
    protected static ?string $model = Autor::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-identification';

    protected static string|UnitEnum|null $navigationGroup = 'Revista Derecho y Cultura';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'autor';

    protected static ?string $pluralModelLabel = 'Autores registrados';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cuenta')->columns(2)->schema([
                TextEntry::make('nombres'),
                TextEntry::make('apellidos')->placeholder('Cuenta anterior a la separación'),
                TextEntry::make('email')->label('Correo institucional')->copyable()->columnSpanFull(),
                TextEntry::make('email_verified_at')->label('Correo confirmado')
                    ->dateTime('d/m/Y H:i')->placeholder('Sin confirmar'),
                TextEntry::make('created_at')->label('Registrado')->dateTime('d/m/Y H:i'),
            ]),
            Section::make('Datos declarados')->columns(2)->schema([
                TextEntry::make('documento_enmascarado')->label('DNI o pasaporte'),
                TextEntry::make('whatsapp_enmascarado')->label('WhatsApp'),
                TextEntry::make('afiliacion')->label('Afiliación institucional'),
                TextEntry::make('orcid')->placeholder('No indicado'),
                TextEntry::make('ciudad'),
                TextEntry::make('pais')->label('País'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            // Reunido para leerlo, pero buscado y ordenado por las columnas
            // reales: «nombre_completo» es un accesor y la base no lo conoce.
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
            TextColumn::make('email')->label('Correo')->searchable()->copyable(),
            TextColumn::make('afiliacion')->label('Afiliación')->limit(35)->wrap()->searchable(),
            TextColumn::make('pais')->label('País')->searchable(),
            IconColumn::make('email_verified_at')->label('Confirmado')->boolean(),
            TextColumn::make('created_at')->label('Registrado')->dateTime('d/m/Y')->sortable(),
        ])->filters([
            TernaryFilter::make('email_verified_at')
                ->label('Correo confirmado')
                ->nullable()
                ->trueLabel('Solo confirmados')
                ->falseLabel('Solo sin confirmar'),
        ])->defaultSort('created_at', 'desc')
            ->recordActions([
                ViewAction::make(),
                // Solo el superadministrador, y solo por derecho de supresión
                // (Ley 29733). Los envíos no se van con la cuenta.
                DeleteAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [EnviosRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAutores::route('/'),
            'view' => ViewAutor::route('/{record}'),
        ];
    }
}
