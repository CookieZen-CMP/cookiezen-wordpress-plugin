# Publikacja i wydawanie wtyczki CookieZen w katalogu WordPress.org

## Model repozytoriów

| Miejsce | Rola | Co zawiera |
|---|---|---|
| To repo (`CookieZen-CMP/cookiezen-wordpress-plugin`) | źródło prawdy kodu wtyczki | `cookiezen.php`, `uninstall.php`, `readme.txt`, `LICENSE.txt`, `languages/`, `.wporg-assets/`, `scripts/`, `docs/`, `tests/`, `CLAUDE.md` (poza paczką) |
| SVN WordPress.org (`plugins.svn.wordpress.org/cookiezen`) | dystrybucja i automatyczna aktualizacja u klientów | `trunk/`, `tags/X.Y.Z/`, `assets/` |
| Monorepo `cmp-app` | loader i baner CMP, test kontraktu i uprząż integracji wtyczki | żadnej paczki wtyczki: klient instaluje ją z katalogu WordPress.org |

Kod wtyczki zmienia się wyłącznie tutaj.
Stąd powstaje ZIP, który idzie do SVN, a kandydat także do ręcznej instalacji na stronach canary.

`docs/readme-pl.txt` to polski wzorzec redakcyjny treści karty katalogowej; nie wgrywa się go do SVN, a `scripts/build-translation-po.mjs` buduje z niego import tłumaczenia na translate.wordpress.org.
`readme.txt` musi być po angielsku, a polską wersję strony wtyczki daje translate.wordpress.org.
Wzorzec istnieje z tego samego powodu co `appstore/opis.md` dla Shopera: treść uzgadnia się po polsku, a panel po drugiej stronie nie ma historii zmian.

## Konto WordPress.org

Konto `cookiezen` istnieje i jest zatwierdzone jako konto marki z rolą Spectator.
Ta sekcja opisuje konsekwencje tego stanu i to, co trzeba wiedzieć przy zakładaniu kolejnego konta.

**Pułapka: login zbieżny z domeną adresu uruchamia ręczną moderację.**
Konto zakładane z firmowego adresu pod nazwą marki zostaje oznaczone jako konto brandowe, a mail aktywacyjny nie przychodzi, dopóki człowiek nie przejrzy zgłoszenia.
To nie jest awaria dostarczalności i zakładanie konta drugi raz niczego nie przyspieszy.
Napisz na `forum-password-resets@wordpress.org`, potwierdź status konta firmowego i poczekaj na decyzję.

Konto brandowe dostaje rolę Spectator: wgrywa i zarządza wtyczkami, ale nie pisze na forach wsparcia.
Forum wtyczki jest jedynym kanałem pomocy widocznym na jej stronie w katalogu, więc po zatwierdzeniu wtyczki trzeba założyć osobne konto imienne i przypisać je jako support representative.

Login jest case-sensitive i musi zgadzać się z polem `Contributors:` w `readme.txt`, inaczej katalog nie powiąże wtyczki z kontem.
Korespondencja od zespołu recenzji przychodzi z `plugins@wordpress.org`.

## Język treści

`readme.txt` musi być po angielsku.
Zespół wtyczek ogłosił ten wymóg 2025-07-28 wpisem „Requiring the README to be written in English", a powodem jest to, że angielski jest językiem roboczym recenzji.
Polska wersja karty nie powstaje przez drugi plik, tylko przez tłumaczenie na translate.wordpress.org.
Projekty tłumaczeń zakłada się po zatwierdzeniu wtyczki, a własne tłumaczenia zatwierdza się samodzielnie po uzyskaniu roli PTE dla swojej wtyczki.
Konto `cookiezen` ma rolę PTE dla pl_PL w projekcie CookieZen od 2026-09-23; procedura tłumaczenia przy każdym wydaniu jest w sekcji „Tłumaczenie po wydaniu”.

Interfejsu wtyczki ten wymóg nie dotyczy, ale i tak trzymamy angielskie źródła w `__()`, a polskie tłumaczenie w `languages/` tego repo.

