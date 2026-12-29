<?php
/*
 * Test adresu loadera bez WordPressa: motyw albo wtyczka, ktore ucinaja
 * parametry z adresow skryptow, nie moga zabrac klucza strony.
 *
 * Uruchomienie: php tests/loader-url.php (kod wyjscia 1 przy bledzie).
 * Atrapy odtwarzaja kolejnosc z WP_Scripts::do_item(): najpierw dopisanie
 * `ver`, potem filtry `script_loader_src` wedlug priorytetu, a przy rownym
 * priorytecie wedlug kolejnosci rejestracji. Katalog tests/ nie trafia do paczki.
 */

define( 'ABSPATH', __DIR__ . '/' );

// Ostrzezenie PHP w testowanym kodzie to blad testu, nie szum na wyjsciu.
set_error_handler( function ( $no, $msg, $file, $line ) {
    throw new ErrorException( $msg, 0, $no, $file, $line );
} );

$GLOBALS['cz_options'] = array( 'cookiezen_site_key' => 'site_abc' );
$GLOBALS['cz_hooks'] = array();
$GLOBALS['cz_scripts'] = array();

function add_filter( $hook, $cb, $priority = 10, $args = 1 ) { $GLOBALS['cz_hooks'][ $hook ][ $priority ][] = array( $cb, $args ); return true; }
function add_action( $hook, $cb, $priority = 10, $args = 1 ) { return add_filter( $hook, $cb, $priority, $args ); }
function apply_filters( $hook, $value, ...$rest ) {
    $by_priority = $GLOBALS['cz_hooks'][ $hook ] ?? array();
    ksort( $by_priority );
    foreach ( $by_priority as $callbacks ) {
        foreach ( $callbacks as $callback ) {
            $value = call_user_func_array( $callback[0], array_slice( array_merge( array( $value ), $rest ), 0, $callback[1] ) );
        }
    }
    return $value;
}
function get_option( $name, $default = false ) { return $GLOBALS['cz_options'][ $name ] ?? $default; }
function plugin_basename( $f ) { return 'cookiezen/cookiezen.php'; }
function add_query_arg( $key, $value, $url ) {
    $parts = explode( '?', $url, 2 );
    parse_str( $parts[1] ?? '', $query );
    $query[ $key ] = $value;
    return $parts[0] . '?' . http_build_query( $query );
}
function wp_enqueue_script( $handle, $src, $deps, $ver, $in_footer ) { $GLOBALS['cz_scripts'][ $handle ] = array( $src, $ver ); }
function wp_print_scripts( $handle ) {
    list( $src, $ver ) = $GLOBALS['cz_scripts'][ $handle ];
    $GLOBALS['cz_printed'] = apply_filters( 'script_loader_src', add_query_arg( 'ver', $ver, $src ), $handle );
}

require dirname( __DIR__ ) . '/cookiezen.php';
$plugin_hooks = $GLOBALS['cz_hooks'];

$failures = 0;
function check( $label, $actual, $expected ) {
    global $failures;
    if ( $actual === $expected ) {
        echo "ok   {$label}\n";
        return;
    }
    $failures++;
    echo "FAIL {$label}\n     oczekiwane: " . var_export( $expected, true ) . "\n     otrzymane:  " . var_export( $actual, true ) . "\n";
}

/** Adres loadera wydrukowany na stronie, na ktorej motyw dodal podany filtr adresow. */
function printed_loader( $filter = null, $priority = 15 ) {
    $GLOBALS['cz_hooks'] = $GLOBALS['plugin_hooks'];
    $GLOBALS['cz_printed'] = null;
    if ( $filter ) {
        add_filter( 'script_loader_src', $filter, $priority, 2 );
    }
    cookiezen_inject_script();
    return $GLOBALS['cz_printed'];
}

$loader = 'https://cz-cdn.com/api/cmp/loader';
$full = $loader . '?site_key=site_abc&ver=' . COOKIEZEN_VERSION;
$restored = $loader . '?site_key=site_abc';
$cut_all = function ( $src ) { return explode( '?', $src )[0]; };

check( 'bez cudzych filtrow adres zostaje bez zmian', printed_loader(), $full );
check( 'fragment ucinajacy wszystko po "?": klucz wraca', printed_loader( $cut_all ), $restored );
check( 'ten sam fragment z najwyzszym priorytetem: klucz wraca', printed_loader( $cut_all, PHP_INT_MAX ), $restored );
check( 'uciety klucz, inny parametr zostal: klucz wraca', printed_loader( function () { return 'https://cz-cdn.com/api/cmp/loader?ver=1'; } ), $loader . '?ver=1&site_key=site_abc' );
check( 'pusty klucz w adresie: klucz wraca', printed_loader( function () { return 'https://cz-cdn.com/api/cmp/loader?site_key=&ver=1'; } ), $loader . '?site_key=site_abc&ver=1' );
check( 'adres bez protokolu: klucz wraca', printed_loader( function () { return '//cz-cdn.com/api/cmp/loader'; } ), '//cz-cdn.com/api/cmp/loader?site_key=site_abc' );
check( 'usuniety sam "ver": adres bez zmian', printed_loader( function ( $src ) { return preg_split( '/(&ver|\?ver)/', $src )[0]; } ), $restored );
check( 'klucz podmieniony celowo przez strone zostaje', printed_loader( function () { return 'https://cz-cdn.com/api/cmp/loader?site_key=site_en'; } ), $loader . '?site_key=site_en' );
check( 'klucz po zakodowanym ampersandzie nie jest dublowany', printed_loader( function () { return 'https://cz-cdn.com/api/cmp/loader?ver=1&amp;site_key=site_abc'; } ), $loader . '?ver=1&amp;site_key=site_abc' );
check( 'adres przeniesiony na inny host zostaje', printed_loader( function () { return 'https://example.com/loader.js'; } ), 'https://example.com/loader.js' );
check( 'skrypt wylaczony pustym adresem zostaje wylaczony', printed_loader( function () { return ''; } ), '' );
check( 'skrypt wylaczony wartoscia false zostaje wylaczony', printed_loader( function () { return false; } ), false );

printed_loader( $cut_all );
check( 'cudze skrypty: uciety adres zostaje uciety', apply_filters( 'script_loader_src', 'https://example.com/a.js?ver=1', 'jquery-core' ), 'https://example.com/a.js' );
check( 'cudze wywolanie filtra bez uchwytu nie konczy sie bledem', cookiezen_restore_loader_key( 'https://example.com/a.js' ), 'https://example.com/a.js' );
check( 'cudzy uchwyt z adresem loadera nie jest ruszany', apply_filters( 'script_loader_src', $loader . '?x=1', 'inny' ), $loader );

$GLOBALS['cz_options']['cookiezen_site_key'] = '';
check( 'bez klucza strony loader nie jest drukowany', printed_loader( $cut_all ), null );

echo $failures ? "\n{$failures} bledow\n" : "\nwszystko zielone\n";
exit( $failures ? 1 : 0 );
