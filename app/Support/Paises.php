<?php

namespace App\Support;

use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\In;

/**
 * El catálogo de países, y la única forma de escribirlos.
 *
 * El campo era texto libre, y el resultado estaba a la vista en los datos
 * reales: «Peru», «PERÚ» y «Perú» convivían como tres países distintos, y en
 * el comité había miembros con el país en inglés. Para una revista que aspira
 * a indexarse eso no es cosmética —la procedencia de los autores es un dato
 * que se cuenta y se publica—, y una lista corrige el problema de raíz: no se
 * puede teclear mal lo que no se teclea.
 *
 * La lista va en español porque el portal está en español y porque es lo que
 * va a leer quien rellena el formulario. Son los nombres usuales, no los
 * oficiales largos: «Bolivia» y no «Estado Plurinacional de Bolivia».
 */
final class Paises
{
    /**
     * Nombres canónicos, en orden alfabético español.
     *
     * @var array<int, string>
     */
    public const LISTA = [
        'Afganistán', 'Albania', 'Alemania', 'Andorra', 'Angola', 'Antigua y Barbuda',
        'Arabia Saudita', 'Argelia', 'Argentina', 'Armenia', 'Australia', 'Austria',
        'Azerbaiyán', 'Bahamas', 'Bangladés', 'Barbados', 'Baréin', 'Bélgica', 'Belice',
        'Benín', 'Bielorrusia', 'Bolivia', 'Bosnia y Herzegovina', 'Botsuana', 'Brasil',
        'Brunéi', 'Bulgaria', 'Burkina Faso', 'Burundi', 'Bután', 'Cabo Verde', 'Camboya',
        'Camerún', 'Canadá', 'Catar', 'Chad', 'Chequia', 'Chile', 'China', 'Chipre',
        'Colombia', 'Comoras', 'Corea del Norte', 'Corea del Sur', 'Costa de Marfil',
        'Costa Rica', 'Croacia', 'Cuba', 'Dinamarca', 'Dominica', 'Ecuador', 'Egipto',
        'El Salvador', 'Emiratos Árabes Unidos', 'Eritrea', 'Eslovaquia', 'Eslovenia',
        'España', 'Estados Unidos', 'Estonia', 'Esuatini', 'Etiopía', 'Filipinas',
        'Finlandia', 'Fiyi', 'Francia', 'Gabón', 'Gambia', 'Georgia', 'Ghana', 'Granada',
        'Grecia', 'Guatemala', 'Guinea', 'Guinea-Bisáu', 'Guinea Ecuatorial', 'Guyana',
        'Haití', 'Honduras', 'Hungría', 'India', 'Indonesia', 'Irak', 'Irán', 'Irlanda',
        'Islandia', 'Islas Marshall', 'Islas Salomón', 'Israel', 'Italia', 'Jamaica',
        'Japón', 'Jordania', 'Kazajistán', 'Kenia', 'Kirguistán', 'Kiribati', 'Kuwait',
        'Laos', 'Lesoto', 'Letonia', 'Líbano', 'Liberia', 'Libia', 'Liechtenstein',
        'Lituania', 'Luxemburgo', 'Madagascar', 'Malasia', 'Malaui', 'Maldivas', 'Malí',
        'Malta', 'Marruecos', 'Mauricio', 'Mauritania', 'México', 'Micronesia', 'Moldavia',
        'Mónaco', 'Mongolia', 'Montenegro', 'Mozambique', 'Myanmar', 'Namibia', 'Nauru',
        'Nepal', 'Nicaragua', 'Níger', 'Nigeria', 'Noruega', 'Nueva Zelanda', 'Omán',
        'Países Bajos', 'Pakistán', 'Palaos', 'Palestina', 'Panamá', 'Papúa Nueva Guinea',
        'Paraguay', 'Perú', 'Polonia', 'Portugal', 'Reino Unido',
        'República Centroafricana', 'República del Congo',
        'República Democrática del Congo', 'República Dominicana', 'Ruanda', 'Rumanía',
        'Rusia', 'Samoa', 'San Cristóbal y Nieves', 'San Marino',
        'San Vicente y las Granadinas', 'Santa Lucía', 'Santo Tomé y Príncipe', 'Senegal',
        'Serbia', 'Seychelles', 'Sierra Leona', 'Singapur', 'Siria', 'Somalia',
        'Sri Lanka', 'Sudáfrica', 'Sudán', 'Sudán del Sur', 'Suecia', 'Suiza', 'Surinam',
        'Tailandia', 'Tanzania', 'Tayikistán', 'Timor Oriental', 'Togo', 'Tonga',
        'Trinidad y Tobago', 'Túnez', 'Turkmenistán', 'Turquía', 'Tuvalu', 'Ucrania',
        'Uganda', 'Uruguay', 'Uzbekistán', 'Vanuatu', 'Vaticano', 'Venezuela', 'Vietnam',
        'Yemen', 'Yibuti', 'Zambia', 'Zimbabue',
    ];

    /**
     * Los que más se van a elegir, arriba del todo.
     *
     * La revista es de Huaraz y publica sobre todo a la comunidad santiaguina;
     * obligar a bajar hasta la P en una lista de casi doscientas entradas para
     * escribir «Perú» sería un peaje absurdo. El resto sigue en orden.
     *
     * @var array<int, string>
     */
    public const FRECUENTES = ['Perú'];

