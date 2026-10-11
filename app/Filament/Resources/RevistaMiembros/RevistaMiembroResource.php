<?php

namespace App\Filament\Resources\RevistaMiembros;

use App\Filament\Forms\UrlDeRespaldo;
use App\Filament\Resources\RevistaMiembros\Pages\CreateRevistaMiembro;
use App\Filament\Resources\RevistaMiembros\Pages\EditRevistaMiembro;
use App\Filament\Resources\RevistaMiembros\Pages\ListRevistaMiembros;
use App\Models\Revista;
use App\Models\RevistaMiembro;
use App\Support\Paises;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class RevistaMiembroResource extends Resource
{
    protected static ?string $model = RevistaMiembro::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-user-group';

    protected static string|\UnitEnum|null $navigationGroup = 'Revista Derecho y Cultura';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'integrante';

    protected static ?string $pluralModelLabel = 'Equipo editorial';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Integrante del equipo editorial')
                ->columns(2)
                ->schema([
                    Select::make('revista_id')->label('Revista')
                        ->relationship('revista', 'nombre')->default(fn () => Revista::query()->value('id'))->required()->preload(),
                    Select::make('grupo')->label('Función editorial')
                        ->options(RevistaMiembro::GRUPOS)->required(),
                    TextInput::make('grado')->placeholder('Dra., Dr., PhD., Mag., Est.'),
                    TextInput::make('nombre')->required()->maxLength(255),
                    TextInput::make('afiliacion')->label('Afiliación institucional')->columnSpanFull(),
                    /*
                     * Lista, no texto libre: en los datos del comité ya había
                     * países escritos en inglés. Ver App\Support\Paises.
                     *
                     * «getOptionLabelUsing» es un seguro, no un arreglo: el
                     * closure de options() ya recibe el estado correcto y un
                     * país anterior al catálogo se guarda bien sin él —está
                     * comprobado—. Pero eso depende de que Filament reevalúe
                     * el closure en los tres momentos justos, uno de ellos al
                     * VALIDAR, porque genera solo una regla «in:» a partir de
                     * las opciones. Con esta línea esa regla no llega a
                     * existir, y deja de depender de un detalle interno.
                     *
                     * «optionsLimit» sí hace falta: el valor por omisión es 50,
                     * y el desplegable enseñaría 50 de más de doscientos países
                     * hasta que alguien se pusiera a teclear.
                     *
                     * «mixed $state» y no «?string»: el cast de Filament
                     * convierte a entero cualquier valor de solo dígitos, así
                     * que un tipado estricto sería un error en cuanto alguien
                     * añadiera declare(strict_types=1) a este fichero.
                     */
                    Select::make('pais')->label('País')->searchable()
                        ->options(fn (mixed $state): array => Paises::paraSelect(
                            is_string($state) ? $state : null,
                        ))
                        ->getOptionLabelUsing(fn (?string $value): ?string => $value)
                        ->optionsLimit(250),
                    /*
                     * El retrato. El primer lote salió de los dos documentos
                     * de Word que mandó la dirección de la revista —«revista:
                     * importar-fotos-del-comite»— y vive en el repositorio;
                     * lo que se suba aquí manda sobre aquello, como con el
                     * logo. Quien no tenga ninguno sigue saliendo con sus
                     * iniciales en la página pública.
                     */
                    SpatieMediaLibraryFileUpload::make('foto')
                        ->label('Retrato')->collection('foto')->image()
                        ->imageEditor()->maxSize(config('media.max_image_kb'))
                        ->disabled(fn (): bool => ! config('media.uploads_enabled'))
                        ->helperText(fn (): string => UrlDeRespaldo::textoDeCarga(
                            'Se recorta en círculo, así que conviene una foto de frente y centrada.',
                        ))
                        ->columnSpanFull(),
                    TextInput::make('orden')->numeric()->default(0)->minValue(0),
                    TextInput::make('orcid')->label('ORCID')->placeholder('0000-0000-0000-0000'),
                    TextInput::make('email')->label('Correo institucional')->email(),
                    Toggle::make('activo')->label('Visible públicamente')->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                SpatieMediaLibraryImageColumn::make('foto')->label('Retrato')
                    ->collection('foto')->circular()
                    // Lo que trae el repositorio cuando no hay nada subido: si
                    // no, la columna saldría vacía para veintisiete personas
                    // que sí tienen retrato en el sitio público.
                    ->defaultImageUrl(fn (RevistaMiembro $registro): ?string => $registro->foto_url ?: null),
                TextColumn::make('grupo')->label('Función')
                    ->formatStateUsing(fn (string $state): string => RevistaMiembro::GRUPOS[$state] ?? $state)
                    ->badge(),
                TextColumn::make('grado')->label('Grado'),
                TextColumn::make('nombre')->searchable()->sortable(),
                TextColumn::make('afiliacion')->label('Afiliación')->searchable()->wrap(),
                TextColumn::make('pais')->label('País'),
                TextColumn::make('orden')->sortable(),
                IconColumn::make('activo')->boolean(),
            ])
            ->filters([
                SelectFilter::make('grupo')->label('Función')->options(RevistaMiembro::GRUPOS),
            ])
            ->defaultSort('orden')
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->toolbarActions([BulkActionGroup::make([DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRevistaMiembros::route('/'),
            'create' => CreateRevistaMiembro::route('/create'),
            'edit' => EditRevistaMiembro::route('/{record}/edit'),
        ];
    }
}
