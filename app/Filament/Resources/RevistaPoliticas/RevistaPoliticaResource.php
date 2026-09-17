<?php

namespace App\Filament\Resources\RevistaPoliticas;

use App\Filament\Forms\EditorialStatusSelect;
use App\Filament\Resources\RevistaPoliticas\Pages\CreateRevistaPolitica;
use App\Filament\Resources\RevistaPoliticas\Pages\EditRevistaPolitica;
use App\Filament\Resources\RevistaPoliticas\Pages\ListRevistaPoliticas;
use App\Filament\Tables\EditorialStatusColumn;
use App\Models\Revista;
use App\Models\RevistaPolitica;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RevistaPoliticaResource extends Resource
{
    protected static ?string $model = RevistaPolitica::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-scale';

    protected static string|\UnitEnum|null $navigationGroup = 'Revista Derecho y Cultura';

    // 8 lo ocupaba «Contactos», y con el orden repetido Filament desempata por
    // orden alfabético: la entrada nueva aparecía en un sitio arbitrario del
    // menú. Va al final del grupo, detrás de los envíos.
    protected static ?int $navigationSort = 10;

    protected static ?string $modelLabel = 'política editorial';

    protected static ?string $pluralModelLabel = 'Políticas editoriales';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('revista_id')->relationship('revista', 'nombre')
                ->default(fn () => Revista::query()->value('id'))->required()->preload(),
            Select::make('grupo')
                ->label('Grupo')
                ->options(RevistaPolitica::GRUPOS)
                ->default('proceso')
                ->required()
                ->helperText('Ordena la página índice. Son las preguntas del lector, no el organigrama del comité.'),
            TextInput::make('titulo')->label('Título')->required()->columnSpanFull(),
            TextInput::make('slug')->required()->unique(ignoreRecord: true)->columnSpanFull()
                ->helperText('Forma parte de la dirección pública. Cambiarlo rompe los enlaces ya compartidos.'),
            Textarea::make('resumen')->columnSpanFull()
                ->helperText('Una línea. Es lo que se lee en la página índice, debajo del título.'),
            // Exigido solo al publicar: el comando deja las dieciséis en
            // borrador sin texto, y esos borradores tienen que poder guardarse.
            RichEditor::make('contenido')->label('Texto de la política')->columnSpanFull()
                ->required(fn (Get $get): bool => $get('estado_editorial') === 'published')
                ->helperText('Hace falta para publicar. Una política publicada sin texto cuenta como sección incumplida ante un evaluador de indexación.'),
            TextInput::make('orden')->numeric()->default(0),
            EditorialStatusSelect::make(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('titulo')->label('Título')->searchable()->wrap(),
            TextColumn::make('grupo')->formatStateUsing(fn (string $state): string => RevistaPolitica::GRUPOS[$state] ?? $state)->badge()->sortable(),
            TextColumn::make('orden')->sortable(),
            EditorialStatusColumn::make(),
        ])->defaultSort('grupo')->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRevistaPoliticas::route('/'),
            'create' => CreateRevistaPolitica::route('/create'),
            'edit' => EditRevistaPolitica::route('/{record}/edit'),
        ];
    }
}
