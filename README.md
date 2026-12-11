# Videogalleri

WordPress-plugin for videogalleri med horisontal slider, frittstående videospiller og egne undersider per video. Støtte for YouTube, Vimeo, Kontainer og direkte videofiler (MP4). Videoer kan kobles til prosjekter, sider eller innlegg.

**Versjon:** 1.6.0  
**Forfatter:** Benjamin Pedersen

## Krav

- WordPress
- Anbefalt: Flatsome (UX Builder-element og temastiler)

## Installasjon

1. Last ned release-zip fra [Releases](https://github.com/bli-synlig-plugins/videogalleri/releases), eller klon dette repoet.
2. Legg mappen `videogalleri` i `wp-content/plugins/`.
3. Aktiver **Videogalleri** under **Plugins**.
4. Etter aktivering: gå til **Innstillinger → Permalenker** og lagre én gang (rewrite for `/video/`-undersider).

## Admin

- **Videogalleri** i menyen: opprett og rediger videoer i samme Motion-skall som Innstillinger. Sidebar med **Legg til ny video** og **Innstillinger**.
- Tittel og WordPress-permalenke under tittelen. Slug kan redigeres og lagres.
- **Video**-felt: lim inn YouTube-, Vimeo- eller Kontainer-lenke, Kontainer sin iframe- eller video-kode, eller en direkte lenke til en videofil (MP4, WebM, MOV). Varighet og thumbnail hentes automatisk for YouTube og Vimeo. For Kontainer og opplastede filer setter du utvalgt bilde selv. Utvalgt bilde vises som cover på MP4 og Kontainer. Spilleren forhåndslaster videoen, viser en spinner mens den venter, og har jevn progress-bar. Varighet hentes fra mediebiblioteket når filen ligger der. **Vis i videogalleri** styrer om videoen vises i listen.
- **Koblet innhold**: koble videoen til ett eller flere prosjekter, sider eller innlegg. Hver kobling kan ha egen knappetekst, eller skjules uten å fjerne koblingen. Tom tekst bruker «Les mer».
- **Rekkefølge**: egen side for å sortere videoer (drag-and-drop).
- **Innstillinger**: farger for avspillingsknapp, videoundersider, spiller og lenkeknapp. Siden er bygd med kodekassa-ui (se under).

Videoundersider bruker slug **`/video/{navn}/`**.

## UI-bibliotek (kodekassa-ui)

Innstillingssiden er bygd med [kodekassa-ui](https://ui.kodekassa.no), kopiert inn med `wpui` og prefikset `vgui` (`vgui_button()`, `.vgui-btn`, `window.Vgui`). Bibliotekets filer ligger i `includes/ui/` og `assets/ui/`, og `wpui.json` og `wpui.lock.json` sier hvilke versjoner som er installert. Registeret er låst til v1.0.0 (`https://ui.kodekassa.no/r/v1.0.0/{name}.json`), som aldri endres.

- Ikke rediger `includes/ui/` og `assets/ui/` for hånd. Lokale endringer er lov, men `wpui diff` viser dem, og `wpui update` spør før den skriver over.
- Se lokale endringer mot den låste versjonen: `npx @kodekassa/ui diff`.
- Ny versjon av biblioteket: `npx @kodekassa/ui diff --to v1.1.0` viser hva som endres, og `npx @kodekassa/ui update --to v1.1.0` oppdaterer filene og låsen. Les changeloggen, test innstillingssiden, commit.
- CSS og JS lastes bare på innstillingssiden, fra `includes/ui/ui.manifest.json`. Rekkefølgesiden og videoeditoren bruker fortsatt `assets/admin.css` og `assets/admin-settings.css`.

## Shortcodes

| Shortcode | Beskrivelse |
|-----------|-------------|
| `[videogalleri]` | Horisontal slider med publiserte videoer |
| `[videogalleri prosjekt_id="123"]` | Samme, filtrert på koblet innhold |
| `[videogalleri_video]` | Embed for video koblet til gjeldende side/innlegg |
| `[videogalleri_video video_id="456" tittel="ja" info="ja" lenke="ja"]` | Embed med valgfrie attributter |
| `[videogalleri_spiller kilde="https://…"]` | Frittstående spiller. Videofiler får egen kontrollinje. |
| `[videogalleri_spiller kildetype="koblet"]` | Samme spiller, med første video koblet til siden. |
| `[videogalleri_spiller kildetype="koblet" video_id="456"]` | Samme spiller, med en valgt video knyttet til siden. |

## UX Builder

Elementet **Videogalleri** finnes under **Content** (krever Flatsome UX Builder). Valgfritt filter på **prosjekt-ID**.

Elementet **Videospiller** ligger samme sted. Kilden kan være en egendefinert YouTube-, Vimeo- eller Kontainer-lenke, en direkte lenke til en videofil, eller videoen som er koblet til siden. Ved **Video koblet til siden** viser feltet **Video** bare videoer knyttet til siden du redigerer. Tomt felt bruker den første. To spillere på samme side kan derfor peke på hver sin video. Avrunding og kontrollfarge settes på elementet. Kontrollinjen (avspilling, tid, spoling, lyd og fullskjerm) gjelder videofiler. En iframe bruker leverandørens egne kontroller, men rammen kan fortsatt avrundes.

## Lisens

Ingen lisens er angitt i repoet ennå.
