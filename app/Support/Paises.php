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
     * No son solo los estados soberanos. Están también los territorios que de
     * hecho firman artículos y tienen universidad propia —Taiwán, Puerto Rico,
     * Hong Kong, Macao, Kosovo, los departamentos franceses de ultramar—,
     * porque una lista cerrada que se los deje fuera no es un catálogo: es una
     * puerta cerrada. Con texto libre una coautora de la Universidad de Puerto
     * Rico podía registrarse; con un desplegable incompleto, no.
     *
     * Y por eso NO hay opción «Otro»: eso devolvería el texto libre por la
     * puerta de atrás, que es lo que este catálogo viene a cerrar. Si falta un
     * sitio, se añade aquí.
     *
     * @var array<int, string>
     */
    public const LISTA = [
        'Afganistán', 'Albania', 'Alemania', 'Andorra', 'Angola', 'Anguila',
        'Antigua y Barbuda', 'Arabia Saudita', 'Argelia', 'Argentina', 'Armenia', 'Aruba',
        'Australia', 'Austria', 'Azerbaiyán', 'Bahamas', 'Bangladés', 'Barbados', 'Baréin',
        'Bélgica', 'Belice', 'Benín', 'Bermudas', 'Bielorrusia', 'Bolivia', 'Bonaire',
        'Bosnia y Herzegovina', 'Botsuana', 'Brasil', 'Brunéi', 'Bulgaria', 'Burkina Faso',
        'Burundi', 'Bután', 'Cabo Verde', 'Camboya', 'Camerún', 'Canadá', 'Catar', 'Chad',
        'Chequia', 'Chile', 'China', 'Chipre', 'Colombia', 'Comoras', 'Corea del Norte',
        'Corea del Sur', 'Costa de Marfil', 'Costa Rica', 'Croacia', 'Cuba', 'Curazao',
        'Dinamarca', 'Dominica', 'Ecuador', 'Egipto', 'El Salvador',
        'Emiratos Árabes Unidos', 'Eritrea', 'Eslovaquia', 'Eslovenia', 'España',
        'Estados Unidos', 'Estonia', 'Esuatini', 'Etiopía', 'Filipinas', 'Finlandia', 'Fiyi',
        'Francia', 'Gabón', 'Gambia', 'Georgia', 'Ghana', 'Gibraltar', 'Granada', 'Grecia',
        'Groenlandia', 'Guadalupe', 'Guam', 'Guatemala', 'Guayana Francesa', 'Guernsey',
        'Guinea', 'Guinea Ecuatorial', 'Guinea-Bisáu', 'Guyana', 'Haití', 'Honduras',
        'Hong Kong', 'Hungría', 'India', 'Indonesia', 'Irak', 'Irán', 'Irlanda',
        'Isla de Man', 'Islandia', 'Islas Caimán', 'Islas Cook', 'Islas Feroe',
        'Islas Malvinas', 'Islas Marianas del Norte', 'Islas Marshall', 'Islas Salomón',
        'Islas Turcas y Caicos', 'Islas Vírgenes Británicas',
        'Islas Vírgenes de los Estados Unidos', 'Israel', 'Italia', 'Jamaica', 'Japón',
        'Jersey', 'Jordania', 'Kazajistán', 'Kenia', 'Kirguistán', 'Kiribati', 'Kosovo',
        'Kuwait', 'Laos', 'Lesoto', 'Letonia', 'Líbano', 'Liberia', 'Libia', 'Liechtenstein',
        'Lituania', 'Luxemburgo', 'Macao', 'Macedonia del Norte', 'Madagascar', 'Malasia',
        'Malaui', 'Maldivas', 'Malí', 'Malta', 'Marruecos', 'Martinica', 'Mauricio',
        'Mauritania', 'Mayotte', 'México', 'Micronesia', 'Moldavia', 'Mónaco', 'Mongolia',
        'Montenegro', 'Montserrat', 'Mozambique', 'Myanmar', 'Namibia', 'Nauru', 'Nepal',
        'Nicaragua', 'Níger', 'Nigeria', 'Niue', 'Noruega', 'Nueva Caledonia',
        'Nueva Zelanda', 'Omán', 'Países Bajos', 'Pakistán', 'Palaos', 'Palestina', 'Panamá',
        'Papúa Nueva Guinea', 'Paraguay', 'Perú', 'Polinesia Francesa', 'Polonia',
        'Portugal', 'Puerto Rico', 'Reino Unido', 'República Centroafricana',
        'República del Congo', 'República Democrática del Congo', 'República Dominicana',
        'Reunión', 'Ruanda', 'Rumanía', 'Rusia', 'Sáhara Occidental', 'Samoa',
        'Samoa Americana', 'San Bartolomé', 'San Cristóbal y Nieves', 'San Marino',
        'San Martín', 'San Pedro y Miquelón', 'San Vicente y las Granadinas', 'Santa Elena',
        'Santa Lucía', 'Santo Tomé y Príncipe', 'Senegal', 'Serbia', 'Seychelles',
        'Sierra Leona', 'Singapur', 'Sint Maarten', 'Siria', 'Somalia', 'Sri Lanka',
        'Sudáfrica', 'Sudán', 'Sudán del Sur', 'Suecia', 'Suiza', 'Surinam', 'Tailandia',
        'Taiwán', 'Tanzania', 'Tayikistán', 'Timor Oriental', 'Togo', 'Tokelau', 'Tonga',
        'Trinidad y Tobago', 'Túnez', 'Turkmenistán', 'Turquía', 'Tuvalu', 'Ucrania',
        'Uganda', 'Uruguay', 'Uzbekistán', 'Vanuatu', 'Vaticano', 'Venezuela', 'Vietnam',
        'Wallis y Futuna', 'Yemen', 'Yibuti', 'Zambia', 'Zimbabue',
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
     * Aquí SOLO están los casos que el plegado de clave() no resuelve solo:
     * «PERU», «Perú» y «peru» ya casan por esa vía y no hacen falta; «Spain»,
     * «Bangladesh» o «Belarus» no se parecen a su nombre en español y sí. La
     * lista se generó podando mecánicamente todo lo que el plegado ya cubría,
     * y una prueba comprueba que ninguna entrada sea inalcanzable.
     *
     * @var array<string, string>
     */
    private const EQUIVALENCIAS = [
        'algeria' => 'Argelia', 'americansamoa' => 'Samoa Americana',
        'antiguaandbarbuda' => 'Antigua y Barbuda', 'arabiasaudi' => 'Arabia Saudita',
        'azerbaijan' => 'Azerbaiyán', 'bahrain' => 'Baréin', 'bangladesh' => 'Bangladés',
        'belarus' => 'Bielorrusia', 'belgium' => 'Bélgica', 'bermuda' => 'Bermudas',
        'birmania' => 'Myanmar', 'bosniaandherzegovina' => 'Bosnia y Herzegovina',
        'botswana' => 'Botsuana', 'brazil' => 'Brasil',
        'britishvirginislands' => 'Islas Vírgenes Británicas', 'burma' => 'Myanmar',
        'byelorussia' => 'Bielorrusia', 'cameroon' => 'Camerún', 'capeverde' => 'Cabo Verde',
        'caymanislands' => 'Islas Caimán',
        'centralafricanrepublic' => 'República Centroafricana',
        'ciudaddelvaticano' => 'Vaticano', 'congo' => 'República del Congo',
        'cookislands' => 'Islas Cook', 'cotedivoire' => 'Costa de Marfil',
        'croatia' => 'Croacia', 'curacao' => 'Curazao', 'cyprus' => 'Chipre',
        'czechia' => 'Chequia', 'czechrepublic' => 'Chequia',
        'democraticrepublicofthecongo' => 'República Democrática del Congo',
        'denmark' => 'Dinamarca', 'dominicanrepublic' => 'República Dominicana',
        'easttimor' => 'Timor Oriental', 'eeuu' => 'Estados Unidos', 'egypt' => 'Egipto',
        'england' => 'Reino Unido', 'equatorialguinea' => 'Guinea Ecuatorial',
        'escocia' => 'Reino Unido', 'estadosunidosdeamerica' => 'Estados Unidos',
        'eswatini' => 'Esuatini', 'ethiopia' => 'Etiopía',
        'falklandislands' => 'Islas Malvinas', 'faroeislands' => 'Islas Feroe',
        'finland' => 'Finlandia', 'france' => 'Francia',
        'frenchguiana' => 'Guayana Francesa', 'frenchpolynesia' => 'Polinesia Francesa',
        'gales' => 'Reino Unido', 'germany' => 'Alemania', 'greatbritain' => 'Reino Unido',
        'greece' => 'Grecia', 'greenland' => 'Groenlandia', 'guadeloupe' => 'Guadalupe',
        'guernesey' => 'Guernsey', 'guineabissau' => 'Guinea-Bisáu',
        'holanda' => 'Países Bajos', 'holland' => 'Países Bajos', 'holysee' => 'Vaticano',
        'hungary' => 'Hungría', 'iceland' => 'Islandia', 'inglaterra' => 'Reino Unido',
        'iraq' => 'Irak', 'ireland' => 'Irlanda', 'isleofman' => 'Isla de Man',
        'italy' => 'Italia', 'ivory' => 'Costa de Marfil', 'ivorycoast' => 'Costa de Marfil',
        'japan' => 'Japón', 'jordan' => 'Jordania', 'kazakhstan' => 'Kazajistán',
        'kenya' => 'Kenia', 'korea' => 'Corea del Sur', 'latvia' => 'Letonia',
        'lebanon' => 'Líbano', 'libya' => 'Libia', 'lithuania' => 'Lituania',
        'luxembourg' => 'Luxemburgo', 'macau' => 'Macao',
        'macedonia' => 'Macedonia del Norte', 'malaysia' => 'Malasia',
        'maldives' => 'Maldivas', 'marshallislands' => 'Islas Marshall',
        'martinique' => 'Martinica', 'mauritius' => 'Mauricio', 'moldova' => 'Moldavia',
        'morocco' => 'Marruecos', 'netherlands' => 'Países Bajos',
        'newcaledonia' => 'Nueva Caledonia', 'newzealand' => 'Nueva Zelanda',
        'northernmarianaislands' => 'Islas Marianas del Norte',
        'northkorea' => 'Corea del Norte', 'northmacedonia' => 'Macedonia del Norte',
        'norway' => 'Noruega', 'papuanewguinea' => 'Papúa Nueva Guinea',
        'philippines' => 'Filipinas', 'poland' => 'Polonia', 'qatar' => 'Catar',
        'republicacheca' => 'Chequia', 'republicofchina' => 'Taiwán',
        'republicofthecongo' => 'República del Congo', 'romania' => 'Rumanía',
        'russia' => 'Rusia', 'saintbarthelemy' => 'San Bartolomé',
        'sainthelena' => 'Santa Elena', 'saintkittsandnevis' => 'San Cristóbal y Nieves',
        'saintlucia' => 'Santa Lucía', 'saintmartin' => 'San Martín',
        'saintpierreandmiquelon' => 'San Pedro y Miquelón',
        'saintvincentandthegrenadines' => 'San Vicente y las Granadinas',
        'santasede' => 'Vaticano', 'saotomeandprincipe' => 'Santo Tomé y Príncipe',
        'saudiarabia' => 'Arabia Saudita', 'scotland' => 'Reino Unido',
        'sierraleone' => 'Sierra Leona', 'singapore' => 'Singapur',
        'slovakia' => 'Eslovaquia', 'slovenia' => 'Eslovenia',
        'solomonislands' => 'Islas Salomón', 'southafrica' => 'Sudáfrica',
        'southkorea' => 'Corea del Sur', 'southsudan' => 'Sudán del Sur',
        'spain' => 'España', 'swaziland' => 'Esuatini', 'sweden' => 'Suecia',
        'switzerland' => 'Suiza', 'syria' => 'Siria', 'thailand' => 'Tailandia',
        'thenetherlands' => 'Países Bajos', 'timorleste' => 'Timor Oriental',
        'trinidadandtobago' => 'Trinidad y Tobago', 'tunisia' => 'Túnez',
        'turkey' => 'Turquía', 'turkiye' => 'Turquía',
        'turksandcaicosislands' => 'Islas Turcas y Caicos',
        'uae' => 'Emiratos Árabes Unidos', 'uk' => 'Reino Unido', 'ukraine' => 'Ucrania',
        'unitedarabemirates' => 'Emiratos Árabes Unidos', 'unitedkingdom' => 'Reino Unido',
        'unitedstates' => 'Estados Unidos', 'unitedstatesofamerica' => 'Estados Unidos',
        'us' => 'Estados Unidos', 'usa' => 'Estados Unidos',
        'usvirginislands' => 'Islas Vírgenes de los Estados Unidos',
        'vaticancity' => 'Vaticano', 'wales' => 'Reino Unido',
        'wallisandfutuna' => 'Wallis y Futuna', 'westernsahara' => 'Sáhara Occidental',
        'zimbabwe' => 'Zimbabue',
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

    /**
     * Solo letras y números: para comparar, nunca para guardar.
     *
     * Quitar la puntuación y los espacios no es cosmética, es lo que hace que
     * casen «EE.UU» y «EE.UU.», «U.S.A.» y «USA», «Viet Nam» y «Vietnam»,
     * «Timor-Leste» y «Timor Leste». Antes el docblock decía «sin puntuación»
     * y la función no quitaba ninguna: de ahí que una grafía con un punto de
     * menos se colara sin normalizar.
     *
     * Que ninguna pareja de países del catálogo colisione al plegarlos así lo
     * comprueba una prueba, porque a ojo no se ve.
     */
    public static function clave(string $valor): string
    {
        return Str::lower(preg_replace('/[^a-z0-9]/i', '', Str::ascii($valor)) ?? '');
    }
}