    /**
     * Lo que se escribía antes y a qué corresponde ahora.
     *
     * Solo hacen falta los casos que la comparación sin tildes ni mayúsculas
     * NO resuelve sola: «PERU» ya casa con «Perú» por esa vía, pero «Peru» en
     * inglés y «Peru» en español son la misma palabra y «Spain» no es ninguna.
     * Esta tabla es para los nombres en otro idioma, que es lo que de hecho
     * hay en los datos del comité.
     *
     * @var array<string, string>
     */
    private const EQUIVALENCIAS = [
        'spain' => 'España', 'united states' => 'Estados Unidos',
        'united states of america' => 'Estados Unidos', 'usa' => 'Estados Unidos',
        'us' => 'Estados Unidos', 'eeuu' => 'Estados Unidos',
        'ee.uu.' => 'Estados Unidos', 'estados unidos de america' => 'Estados Unidos',
        'mexico' => 'México', 'brazil' => 'Brasil', 'germany' => 'Alemania',
        'france' => 'Francia', 'italy' => 'Italia', 'united kingdom' => 'Reino Unido',
        'uk' => 'Reino Unido', 'great britain' => 'Reino Unido',
        'england' => 'Reino Unido', 'inglaterra' => 'Reino Unido',
        'netherlands' => 'Países Bajos', 'holanda' => 'Países Bajos',
        'the netherlands' => 'Países Bajos', 'belgium' => 'Bélgica',
        'switzerland' => 'Suiza', 'austria' => 'Austria', 'portugal' => 'Portugal',
        'greece' => 'Grecia', 'poland' => 'Polonia', 'sweden' => 'Suecia',
        'norway' => 'Noruega', 'denmark' => 'Dinamarca', 'finland' => 'Finlandia',
        'ireland' => 'Irlanda', 'iceland' => 'Islandia', 'czech republic' => 'Chequia',
        'czechia' => 'Chequia', 'croatia' => 'Croacia', 'hungary' => 'Hungría',
        'romania' => 'Rumanía', 'rumania' => 'Rumanía', 'russia' => 'Rusia',
        'ukraine' => 'Ucrania', 'turkey' => 'Turquía', 'israel' => 'Israel',
        'egypt' => 'Egipto', 'morocco' => 'Marruecos', 'south africa' => 'Sudáfrica',
        'japan' => 'Japón', 'china' => 'China', 'south korea' => 'Corea del Sur',
        'korea' => 'Corea del Sur', 'india' => 'India', 'canada' => 'Canadá',
        'australia' => 'Australia', 'new zealand' => 'Nueva Zelanda',
        'peru' => 'Perú', 'chile' => 'Chile', 'argentina' => 'Argentina',
        'colombia' => 'Colombia', 'ecuador' => 'Ecuador', 'bolivia' => 'Bolivia',
        'venezuela' => 'Venezuela', 'uruguay' => 'Uruguay', 'paraguay' => 'Paraguay',
        'panama' => 'Panamá', 'costa rica' => 'Costa Rica', 'cuba' => 'Cuba',
        'dominican republic' => 'República Dominicana', 'guatemala' => 'Guatemala',
        'honduras' => 'Honduras', 'nicaragua' => 'Nicaragua',
        'el salvador' => 'El Salvador',
    ];

    /**
     * La lista tal como se dibuja en un desplegable.
     *
     * @return array<int, string>
     */
    public static function opciones(): array
    {
        return [...self::FRECUENTES, ...array_values(array_diff(self::LISTA, self::FRECUENTES))];
    }

    /**
     * La lista en forma de opciones para un desplegable del panel, con el
     * valor guardado añadido al final si no estuviera —mismo motivo que en
     * regla(): un dato antiguo no puede dejar el formulario sin poder guardarse.
     *
     * @return array<string, string>
     */
    public static function paraSelect(?string $actual = null): array
    {
        $opciones = self::opciones();

        if (filled($actual) && ! in_array($actual, $opciones, true)) {
            $opciones[] = $actual;
        }

        return array_combine($opciones, $opciones);
    }

    public static function existe(?string $pais): bool
    {
        return $pais !== null && in_array($pais, self::LISTA, true);
    }

    /**
     * Lleva lo que haya escrito al nombre canónico, si se reconoce.
     *
     * Devuelve el valor original —solo recortado— cuando no reconoce nada. Es
     * deliberado: inventar un país porque se parece a otro sería peor que
     * dejar el dato como estaba, y la migración que limpia los datos viejos
     * necesita poder distinguir «lo he normalizado» de «no sé qué es esto».
     */
    public static function normaliza(?string $pais): ?string
    {
        if ($pais === null || trim($pais) === '') {
            return null;
        }

        $pais = trim(preg_replace('/\s+/u', ' ', $pais) ?? '');

        if (self::existe($pais)) {
            return $pais;
        }

        $buscado = self::clave($pais);

        foreach (self::LISTA as $canonico) {
            if (self::clave($canonico) === $buscado) {
                return $canonico;
            }
        }

        return self::EQUIVALENCIAS[$buscado] ?? $pais;
    }

    /**
     * La regla de validación, con el valor actual admitido como excepción.
     *
     * Un perfil guardado antes de existir la lista puede tener un país que no
     * esté en ella. Si la regla fuera solo «in:LISTA», ese autor no podría
     * guardar ningún cambio —ni siquiera su teléfono— sin tocar antes un campo
     * que quizá no sabe que está mal. Admitiendo lo que ya tenía, el
     * formulario deja de ser un callejón sin salida y el dato se corrige en
     * cuanto elija cualquier otra cosa.
     */
    public static function regla(?string $actual = null): In
    {
        return Rule::in(self::existe($actual) || $actual === null
            ? self::LISTA
            : [...self::LISTA, $actual]);
    }

    /** Sin tildes, sin mayúsculas y sin puntuación: para comparar, nunca para guardar. */
    private static function clave(string $valor): string
    {
        return Str::lower(trim(Str::ascii($valor)));
    }
}
