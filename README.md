# Videogalleri

WordPress-plugin for videogalleri med horisontal slider, frittstående videospiller og egne undersider per video. Støtte for YouTube, Vimeo, Kontainer og direkte videofiler (MP4). Videoer kan kobles til prosjekter, sider eller innlegg.

**Versjon:** 1.7.0  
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

Hele adminpanelet er bygd med kodekassa-ui (se under).

- **Videoeditor** (Legg til ny video / Rediger video): tittel med lenken under, kort for **Video** og **Koblet innhold**, og en sidestolpe med **Publisering** (status Publisert, Kladd eller Privat, kortnavn, dato, Forhåndsvis, Oppdater og Flytt til papirkurven) og **Utvalgt bilde**. Endringer lagres fra lagringslinjen nederst, med Ctrl/Cmd+S eller Oppdater, uten at siden lastes på nytt. En ny video får den vanlige redigeringssiden etter første lagring.
- **Video**: lim inn YouTube-, Vimeo- eller Kontainer-lenke, Kontainer sin iframe- eller video-kode, eller en direkte lenke til en videofil (MP4, WebM, MOV). Varighet og miniatyrbilde hentes automatisk for YouTube og Vimeo. For Kontainer og opplastede filer setter du utvalgt bilde selv. Utvalgt bilde vises som cover på MP4 og Kontainer. Varighet hentes fra mediebiblioteket når filen ligger der. **Vis i videogalleri** styrer om videoen vises i listen.
- **Koblet innhold**: finn en side, et innlegg eller et prosjekt i søket og trykk **Legg til**. Hver kobling er en rad som kan flyttes opp og ned, fjernes, og få egen knappetekst, eller skjules uten å fjerne koblingen. Tom tekst bruker «Les mer».
- **Rekkefølge**: flytt videoene med pilknappene eller dra radene, og lagre fra lagringslinjen. Raden viser miniatyr, koblinger og status.
- **Innstillinger**: farger for avspillingsknapp, videoundersider, spiller og lenkeknapp.

Videoundersider bruker slug **`/video/{navn}/`**.

## UI-bibliotek (kodekassa-ui)

Adminpanelet er bygd med [kodekassa-ui](https://ui.kodekassa.no), kopiert inn med `wpui` og prefikset `vgui` (`vgui_button()`, `.vgui-btn`, `window.Vgui`). Bibliotekets filer ligger i `includes/ui/` og `assets/ui/`, og `wpui.json` og `wpui.lock.json` sier hvilke versjoner som er installert. Registeret peker foreløpig på hovedregisteret (`https://ui.kodekassa.no/r/{name}.json`), som følger siste versjon av komponentene. Det låses til en fast versjon når biblioteket har sluppet neste versjon.

- Ikke rediger `includes/ui/` og `assets/ui/` for hånd. Lokale endringer er lov, men `wpui diff` viser dem, og `wpui update` spør før den skriver over.
- Se lokale endringer mot den låste versjonen: `npx @kodekassa/ui diff`.
- Ny versjon av biblioteket: `npx @kodekassa/ui diff --to v1.1.0` viser hva som endres, og `npx @kodekassa/ui update --to v1.1.0` oppdaterer filene og låsen. Les changeloggen, test editoren, Rekkefølge og Innstillinger, commit.
- CSS og JS lastes bare på pluginens egne skjermer (videoeditoren, Rekkefølge og Innstillinger), fra `includes/ui/ui.manifest.json`. `assets/admin.js` og `assets/admin.css` er det lille som er pluginens eget: søket i Koblet innhold, oppdatering etter lagring og flytting i Rekkefølge.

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
