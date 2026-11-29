<?php

namespace App\Filament\Resources\Docentes\Tables;

use App\Enums\EditorialStatus;
use App\Filament\Actions\PreviewActions;
use App\Filament\Tables\EditorialStatusColumn;
use App\Models\Docente;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Illuminate\Database\Eloquent\Builder;
use Filament\Tables\Table;

class DocentesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                ViewColumn::make('foto')
                    ->label('Foto')
                    ->view('filament.tables.columns.docente-avatar'),
                TextColumn::make('name')
                    ->label('Nombre')
                    ->description(fn (Docente $record): ?string => $record->grado)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('categoria')
                    ->label('Categoría')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('cargo')
                    ->label('Cargo')
                    ->badge()
                    ->color('info')
                    ->placeholder(fn (Docente $record): string => $record->consejo_facultad ? 'Consejo de Facultad' : '—')
                    ->toggleable(),
                EditorialStatusColumn::make(),
                // Deriva de estado_editorial pero gobierna la visibilidad pública:
                // el editor debe poder auditarla, aunque no editarla.
                TextColumn::make('estado_revision')
                    ->label('Revisión')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Docente::ESTADOS_REVISION[$state] ?? '—')
                    ->color(fn (?string $state): string => $state === 'verified' ? 'success' : 'gray')
                    ->toggleable(),
                TextColumn::make('orden')
                    ->label('Orden')
                    ->sortable(),
            ])
            ->defaultSort('orden')
            ->filters([
                SelectFilter::make('estado_editorial')->label('Estado')->options(EditorialStatus::options()),
                // Category is free text ("Docente ordinaria auxiliar"); the
                // filter matches by its root, like the public listing does.
                SelectFilter::make('categoria_clave')
                    ->label('Categoría')
                    ->options(['principal' => 'Principal', 'asociado' => 'Asociado/a', 'auxiliar' => 'Auxiliar'])
                    ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                        ? $query->where('categoria', 'like', '%'.($data['value'] === 'asociado' ? 'asociad' : $data['value']).'%')
                        : $query),
                TernaryFilter::make('autoridad')
                    ->label('Autoridades')
                    ->trueLabel('Solo autoridades')
                    ->falseLabel('Sin cargo')
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('cargo'),
                        false: fn (Builder $query): Builder => $query->whereNull('cargo'),
                    ),
                TernaryFilter::make('consejo_facultad')->label('Consejo de Facultad'),
            ])
            ->recordActions([
                PreviewActions::preview(),
                PreviewActions::published(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