**Pułapka: gotowe tłumaczenia nie wchodzą do paczki dystrybucyjnej.**
Katalog WordPress.org generuje pliki `.po` i `.mo` z translate.wordpress.org i dostarcza je zwykłym kanałem aktualizacji tłumaczeń, więc te same pliki w pakiecie uznaje za zbędne; zespół recenzji zgłosił to nam 2026-09-21.
Build kopiuje do `dist/` wyłącznie szablon `.pot`, a źródła tłumaczeń zostają w repo.

Nie wołamy `load_plugin_textdomain()`, bo mechanizm just-in-time sam znajduje plik `.mo` bieżącej lokalizacji, zarówno w `wp-content/languages/plugins/`, gdzie kładzie go katalog, jak i w `languages/` wtyczki.
Zmierzone 2026-09-20 na WordPressie 7.1.1 przez wgranie wariantu bez tego wywołania, po którym opis wtyczki i podpisy w ustawieniach pozostały polskie.
Plugin Check zgłasza to wywołanie jako odradzane od WordPressa 4.6, więc jego brak jest jednocześnie zgodny z narzędziem i wystarczający.

**Pułapka: nagłówek `Description` też idzie przez katalog tłumaczeń.**
WordPress tłumaczy nagłówki wtyczki przez jej domenę tekstową, więc angielski napis w pliku musi mieć swój wpis w tłumaczeniu, inaczej polski klient zobaczy angielski opis na liście wtyczek.
`xgettext` nie wyciąga nagłówków z komentarza, trzeba je dopisać ręcznie z komentarzem `#. Description of the plugin`.

## Zgłoszenie wtyczki

Zbuduj czysty artefakt razem z walidacją readme w oficjalnym walidatorze:

```bash
./scripts/build-wordpress-plugin.sh --validate-readme
```

Build wymusza spójność metadanych między `readme.txt` a `cookiezen.php` i zatrzymuje się na rozjeździe, więc jego zielony wynik jest warunkiem zgłoszenia, a nie formalnością.
Wynik to `dist/cookiezen.zip` z jednym katalogiem `cookiezen/` w korzeniu.

Wykonaj smoke test z sekcji „Smoke test", zanim cokolwiek wyślesz.
Potem wejdź na https://wordpress.org/plugins/developers/add/ i wgraj `dist/cookiezen.zip`.

Recenzja nowej wtyczki liczy się w tygodniach, nie w dniach, i nie ma sposobu, żeby ją przyspieszyć.
Nie obiecuj klientom konkretnej daty, komunikuj „wkrótce w katalogu WordPress".

Najczęstsze pytania recenzentów dotyczą usługi zewnętrznej `cz-cdn.com` oraz synchronicznego znacznika `script`.
Gotowe odpowiedzi po angielsku czekają w sekcji „Odpowiedzi dla zespołu recenzji".

## Pierwszy commit do SVN

Dostęp do repozytorium SVN wtyczki dostajesz dopiero po akceptacji.

**Pułapka: WordPress.org używa SVN, nie gita.**
Nazwy poleceń są podobne, ale model pracy jest inny: `tags/` to katalogi kopiowane z `trunk/`, a nie wskaźniki na commity.

```bash
# 1. Checkout pustego repo SVN
svn co https://plugins.svn.wordpress.org/cookiezen cookiezen-svn
cd cookiezen-svn

# 2. Zbuduj artefakt w repo źródłowym i rozpakuj do trunk/
#    (kopiujemy zawartość katalogu cookiezen/ z ZIP-a, bez zagnieżdżonego katalogu)
cd ~/Projects/cookiezen-wordpress-plugin
./scripts/build-wordpress-plugin.sh
cd -
rm -rf trunk/* 2>/dev/null || true
unzip -o ~/Projects/cookiezen-wordpress-plugin/dist/cookiezen.zip -d /tmp/cz-unzip
cp -R /tmp/cz-unzip/cookiezen/* trunk/

# 3. Grafiki idą do assets/ w korzeniu SVN, nie do trunk/
cp ~/Projects/cookiezen-wordpress-plugin/.wporg-assets/*.png assets/

# 4. Dodaj i zacommituj
svn add --force trunk assets
svn ci -m "Initial release 1.0.4" --username cookiezen

# 5. Otaguj wersję do dystrybucji
svn cp trunk tags/1.0.4
svn ci -m "Tag 1.0.4" --username cookiezen
```

