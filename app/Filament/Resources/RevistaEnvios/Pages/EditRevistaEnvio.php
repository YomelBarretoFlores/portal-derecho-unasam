<?php

namespace App\Filament\Resources\RevistaEnvios\Pages;

use App\Filament\Resources\RevistaEnvios\RevistaEnvioResource;
use App\Models\RevistaEnvio;
use App\Services\BitacoraDeEnvios;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditRevistaEnvio extends EditRecord
{
    protected static string $resource = RevistaEnvioResource::class;

    /**
     * Filament rellena el formulario desde attributesToArray(), que respeta el
     * $hidden del modelo. Como RevistaEnvio oculta el documento y el WhatsApp
     * —para que no se filtren en notificaciones ni serializaciones—, esos campos
     * se renderizaban vacíos y el equipo editorial no tenía dónde consultar los
     * datos de contacto que el propio formulario público exige como obligatorios.
     *
     * Lo mismo ocurría con la línea de investigación, que viene de una relación,
     * y con el tipo de contribución, que mostraba la clave interna en lugar de su
     * etiqueta. Todos estos campos son de solo lectura (dehydrated(false)), así
     * que rellenarlos aquí no altera nada al guardar.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['documento_identidad'] = $this->record->documento_identidad;
        $data['whatsapp'] = $this->record->whatsapp;
        $data['lineaInvestigacion']['nombre'] = $this->record->lineaInvestigacion?->nombre;
        // Igual que la línea de investigación: viene de una relación, así que
        // attributesToArray() no lo trae y hay que ponerlo a mano.
        $data['autor']['nombre_completo'] = $this->record->autor?->nombre_completo;
        $data['autor']['email'] = $this->record->autor?->email;
        $data['tipo_contribucion'] = RevistaEnvio::TIPOS[$this->record->tipo_contribucion]
            ?? $this->record->tipo_contribucion;

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            ...$this->decisionesEditoriales(),
            $this->correccionExcepcional(),
            ActionGroup::make($this->descargas())
                ->label('Archivos')
                ->icon('heroicon-o-arrow-down-tray')
                ->button(),
            Action::make('correo')->label('Responder por correo')->icon('heroicon-o-envelope')->color('gray')
                ->url(fn (): string => 'mailto:'.$this->record->email_institucional
                    .'?subject='.rawurlencode('Revista Derecho y Cultura · '.$this->record->codigo_seguimiento)
                    .'&body='.rawurlencode("Estimado/a {$this->record->nombre_completo}:\n\nRespecto de su envío {$this->record->codigo_seguimiento}:\n\n")),
        ];
    }

    /**
     * Un botón por cada decisión que cabe desde el estado actual.
     *
     * Se dibujan desde RevistaEnvio::ACCIONES_EDITORIALES, así que el panel no
     * puede ofrecer una decisión que el servicio vaya a rechazar: las dos cosas
     * leen la misma tabla. Y no aparece «Publicar» sobre un manuscrito
     * rechazado, que con el desplegable de antes era un clic.
     *
     * @return array<int, Action>
     */
    private function decisionesEditoriales(): array
    {
        $acciones = [];

        foreach (RevistaEnvio::accionesDesde($this->record->estado) as $clave => $definicion) {
            $obligatoria = $definicion['nota_publica'] === 'obligatoria';

            $acciones[] = Action::make($clave)
                ->label($definicion['etiqueta'])
                ->icon($definicion['icono'])
                ->color($definicion['color'])
                ->modalHeading($definicion['etiqueta'])
                ->modalDescription($obligatoria
                    ? 'Lo que escribas en la nota al autor se le mostrará en su expediente. Explica el motivo con claridad.'
                    : 'Puedes añadir una nota para el autor. Quedará en su expediente junto a la fecha y tu nombre.')
                ->modalSubmitActionLabel('Registrar')
                ->schema([
                    Textarea::make('nota_publica')
                        ->label('Nota para el autor')
                        ->helperText('La lee quien envió el manuscrito.')
                        ->required($obligatoria)
                        ->rows(4)
                        ->maxLength(2000),
                    Textarea::make('nota_interna')
                        ->label('Nota interna (opcional)')
                        ->helperText('Solo para el equipo editorial. El autor no la ve nunca.')
                        ->rows(3)
                        ->maxLength(2000),
                    /*
                     * Cuándo ocurrió, que no siempre es cuándo se anota.
                     *
                     * Un dictamen llega por correo el jueves y se registra el
                     * lunes: el expediente del autor debe decir el jueves. La
                     * tabla tenía la columna desde el principio y no había
                     * forma de rellenarla, así que las dos fechas eran siempre
                     * la misma y la mitad de la idea estaba muerta.
                     */
                    DateTimePicker::make('ocurrido_en')
                        ->label('¿Cuándo ocurrió?')
                        ->helperText('Déjalo como está si ocurre ahora. Cámbialo si estás anotando algo de días atrás.')
                        ->default(now())
                        ->maxDate(now())
                        ->seconds(false)
                        ->required(),
                ])
                ->action(function (array $data) use ($clave, $definicion): void {
                    app(BitacoraDeEnvios::class)->aplicar(
                        $this->record,
                        $clave,
                        $data['nota_publica'] ?? null,
                        $data['nota_interna'] ?? null,
                        ocurridoEn: $data['ocurrido_en'] ?? null,
                    );

                    $this->refrescarLaPantalla();

                    Notification::make()
                        ->title($definicion['etiqueta'].': registrado')
                        ->body('Queda anotado en el historial del manuscrito.')
                        ->success()
                        ->send();
                });
        }

        return $acciones;
    }

    /**
     * La salida de emergencia, y solo para el superadministrador.
     *
     * Quitar del todo la posibilidad de tocar el estado dejaría un error
     * tipográfico sin más arreglo que entrar en la base de datos. Pero no es una
     * decisión editorial: pide motivo, no se le enseña al autor, y deja su
     * propia huella en el historial para que se vea que hubo una enmienda.
     */
    private function correccionExcepcional(): Action
    {
        return Action::make('corregir_estado')
            ->label('Corregir estado')
            ->icon('heroicon-o-wrench-screwdriver')
            ->color('gray')
            ->visible(fn (): bool => auth('web')->user()?->isSuperAdmin() === true)
            ->modalHeading('Corregir el estado a mano')
            ->modalDescription('Solo para enmendar un error. No se le muestra al autor, pero queda registrado en el historial.')
            ->schema([
                Select::make('estado')
                    ->label('Estado correcto')
                    ->options(RevistaEnvio::ESTADOS)
                    ->default(fn (): string => $this->record->estado)
                    ->required(),
                Textarea::make('motivo')
                    ->label('Motivo de la corrección')
                    ->helperText('Queda en el historial, visible solo para el equipo.')
                    ->required()
                    ->rows(3)
                    ->maxLength(2000),
            ])
            ->action(function (array $data): void {
                app(BitacoraDeEnvios::class)->corregirEstado($this->record, $data['estado'], $data['motivo']);

                $this->refrescarLaPantalla();

                Notification::make()->title('Estado corregido')->success()->send();
            });
    }

    /**
     * Deja la pantalla entera coherente con el estado nuevo.
     *
     * Hacen falta las tres cosas, y faltaban dos:
     *
     * 1. El registro y el formulario, para que el «Estado actual» de la ficha
     *    diga la verdad.
     * 2. **Los botones de cabecera**, que Filament construye una sola vez al
     *    arrancar el componente. Sin rehacerlos, tras «Aceptar» seguían viéndose
     *    «Observar» y «Rechazar» y no aparecía «Marcar como publicado»; y
     *    pulsar uno de esos botones caducos lanzaba la excepción del servicio
     *    bajo una clave que no existe en el modal, así que el editor pulsaba y
     *    no pasaba absolutamente nada.
     * 3. **El historial**, que es un componente Livewire aparte y no se entera
     *    de lo que ocurre en este. La línea nueva no aparecía hasta recargar a
     *    mano, justo cuando el editor acaba de escribirla.
     */
    private function refrescarLaPantalla(): void
    {
        $this->record->refresh();
        $this->fillForm();

        $this->cachedHeaderActions = [];
        $this->cacheInteractsWithHeaderActions();

        $this->dispatch('refrescar-historial');
    }

    /** @return array<int, Action> */
    private function descargas(): array
    {
        $descargas = [];

        foreach (['manuscrito' => 'Manuscrito', 'carta' => 'Carta', 'declaracion' => 'Declaración', 'constancia' => 'Constancia'] as $type => $label) {
            $descargas[] = Action::make('descargar_'.$type)->label($label)->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('revista.envios.admin.download', [$this->record, $type]))->openUrlInNewTab();
        }

        foreach ($this->record->versiones as $version) {
            $descargas[] = Action::make('version_'.$version->numero)->label('Corrección '.$version->numero)
                ->icon('heroicon-o-document-arrow-down')
                ->url(fn () => route('revista.envios.admin.version', [$this->record, $version]))->openUrlInNewTab();
        }

        return $descargas;
    }
}
