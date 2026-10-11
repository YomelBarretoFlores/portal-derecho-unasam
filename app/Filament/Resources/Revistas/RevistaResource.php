<?php

namespace App\Filament\Resources\Revistas;

use App\Filament\Actions\PreviewActions;
use App\Filament\Forms\EditorialStatusSelect;
use App\Filament\Forms\UrlDeRespaldo;
use App\Filament\Resources\Revistas\Pages\CreateRevista;
use App\Filament\Resources\Revistas\Pages\EditRevista;
use App\Filament\Resources\Revistas\Pages\ListRevistas;
use App\Filament\Tables\EditorialStatusColumn;
use App\Models\Revista;
use App\Services\RevistaSubmissionService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RevistaResource extends Resource
{
    protected static ?string $model = Revista::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-book-open';

    protected static string|\UnitEnum|null $navigationGroup = 'Revista Derecho y Cultura';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'revista';

    protected static ?string $pluralModelLabel = 'Revista';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identidad y presentación')
                ->columns(2)
                ->schema([
                    TextInput::make('nombre')->label('Nombre oficial')->required()->maxLength(255),
                    TextInput::make('nombre_corto')->label('Nombre corto')->required()->maxLength(255),
                    RichEditor::make('presentacion')->label('Presentación')->columnSpanFull(),
                    RichEditor::make('enfoque_alcance')->label('Enfoque y alcance')->columnSpanFull(),
                    TextInput::make('unidad_responsable')->label('Unidad responsable')->columnSpanFull(),
                    TextInput::make('contacto_email')->label('Correo de contacto')->email(),
                    TextInput::make('issn')->label('ISSN en línea')
                        ->helperText('Déjalo vacío hasta que el registro ISSN haya sido asignado oficialmente.'),
                ]),

            Section::make('Política editorial')
                ->columns(2)
                ->schema([
                    TextInput::make('periodicidad'),
                    TextInput::make('modalidad')->placeholder('Digital'),
                    Select::make('idiomas')->multiple()->options([
                        'es' => 'Español',
                        'en' => 'Inglés',
                    ])->columnSpanFull(),
                    Select::make('tipos_contribucion')->label('Tipos de contribución')->multiple()
                        ->options(Revista::TIPOS_CONTRIBUCION)
                        ->helperText('Se publican en la página de Envíos, encima del formulario.')
                        ->columnSpanFull(),
                    TextInput::make('sistema_arbitraje')->label('Sistema de arbitraje'),
                    TextInput::make('norma_citacion')->label('Norma de citación'),
                    RichEditor::make('normas_publicacion')->label('Normas para autores')->columnSpanFull(),

                    // La ficha rápida que encabeza la página de normas. Estaba
                    // escrita en la plantilla, así que el equipo editorial no
                    // podía cambiar ni el tamaño de página ni el límite del
                    // resumen. El arbitraje, la norma de citación y la
                    // periodicidad NO se escriben aquí: se leen de sus propios
                    // campos y se añaden solas al final de la ficha, para que no
                    // puedan volver a decir una cosa distinta de la cabecera.
                    KeyValue::make('normas_ficha')
                        ->label('Ficha rápida de normas')
                        ->helperText('Aparece como cuadro al inicio de «Normas para autores». El arbitraje, la citación y la periodicidad se añaden automáticamente desde sus campos.')
                        ->keyLabel('Dato')
                        ->valueLabel('Detalle')
                        ->reorderable()
                        ->addActionLabel('Añadir dato')
                        ->columnSpanFull(),
                ]),

            Section::make('Páginas del micrositio')
                ->description('Estos contenidos aparecen en las secciones fijas de la revista.')
                ->schema([
                    RichEditor::make('contenido_sobre')->label('Sobre la revista'),
                    RichEditor::make('contenido_politicas')->label('Políticas editoriales'),
                    RichEditor::make('contenido_indexacion')->label('Indexación'),
                    RichEditor::make('contenido_privacidad')->label('Declaración de privacidad'),
                    RichEditor::make('contenido_preservacion')->label('Preservación digital'),
                    RichEditor::make('introduccion_envios')->label('Introducción de envíos'),
                ]),

            Section::make('Redes sociales oficiales')
                ->columns(2)
                ->schema([
                    TextInput::make('facebook_url')->label('Facebook')->url(),
                    TextInput::make('whatsapp_url')->label('WhatsApp')->url(),
                ]),

            Section::make('Resolución de creación')
                ->columns(2)
                ->schema([
                    TextInput::make('resolucion_numero')->label('Número de resolución'),
                    DatePicker::make('resolucion_fecha')->label('Fecha de resolución'),
                    Textarea::make('resolucion_resumen')->label('Resumen de la resolución')->columnSpanFull(),
                    SpatieMediaLibraryFileUpload::make('resolucion')
                        ->label('PDF de resolución')->collection('resolucion')
                        ->acceptedFileTypes(['application/pdf'])->maxSize(config('media.max_pdf_kb'))
                        ->disabled(fn (): bool => ! config('media.uploads_enabled'))
                        ->helperText(fn (): string => UrlDeRespaldo::textoDeCarga('Documento institucional aprobado. Solo se admite PDF.')),
                    UrlDeRespaldo::archivo('resolucion_url_respaldo', 'URL pública de respaldo de la resolución'),
                ]),

            Section::make('Publicación')
                ->columns(3)
                ->schema([
                    SpatieMediaLibraryFileUpload::make('logo')
                        ->collection('logo')->image()->maxSize(config('media.max_image_kb'))
                        ->disabled(fn (): bool => ! config('media.uploads_enabled'))
                        ->helperText(fn (): string => UrlDeRespaldo::textoDeCarga(
                            'No utilices los escudos institucionales como logo propio de la revista.',
                        )),
                    EditorialStatusSelect::make()->columnSpan(2),
                    UrlDeRespaldo::imagen('logo_url_respaldo', 'URL pública de respaldo del logo'),
                    SpatieMediaLibraryFileUpload::make('fondo_cabecera')
                        ->label('Ilustración de fondo de las cabeceras')
                        ->collection('fondo_cabecera')->image()->maxSize(config('media.max_image_kb'))
                        ->disabled(fn (): bool => ! config('media.uploads_enabled'))
                        ->helperText(fn (): string => UrlDeRespaldo::textoDeCarga(
                            'Imagen apaisada y ancha: se recorta al centro y se pinta muy atenuada detrás del '
                            .'título. Si no subes ninguna se usa la ilustración que ya viene con el portal.',
                        )),
                    Toggle::make('recepcion_abierta')
                        ->label(fn (RevistaSubmissionService $envios): string => $envios->motivosTecnicosPendientes() === []
                            ? 'Recibir manuscritos ahora'
                            : 'Recibir manuscritos ahora — bloqueado por el servidor')
                        ->helperText(fn (RevistaSubmissionService $envios): string => $envios->motivosTecnicosPendientes() === []
                            ? 'Actívelo cuando la convocatoria esté abierta; desactívelo para dejar de recibir trabajos. El formulario público aparece o desaparece al instante.'
                            : 'No se puede abrir todavía: el servidor aún no puede guardar manuscritos de forma segura. '
                              .'Pendiente — '.implode(' ', $envios->motivosTecnicosPendientes()))
                        ->disabled(fn (RevistaSubmissionService $envios): bool => $envios->motivosTecnicosPendientes() !== [])
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('nombre')->searchable(),
            TextColumn::make('resolucion_numero')->label('Resolución'),
            EditorialStatusColumn::make(),
        ])->recordActions([
            PreviewActions::preview(),
            PreviewActions::published(),
            EditAction::make(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRevistas::route('/'),
            'create' => CreateRevista::route('/create'),
            'edit' => EditRevista::route('/{record}/edit'),
        ];
    }
}