**Pułapka: `Stable tag` musi wskazywać katalog, który już istnieje w `tags/`.**
Sam commit do `trunk/` niczego nie dystrybuuje, a wskazanie nieistniejącego tagu zatrzymuje aktualizacje u klientów bez żadnego komunikatu.

`assets/` leży obok `trunk/` i `tags/`, nie w środku, i nie wchodzi do ZIP-a; dlatego build celowo pomija `.wporg-assets/`.
Ta niezależność jest wygodna: grafiki i zrzuty ekranu można dodać albo podmienić w dowolnym momencie, bez podbijania wersji wtyczki.

Grafiki mają warianty językowe.
Plik bez sufiksu jest domyślny, a `banner-772x250-pl_PL.png` serwuje się polskim odwiedzającym; ta sama zasada działa dla zrzutów ekranu, na przykład `screenshot-1-pl_PL.png`.
Zrzuty wymagają jednego pliku na każdą linię sekcji `== Screenshots ==` w `readme.txt`, więc sekcję dopisuje się razem z plikami, nigdy wcześniej.

**Nazwa na stronie katalogu pochodzi z pierwszej linii `readme.txt`, a nie z nagłówka `Plugin Name`** (kod importu katalogu, `class-import.php`, sprawdzone 2027-01-01).
Dlatego długa nazwa z frazami do wyszukiwarki stoi tylko w `readme.txt`, a `cookiezen.php` zostaje przy krótkim „CookieZen”, które klient widzi na liście wtyczek w swoim panelu.
Plugin Check zgłasza tę różnicę jako ostrzeżenie `mismatched_plugin_name`; jest świadoma.

### Regeneracja grafik

Zrzuty `screenshot-N.png` (angielskie) i `screenshot-N-pl_PL.png` (polskie) robi skrypt z repo `cmp-app`, bo fotografuje działający panel i produkcyjny baner: `scripts/store-gallery/`, galeria `wordpress`, z tym katalogiem `.wporg-assets/` jako miejscem wyniku.
Instrukcja jest w nagłówku `generate.ts`, a zdania na slajdach podlegają tej samej zasadzie co opis: muszą być prawdziwe.

Banery i ikonę składa `scripts/generate-wporg-assets.mjs` z logotypów marki, a wynik trafia do `.wporg-assets/`.
Po każdej zmianie w generatorze uruchom go i podmień pliki w `assets/` w working copy SVN; katalog serwuje je niezależnie od `trunk/`, więc podmiana nie wymaga podbicia wersji wtyczki.

**Pułapka: to repo nie ma własnego `package.json` ani `node_modules`, a generator wymaga pakietu `sharp`.**
Node rozwiązuje `import` względem położenia pliku, nie katalogu roboczego, więc samo `cd` do repo z `sharp` nic nie da.
Najprościej uruchomić kopię skryptu obok cudzego `node_modules`, na przykład z `cmp-app`:

```bash
WORK="$(mktemp -d)"
ln -s ~/Projects/cmp-app/node_modules "${WORK}/node_modules"
cp scripts/generate-wporg-assets.mjs "${WORK}/"
node "${WORK}/generate-wporg-assets.mjs" "$(pwd)/.wporg-assets"
```

Po regeneracji porównaj sumy kontrolne starych i nowych plików.
Zmiana dotykająca jednej grafiki musi zostawić pozostałe bajt w bajt nietknięte; każdy inny wynik znaczy, że ruszyłeś więcej, niż zamierzałeś.

