# Dogfood: Videogalleri-innstillinger på kodekassa-ui

Kilde: `benjaminsjp/kodekassa-ui` PR #3, gren `cursor/kodekassa-ui-m2-1725`, commit `c8986c8070354a4fce0e3f1a198dcd19df4f1cf8`.

Prefiks `vg` (samme som pluginen: `VG_*`, `vg_*`, `.vg-*`). Tekstdomene `videogalleri`. Installert med `wpui init` og `wpui add` fra den grenen, ikke fra npm.

Skjermen som ble flyttet er **Innstillinger** (`vg-innstillinger`). Rekkefølge og videoeditoren bruker fortsatt den gamle CSS-en. Lagrede nøkler er de samme: `vg_play_color`, `vg_single_bg`, `vg_more_bg`, `vg_project_btn_color`, `vg_project_btn_size`, `vg_player_radius`, `vg_player_color`. Nonce, `manage_options` og `VG_Settings::sanitize_settings()` er urørt.

Tilbakestill spør nå om bekreftelse (Dialog) før ulagrede endringer forkastes. Det som allerede er lagret, endres ikke.

## Installert

`core`, `icon`, `label`, `badge`, `button`, `input`, `card`, `field`, `select`, `slider`, `tabs`, `typography`, `alert`, `dialog`.

Ikke installert, fordi skjermen ikke har slike felt: Checkbox, Switch, Textarea, Radio group, Toggle group, Accordion, Combobox, Empty, Item, Separator, Spinner, Input group, Button group.

## Funn, rangert

### 1. Standardregisteret svarer 403

`wpui init` uten `--registry` henter `https://ui.kodekassa.no/r/core.json` og stopper:

`Kunne ikke hente https://ui.kodekassa.no/r/core.json (403).`

Cloudflare utfordrer verten. Pakken `@kodekassa/ui` er `private` og ligger ikke på npm, så `npx @kodekassa/ui` er heller ingen vei. README peker på `--registry ./registry/r`, men den mappen er generert og gitignorert. Registeret som faktisk er committet, ligger i `docs/public/r`.

`https://kodekassa-ui.vercel.app/r/index.json` svarer 200 og har alle 27 komponentene på PR #3. Tidlig i økten listet samme URL bare M1a (core, button, card, field, icon, input, label), og `tabs.json` var 404. Den ble oppdatert mens dogfoodingen pågikk. `wpui.json` i denne pluginen peker derfor på Vercel-URLen, ikke på standarden.

### 2. Prefikset `vg` tar pluginens `VG_VERSION`

`core.php` gjør `define('WPX_VERSION', '1.0.0')` når konstanten mangler. CLI-en bytter `WPX` til `VG`, så filen som kopieres inn, er:

```php
if ( ! defined( 'VG_VERSION' ) ) {
	define( 'VG_VERSION', '1.0.0' );
}
```

Videogalleri definerer `VG_VERSION` som `1.5.2` i hovedfilen, før UI-filene lastes, så vakten holder versjonen. Lastes `core.php` først, blir pluginversjonen stille `1.0.0`, og det senere `define('VG_VERSION', '1.5.2')` feiler. Biblioteket bør bruke et konstantnavn som ikke er `{PREFIX}_VERSION`, for det er nettopp navnet en plugin allerede har.

### 3. Samme prefiks kolliderer med CSS-en pluginen allerede har

`vg` er riktig prefiks etter reglene, og README bruker det som eksempel. Etter erstatning finnes `.vg-btn`, `.vg-card`, `.vg-input` og `.vg-admin` både i biblioteket og i `assets/admin-settings.css`, som editoren og rekkefølgesiden fortsatt laster. Token-kroken er i tillegg `body.vg-screen-editor`, og videoeditoren setter allerede den klassen på `body`.

De to stilarkene kan ikke ligge på samme side. Innstillingssiden laster bare kodekassa-ui. Editoren og rekkefølgen laster bare den gamle CSS-en. Neste skjerm som skal flyttes, må enten ta med hele admin-skallet på én gang, eller så må gammel CSS få et annet prefiks først.

### 4. Skjermen som skal dogfoodes, trenger blokker som er M3

Innstillingssiden er en dirty-bar, AJAX-lagring og en toast. Det finnes ingen `save-bar`, toast eller `vg_ajax_register`. Vi bygde baren selv av Button og Dialog, og toasten av Alert, med et lite `assets/admin-settings-ui.css` rundt. Sanitering, nonce og capability ble i pluginen, som er riktig, men planen beskriver en hjelper som ikke finnes ennå.

