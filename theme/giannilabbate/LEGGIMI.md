# Tema "Gianni L'Abbate" — installazione

Tema a blocchi per WordPress 6.5+ (consigliato 6.9+ se usi il plugin wordpress-mcp). Font ospitati nel tema: nessuna chiamata a Google Fonts.

## 1. Prima di tutto

1. **Fai un backup completo** del sito (file + database).
2. Lavora prima su una **copia di staging**, se il tuo hosting la offre.

## 2. Installa il tema (a mano)

Aspetto → Temi → Aggiungi nuovo → **Carica tema** → scegli `giannilabbate.zip` → Installa → **Attiva**.

Il plugin wordpress-mcp non può caricare temi: questo passaggio va fatto dal pannello.

## 3. Configura il sito

Puoi farlo dal pannello oppure chiedendolo a Claude con il plugin **wordpress-mcp** (repo MSApps-Mobile/claude-plugins).

### Cosa serve

| Elemento | Valore |
|---|---|
| Categorie (i 4 temi) | `growth-hacking` · `intelligenza-artificiale` · `content-design` · `advertising-dati` |
| Pagine (slug esatto) | `blog` · `stack` · `chi-sono` · `lavora-con-me` · `cookie-policy` |
| Lettura | Homepage = pagina statica (una pagina qualsiasi, es. "Home"); Pagina articoli = **Blog** |
| Permalink | Struttura `/%postname%/` (non cambiarla); Base categorie = `temi` |

Le pagine Stack, Chi sono e Lavora con me prendono il contenuto dal tema: basta che esistano con quello slug, anche vuote.

### Con Claude + wordpress-mcp

Requisiti: WordPress 6.9+, plugin MCP Adapter installato, abilità esposte (vedi il README del plugin), password applicazione. Poi incolla a Claude, una richiesta alla volta:

1. «Elenca le categorie del sito e quanti articoli ha ciascuna.»
2. «Crea le categorie Growth Hacking (slug growth-hacking), Intelligenza Artificiale (intelligenza-artificiale), Content Design (content-design) e Advertising & Dati (advertising-dati), se non esistono. Come descrizione usa una frase breve su cosa tratta il tema.»
3. «Proponimi a quale dei 4 temi assegnare ogni articolo pubblicato, in una tabella. Non modificare nulla finché non confermo.»
4. Dopo la tua conferma: «Assegna le categorie come da tabella.»
5. «Crea come bozze le pagine Blog (slug blog), Stack (stack), Chi sono (chi-sono), Lavora con me (lavora-con-me) e Cookie policy (cookie-policy). Se Chi sono esiste già, non duplicarla.»
6. «Mostrami il contenuto attuale dell'articolo "I 10 migliori libri di Digital Marketing".» Poi sostituiscilo dall'editor con il pattern **Articolo: 10 libri di Digital Marketing** (vedi sotto): il contenuto contiene blocchi complessi ed è più sicuro inserirlo dall'editor.

Impostazioni come Lettura e Permalink cambiale dal pannello: sono passaggi da controllare con i tuoi occhi.

## 4. Completa i contenuti

Nell'editor (Aspetto → Editor) trovi tutto nella categoria di pattern **Gianni L'Abbate**. I testi evidenziati tra parentesi quadre sono segnaposto: foto, numeri, eventi, prezzi, testimonianze, nome della newsletter, link LinkedIn (nel footer, `#linkedin`). Se un dato non c'è, elimina il blocco invece di lasciarlo vuoto.

| Dove si modifica | Cosa |
|---|---|
| Pattern *Home: apertura* | titolo, foto, pulsanti |
| Pattern *Tema: …* (4) | percorso Base / Pratica / Avanzato, strumenti, CTA di ogni tema |
| Pattern *Pagina Stack* | elenco strumenti (riga = gruppo "trow") |
| Pattern *Pagina Chi sono*, *Pagina Lavora con me* | testi, numeri, servizi, FAQ |
| Template part *Header* / *Footer* | menu e link |
| Pattern *Scheda libro* | da inserire negli articoli "lista di libri" |

## 5. Moduli e avatar

- **Moduli newsletter e contatti**: funzionano con il plugin **Gianni L'Abbate Core** (zip separato). Senza plugin avvisano chi li usa di scrivere a me@giannilabbate.com.
- **Avatar animato** (home e Chi sono): ispirato al tuo Memoji. Cambia espressione ogni 3 secondi (sorriso, risata, occhi a stella, occhiolino) con lo sfondo abbinato; gli occhi seguono il puntatore; al tocco fa una faccia stupita e saluta. È un SVG disegnato nel tema: niente immagini o emoji esterne. Colori: modifica i valori `fill` nel pattern *Home: apertura*. Per usare una foto vera, sostituisci il blocco HTML dell'avatar con un blocco Immagine dentro il gruppo "photo".
- **Cache**: dalla 1.1.0 CSS e JS cambiano indirizzo a ogni modifica, così il browser non usa più la versione vecchia. Se usi un plugin di cache, svuotala dopo l'aggiornamento.

## 6. Prima del lancio

- Redirect 301 dalle vecchie categorie ai 4 temi (plugin Redirection).
- SEO: Rank Math o Yoast per title, description, sitemap, breadcrumb e dati strutturati.
- Cookie banner conforme al GDPR prima di attivare Analytics/Tag Manager.
- Svuota la cache dopo l'attivazione.

## Struttura

```
giannilabbate/
├── style.css · theme.json · functions.php · screenshot.png
├── assets/brand/   loghi SVG (colore, bianco, simbolo)
├── assets/fonts/   Bricolage Grotesque e Inter (licenza OFL)
├── assets/js/site.js
├── parts/          header, footer
├── templates/      front-page, home, index, archive, category, category-<tema> ×4,
│                   single, page, page-wide, page-stack, page-chi-sono,
│                   page-lavora-con-me, search, 404
└── patterns/       tutti i blocchi del sito, modificabili dall'editor
```