## Wydanie nowej wersji

**Wydanie robi agent, ale tylko na jawną zgodę właściciela na tę konkretną wersję** (decyzja właściciela z 2027-01-01).
Opis zmian po angielsku i po polsku właściciel akceptuje przed PR-em, a zgoda na publikację obejmuje merge PR-a z wydaniem, wysyłkę do SVN i import tych zaakceptowanych tekstów.
Bez niej agent kończy na paczce w `dist/` i nie rusza kopii SVN; zgoda na jedną wersję nie przechodzi na następną.

Podbij metadane w tym repo: `Version:` w `cookiezen.php`, `Stable tag:` w `readme.txt` oraz wpis w sekcji `== Changelog ==`, opcjonalnie też w `== Upgrade Notice ==`.
Build wymusza zgodność tych pól, więc rozjazd zatrzyma się lokalnie, a nie u recenzenta.

Zmianę integracji z cudzą wtyczką albo HTML wstawianego do stron najpierw wydaj jako kandydata według sekcji „Canary i wycofanie”, a dopiero po nim przejdź przez kroki niżej.

Przed buildem uruchom `php tests/loader-url.php` (klucz strony w adresie loadera) i testy integracji z PixelYourSite: `php tests/pys-gate.php` (logika bramki na atrapach WordPressa) i `php tests/pys-contract.php <rozpakowany pixelyoursite>` na najnowszej wersji PixelYourSite z wordpress.org (sposób pobrania w nagłówku pliku).
`pys-contract.php` uruchamiaj też po każdym nowym wydaniu PixelYourSite, bo integracja zależy od kilku nazw z jego wnętrza, a ich zmiana po cichu wyłącza jedną warstwę bramki.
Zachowanie na prawdziwym WordPressie sprawdza uprząż `scripts/wordpress-pys-harness/` w repo `cmp-app`.

Zbuduj i zwaliduj paczkę:

```bash
./scripts/build-wordpress-plugin.sh --validate-readme
```

Wykonaj smoke test i Plugin Check na zbudowanej paczce, a potem zmerguj PR z wydaniem.

Na koniec zsynchronizuj SVN w istniejącej kopii roboczej `~/Projects/cookiezen-svn`:

```bash
cd ~/Projects/cookiezen-svn && svn update
# podmień w trunk/ pliki z dist/cookiezen/ (nowy plik: svn add, usunięty: svn rm)
svn cp trunk tags/X.Y.Z
svn ci -m "Release X.Y.Z" --username cookiezen
```

Kod i tag idą jednym commitem, żeby `Stable tag` ani przez chwilę nie wskazywał katalogu, którego nie ma.
Paczkę w `dist/` zbuduj ponownie po merge'u, z drzewa zgodnego z `main` (`git diff origin/main` po `git fetch` nic nie pokazuje).
Przed `svn ci` porównaj przez `diff -r` katalogi `trunk/` i `tags/X.Y.Z/` z `dist/cookiezen/`.
Samo `svn ci` agent uruchamia w panelu Terminal aplikacji: hasło konta `cookiezen` jest zapamiętane na Macu właściciela, a gdy terminal o nie zapyta, wpisuje je właściciel.

Po wysyłce sprawdź, że katalog podaje nową wersję (`https://api.wordpress.org/plugins/info/1.2/`, przy 1.0.6 w ciągu minuty), porównaj opublikowany ZIP z paczką i przejdź do sekcji „Tłumaczenie po wydaniu”.

Sam bump pola `Tested up to`, bez zmian w kodzie, jest dozwolony przez [wytyczne katalogu](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/).
Rób go po każdym większym wydaniu WordPressa, ale dopiero po smoke teście na tej wersji.

## Zmiana samego opisu, bez nowej wersji

