# Videogalleri

WordPress-plugin for videogalleri med horisontal slider, frittstående videospiller og egne undersider per video. Støtte for YouTube, Vimeo, Kontainer og direkte videofiler (MP4). Videoer kan kobles til prosjekter, sider eller innlegg.

**Versjon:** 1.5.1  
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
- **Innstillinger**: farger for avspillingsknapp, videoundersider, spiller og lenkeknapp.

Videoundersider bruker slug **`/video/{navn}/`**.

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