Alert er et inline varsel uten lukkeknapp. Vi skjuler det med `hidden` etter 2,2 s (feil etter 5 s). `.vg-alert { display: flex }` kan slå `hidden` der nettleseren ikke setter `display: none !important` på attributtet, så plugin-CSS-en tvinger `display: none` når `[hidden]` er satt.

### 5. Ingen fargevelger, og Input godtar ikke `type=color`

Tre av sju innstillinger er farger. `vg_input` tillater `text|email|url|password|search|number|tel|date|time|datetime-local`. Vi la `wp-color-picker` på et tekstfelt med klassen `vg-color-field`. Knappen sier fortsatt «Select Color», på engelsk, ved siden av norsk UI.

### 6. Dialog kan bare åpnes av sin egen knapp

`vg_dialog()` skriver alltid en trigger (`data-vg-dialog-open`) og en bekreftelse. Den kan ikke åpnes fra Tilbakestill-knappen som allerede ligger i baren, og den passer ikke til en AJAX-feil. Vi lot komponentens egen knapp være Tilbakestill. Det virker (fokusfelle, Esc, `vg:confirm`, fokus tilbake), også når roten ligger i en `transform`-et bar. Bekreft er Button `primary`. Det finnes ingen fylt destructive-variant, som PR #3 allerede sier.

### 7. Knappens spinner kan ikke slås på etter rendering

`loading` tegner spinner-SVG-en bare når argumentet er sant i PHP. `aria-busy="true"` fra JS setter `cursor: progress` og demper ikke labelen, og spinneren finnes ikke i DOM-en. Lagre-knappen bytter derfor teksten i `.vg-btn__label` til «Lagrer…». Å sette `textContent` på selve knappen ville slettet label-spennet.

### 8. Ingenting krever inn PHP-filene

`vg_enqueue_assets()` leser `ui.manifest.json` og laster CSS og JS. PHP-filene må pluginen kreve selv, i riktig rekkefølge, ellers er `vg_button()` en fatal. Manifestet lister komponentnavn, ikke `require`-stier. Vi krever de 14 filene for hånd i `class-vg-settings.php`.

### 9. Lokalt `--registry` skrives som absolutt sti

`wpui init --registry /tmp/kodekassa-ui/registry/r` lagret

`/tmp/kodekassa-ui/registry/r/{name}.json`

i både `wpui.json` og `wpui.lock.json`. Den stien finnes bare på maskinen som kjørte CLI-en. Vi byttet den til Vercel-URLen etterpå. En relativ sti blir også `path.resolve`-et til absolutt.

### 10. Field peker `for` på en kontroll som ikke finnes

Shortcode-radene er Field med `vg_code()` som barn. Field leter etter `input|textarea|select`. Finner den ingen, lager den en id og setter `for` dit, uten å sette id-en på `<code>`. Beskrivelsen escapes som ren tekst, så `prosjekt_id="123"` kan ikke lenger stå i `<code>` inni hjelpeteksten.

### 11. Sidetittelens beskrivelse arver `max-width: 62ch`

`vg_page_header` bruker `vg_text` til beskrivelsen. På en bred admin-side brekker «…Endringer gjelder på tvers av nettstedet.» etter «gjelder», mens kortet under er mye bredere. Vi nuller `max-width` på `.vg-page-header > .vg-text` i plugin-CSS. Badge i action-sporet (`children`) legger versjonen til høyre. `badge`-argumentet legger den ved siden av `h1`.

### 12. Faner klippes ved 390 px

Under 960 px er fanene en horisontal rad med `overflow: auto` og `white-space: nowrap`. Ved 390 px er lista 368 px synlig og 386 px lang. «Shortcodes» stikker 18 px utenfor, uten tydelig scroll. Ved 1440 px er raden vertikal og klebrig, og det virker.

### 13. Små CLI-ting

- `--yes` er dokumentert og gjør ingenting. `init` spør aldri.
- `wpui diff` og `wpui update` kaster «kommer i M4».
- `wpui add` skriver avhengigheter på nytt (`skrev includes/ui/core.php`) selv når innholdet er likt.
- JS lastes som en kjede der hver fil bare avhenger av den forrige i manifestet, ikke av `core.js` ved navn. `core.js` ligger først i dag, så `window.Vg` finnes. Rekkefølgen er skjør.
- `includes/ui/LICENSE-lucide` havner blant PHP-filene fordi target er `~/ui/php/`. Det er greit, men overraskende.

## Ikke bibliotekfeil

Denne VM-en kan ikke `git clone` `benjaminsjp/kodekassa-ui`: git-tokenet holder én eier. Filene ble lest via GitHub-API-et på PR #3-hodet, og `wpui` ble kjørt derfra. Det er miljøet, ikke CLI-en.