Opis, zrzuty i nazwę na stronie katalogu zmienia się bez podbijania wersji, więc strony klientów nie dostają aktualizacji.
Katalog czyta opis z tagu wskazanego przez `Stable tag`, dlatego ten sam `readme.txt` trafia jednym commitem do `trunk/` i do `tags/<Stable tag>/`, a grafiki do `assets/`; zmiana w samym `trunk/` nic nie pokaże.
Plików PHP w tagu nie dotykaj: kto już ma tę wersję, nie dostanie ich nigdy, a ten sam numer oznaczałby dwa różne kody.
Katalog prosi, żeby nie wysyłać serii drobnych poprawek readme, więc wszystko idzie naraz.
Zgoda właściciela i tłumaczenie obowiązują tak samo jak przy wydaniu.

Regulamin katalogu (punkt 12) zakazuje upychania słów kluczowych i nazw konkurencyjnych wtyczek, więc zdanie o alternatywie dla innej platformy, które stoi na karcie Shopera, tu nie wchodzi.
Wyszukiwarka katalogu (`class-plugin-search.php`, sprawdzone 2027-01-01) najmocniej liczy nazwę w języku odwiedzającego, potem krótki opis, opis i tagi, a wynik podbija według liczby instalacji i oceny, więc w polskim katalogu pracuje `docs/readme-pl.txt`, nie tekst angielski.
Po polsku liczy się dokładna forma słowa: wtyczka wychodziła na „ciasteczka” i „zgoda”, a nie na „ciasteczek”, „plików” i „informacja”, których w opisie nie było; przy redakcji zostaw formy, które już w nim stoją.
Opis nie mówi też, że nie przechowujemy danych osobowych ani że skrót adresu IP jest nieodwracalny: to pseudonimizacja, a regulamin CookieZen wymienia te dane jako osobowe (uzasadnienie w repo `cmp-app`, `docs/marketing/USP.md`, punkt 15).

## Tłumaczenie po wydaniu

Każda zmiana `readme.txt` albo tekstów w `__()` dodaje na translate.wordpress.org nowe oryginały, więc polska strona wtyczki i polski interfejs wracają do angielskiego, dopóki ktoś ich nie przetłumaczy.
Źródłem polskich tekstów są `docs/readme-pl.txt` (opis) i `languages/cookiezen-pl_PL.po` (interfejs), więc przy wydaniu podbij je razem z angielskimi odpowiednikami.

Pliki do importu buduje jedna komenda:

```bash
node scripts/build-translation-po.mjs
```

Skrypt pobiera bieżące oryginały czterech projektów, wypełnia je polskimi tekstami i zapisuje w `dist/tlumaczenia/` po jednym pliku na projekt: `cookiezen-stable-pl.po` dla Stable (latest release), `cookiezen-dev-pl.po` dla Development (trunk), `cookiezen-stable-readme-pl.po` dla Stable Readme i `cookiezen-dev-readme-pl.po` dla Development Readme.
Build wtyczki czyści cały `dist/`, więc skrypt uruchamiaj po buildzie i importuj pliki od razu.
Opis paruje z `readme.txt` jednostka w jednostkę, więc oba pliki readme muszą mieć tę samą kolejność nagłówków, akapitów i punktów list; przy rozjeździe skrypt pokazuje pierwszą różnicę i niczego nie zapisuje, bo przesunięte pary trafiłyby do importu jako zatwierdzone.
Kodem 1 z listą do sprawdzenia kończą się też: oryginał bez tłumaczenia, tłumaczenie identyczne z oryginałem i tekst z repo, którego eksport nie zawiera, czyli zwykle projekt readme jeszcze nieodświeżony po wydaniu.

Import robi agent w Chrome właściciela, zalogowanym na konto `cookiezen`, w ramach zgody na wydanie; bez zalogowanej przeglądarki prosi o zalogowanie i nie wpisuje hasła.
Najpierw odczytaj liczbę brakujących tekstów na https://translate.wordpress.org/locale/pl/default/wp-plugins/cookiezen/ i wgrywaj tylko do projektów, w których czegoś brakuje: „Import Translations”, plik tego projektu, Format: Auto Detect, Status: Current.
Wystarczy plik z nagłówkiem i samymi nowymi tekstami; po imporcie do Stable Readme serwis sam uzupełnił Development Readme (2027-01-01).
Po imporcie wszystkie projekty mają 100%, a nowe teksty widać na https://pl.wordpress.org/plugins/cookiezen/.

**Pułapka: serwis tłumaczeń ogranicza liczbę zapytań.**
Skrypt kończy się wtedy komunikatem HTTP 429 i niczego nie zapisuje; ponów go po kilku minutach.

**Pułapka: projekt readme odświeża się z opóźnieniem po wydaniu.**
Przez pewien czas po publikacji w SVN Stable Readme ma jeszcze oryginały poprzedniej wersji, choć strona wtyczki pokazuje już nowy opis; skrypt uruchamiaj dopiero, gdy na stronie tłumaczenia przybędzie oryginałów albo pojawią się nowe teksty (przy 1.0.6 były tam w ciągu 20 minut od wysyłki).

**Pułapka: tekst z różnicą w adresie trafia do „Waiting” mimo roli PTE.**
GlotPress porównuje adresy w oryginale i tłumaczeniu, a tłumaczenie przykładowego adresu (`YOUR_SITE_KEY` → `TWOJ_SITE_KEY`) daje ostrzeżenie; taki tekst zatwierdza się ręcznie przyciskiem Approve z odrzuceniem ostrzeżenia, osobno w Stable Readme i w Development Readme.

Według komunikatu na stronie projektu tłumaczeń (odczyt 2026-10-31) tłumaczenie opisu jest publikowane niemal od razu, a pierwsza paczka językowa interfejsu powstaje, gdy projekt Stable przekroczy 90%.

## Canary i wycofanie

Zmiana, która dotyka integracji z cudzą wtyczką albo HTML wstawianego do stron, trafia najpierw na kilka żywych sklepów jako kandydat `X.Y.Z-rc.N`.
Smoke test i uprząż sprawdzają kod, ale nie kombinacje, które psują integrację u klientów: wersje cudzej wtyczki, optymalizatory JS i page cache.

Kandydat ma `X.Y.Z-rc.N` we wszystkich polach wersji z sekcji wyżej, bo build odrzuca rozjazd, a ten stan nie trafia do SVN: `Stable tag` wskazujący nieistniejący tag zatrzymałby aktualizacje.
ZIP kandydata z `dist/` instaluje właściciel strony przez Wtyczki → Dodaj → Wyślij na serwer i zastąpienie bieżącej wersji przesłaną.
`version_compare` uznaje `X.Y.Z-rc.N` za starszą od `X.Y.Z`, więc strony z kandydatem dostaną potem zwykłą aktualizację z katalogu.

Strony dobierz tak, żeby różniły się tym, co psuje integrację: wersją cudzej wtyczki i optymalizatorem (WP Rocket, LiteSpeed Cache, Cloudflare).
Na każdej sprawdź w czystej przeglądarce sekwencję: pierwsza wizyta bez decyzji, zgoda bez przeładowania, powrót ze zgodą, wycofanie zgody, odmowa i następna odsłona po każdej z nich.
Przy integracji z PixelYourSite sprawdzasz ładowanie skryptów i ciasteczka PixelYourSite i Meta, statusy odpowiedzi endpointów zdarzeń (403 bez zgody, 200 ze zgodą) i konsolę bez błędów.
To żywe sklepy: klikasz wyłącznie baner, bez formularzy, koszyka i płatności, i nie wysyłasz do Meta syntetycznych zdarzeń.

Wycofanie na stronie z kandydatem: wyłącznik integracji filtrem (dla PixelYourSite `add_filter( 'cookiezen_pys_integration', '__return_false' );` w motywie potomnym albo we wtyczce na fragmenty kodu) albo wgranie poprzedniej wersji tą samą drogą.
Po wgraniu wersji sprzed 1.0.5 wyczyść page cache ręcznie, bo te wersje nie robią tego same.

Po publikacji nie ma zdalnego wyłącznika ani wymuszenia aktualizacji.
Przełącznik natywnej zgody Meta w panelu nie wyłącza integracji z PixelYourSite.
Wycofaniem jest kolejne wydanie z integracją wyłączoną domyślnie, które dotrze tylko do stron aktualizujących wtyczki.

## Smoke test

Domyślne środowisko to https://cookiezen.alwaysdata.net, czyli nasza testowa instalacja.
Ma zainstalowane WP Consent API razem z wtyczką przykładową, więc pokrywa całą checklistę bez dokładania czegokolwiek.
Lokalnie sprawdza się [Local by Flywheel](https://localwp.com/) albo `docker run -p 8080:80 wordpress`.

**Pułapka: pole `Tested up to` deklaruje wersję, na której wtyczkę faktycznie sprawdzono, i przyjmuje wyłącznie wersję główną.**
Nie jest to najnowsza wersja WordPressa, jaka istnieje, więc wersja środowiska testowego i wartość tego pola muszą się zgadzać.
Numer łatki jest błędem: przy WordPressie 7.1.1 w polu ma stać `7.1`, a Plugin Check odrzuca `7.1.1` kodem `invalid_tested_upto_minor`.

**Pułapka: to pole stoi wyłącznie w `readme.txt`, nigdy w nagłówku `cookiezen.php`.**
Nagłówek w pliku PHP potrafi wziąć górę nad readme, więc karta wtyczki, wyszukiwarka katalogu i komunikat o zgodności pokazują wtedy inną wersję niż ta, którą utrzymujesz.
Zespół recenzji zgłosił nam to 2026-09-21 jako błąd blokujący; build od tego czasu odrzuca obecność tego nagłówka w pliku PHP.

Przed każdym zgłoszeniem uruchom wtyczkę [Plugin Check](https://wordpress.org/plugins/plugin-check/) na środowisku testowym, w Narzędzia → Sprawdź wtyczkę.
Lokalnie działa w Dockerze na obrazach `mariadb` i `wordpress:cli`: `wp plugin check cookiezen --require=wp-content/plugins/plugin-check/cli.php`, a paczkę skopiuj do kontenera przez `docker cp`.
W WordPress Playground się nie uruchamia, bo PHP skompilowane do WebAssembly pada na wp-cli (zmierzone 2026-12-29).
Formularz zgłoszeniowy wymaga potwierdzenia, że jej uwagi są rozwiązane poza tymi, które uznajesz za fałszywe trafienia.
Plugin Check dla 1.0.5 (2026-10-31) i 1.0.6 (2027-01-01) nie zgłasza `NonEnqueuedScript`; tekst o synchronicznym loaderze w sekcji o odpowiedziach dla recenzji zostaje na wypadek pytania recenzenta, ale jego pierwsze zdanie trzeba wtedy dopasować do bieżącego wyniku.
Świadome wyjątki od reguł Plugin Check są oznaczone w `cookiezen.php` komentarzem `phpcs:ignore` z powodem po angielsku, czytelnym dla recenzji: `NonceVerification.Recommended` w strażniku AJAX, który wyłącznie odrzuca anonimowe zapytania zdarzeń PixelYourSite, oraz `NonPrefixedHooknameFound` przy publicznych hakach czyszczenia cache LiteSpeed Cache, Nginx Helper i Breeze, które trzeba wołać pod ich nazwami.
Nowy wyjątek dostaje taki sam komentarz z powodem, a nie ciche wyłączenie reguły dla całego pliku.

Testowa instalacja ma podpięty żywy Site Key, więc kliknięcie w baner podczas testu dopisuje prawdziwy rekord zgody do statystyk tej witryny w produkcji.

Checklista:

- [ ] Instalacja: Wtyczki → Dodaj → Wyślij na serwer → `dist/cookiezen.zip` → Zainstaluj → Włącz, bez błędów PHP.
- [ ] Ustawienia: Ustawienia → CookieZen, wpisz testowy Site Key, zapisz i przeładuj, wartość się utrzymuje.
- [ ] Walidacja Site Key: wpisz znak spoza `[a-zA-Z0-9_]`, na przykład `abc!`, i zapisz; pojawia się komunikat o błędnym formacie, a wartość nie zostaje zapisana.
- [ ] Wstrzyknięcie: w źródle strony na froncie znacznik `script` z adresem loadera stoi w `head` po `meta charset` i `title`, a przed skryptami innych wtyczek.
- [ ] Brak Site Key oznacza brak wstrzyknięcia: usuń klucz, zapisz, znacznik znika z `head`.
- [ ] WP Consent API: przy aktywnej wtyczce [WP Consent API](https://wordpress.org/plugins/wp-consent-api/) loader ustawia `window.wp_consent_type` na `optin`, sprawdzalne w konsoli przeglądarki.
- [ ] Deinstalacja: Wtyczki → Usuń, po czym `uninstall.php` czyści opcje `cookiezen_site_key`, `cookiezen_markup_version` i `cookiezen_purge_lock`; bez dostępu do bazy sprawdzisz to pośrednio, bo po ponownej instalacji pole Site Key jest puste.

## Odpowiedzi dla zespołu recenzji

Teksty są po angielsku i do wklejenia w mail bez zmian.
Każdy akapit jest jedną linią, żeby kopiowanie nie wnosiło łamania wierszy do wiadomości.

Usługa zewnętrzna `cz-cdn.com`:

```text
CookieZen is a Consent Management Platform delivered as a service. The plugin connects the site to it by injecting our consent loader script from https://cz-cdn.com/api/cmp/loader?site_key=<SITE_KEY>.

Why the service is required: all of the CMP logic runs on our backend, including automatic cookie scanning, tracker classification, geolocation for different legal frameworks, Google Consent Mode v2 signals and storage of consent records. None of it can be bundled into the plugin.

Data sent: the site_key entered by the site owner in the plugin settings, plus the standard HTTP request headers of the visitor's browser (IP address, User-Agent, Referer) needed to deliver the script. The consent register stores only a salted hash of the IP address, never the address itself.

This is documented in readme.txt under "External services". Privacy policy: https://cookiezen.pl/polityka-prywatnosci Terms of service: https://cookiezen.pl/regulamin The service is operated by Semavo Solutions Sp. z o.o.
```

Synchroniczny znacznik `script` w `wp_head` z priorytetem 1:

```text
Plugin Check reports this as WordPress.WP.EnqueuedResources.NonEnqueuedScript. We are aware of the rule and the deviation is deliberate, for two reasons that both depend on our script running before any other script on the page.

First, Google Consent Mode v2 default signals have to reach Google tags before gtag or Google Tag Manager initialises. Once a tag has initialised, the defaults arrive too late and the tag has already collected data without consent. Second, our loader sets window.wp_consent_type to "optin" for the WP Consent API. If any plugin that follows that standard reads the consent level before this value is set, the API reports consent as granted for every category, which is a fail-open exactly in the place a consent manager exists to prevent.

wp_enqueue_script cannot give us that ordering. Enqueued scripts are printed together on wp_head at priority 9, ordered by their dependency graph, and a marketing plugin that enqueues its own tag can be printed before ours. We therefore hook wp_head at priority 1: after meta charset and title, which have to appear within the first 1024 bytes of head for correct HTML5 encoding detection, and before plugins hooked at priority 10 or later. The loader is a single tag whose URL is escaped with esc_url. When PixelYourSite is active, a short inline script follows it (the site key is passed through wp_json_encode) and mirrors the visitor's marketing decision into a session cookie, so that PixelYourSite's server-side events are sent only with consent. The same script answers PixelYourSite's `pys_disable_event_filter` browser hook from that decision and, without consent, removes the cookies PixelYourSite sets (`pys*`, `last_pys*`, `pbid`, `_fbp`, `_fbc`, `__oppref`) and its entries in sessionStorage; the same rationale is documented inline in cookiezen.php.
```
