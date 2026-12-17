# Gianni L'Abbate Core — plugin

Le funzioni del sito stanno qui, la grafica nel tema. Se un giorno cambi tema, moduli, iscritti e redirect restano.

## Installazione
Plugin → Aggiungi nuovo → **Carica plugin** → `giannilabbate-core.zip` → Attiva. Nel menu compare **Gianni L'Abbate**.

## Cosa fa

| Funzione | Dettaglio |
|---|---|
| **Configurazione del sito** | Scheda con checklist ✓/✗ e pulsante "Configura il sito": crea le 4 categorie-tema e le pagine mancanti (Home, Blog, Stack, Chi sono, Lavora con me, Cookie policy in bozza), imposta homepage statica + pagina Blog e base categorie `temi`. Non cancella né riscrive contenuti e non tocca i permalink degli articoli. |
| **Modulo contatti** | Riceve il modulo di "Lavora con me", lo salva in **Richieste di contatto** (con email, azienda, servizio, data del consenso) e ti manda un'email con "Rispondi a" impostato sul mittente. |
| **Newsletter** | Salva ogni iscritto in **Iscritti newsletter** (esportabili in CSV). Con Brevo configurato aggiunge il contatto alla lista; con un modello di doppio opt-in invia prima l'email di conferma (consigliato). |
| **Anti-spam** | Campo trappola invisibile, tempo minimo di compilazione, massimo 5 invii l'ora per indirizzo IP. |
| **SEO di base** | Meta description, Open Graph/Twitter, dati strutturati (Person, WebSite, BlogPosting, Breadcrumb), noindex su ricerca e 404. Si spegne da solo se usi Yoast, Rank Math, AIOSEO, SEOPress o The SEO Framework. |
| **Redirect 301** | Regole modificabili (`/vecchio/ -> /nuovo/`, anche `/tag/* -> /blog/`). Scattano solo su indirizzi che darebbero 404, quindi non creano loop. |
| **Pulizia** | Emoji del dispositivo al posto di quelle di WordPress (necessario per l'avatar animato), niente meta generator, niente pingback XML-RPC. |

## Da configurare (Gianni L'Abbate → Impostazioni)
1. **Email** che riceve le richieste.
2. **Brevo**: chiave API (meglio in `wp-config.php`: `define( 'GL_BREVO_API_KEY', '…' );`), ID lista e, consigliato, ID del modello di doppio opt-in.
3. **Immagine di condivisione** 1200×630 e **profili social** (LinkedIn incluso).
4. Controlla le **regole di redirect**: quelle predefinite sono ipotesi sui vecchi indirizzi; verifica in Search Console quali URL hanno traffico.

Se le email di notifica non arrivano, installa un plugin SMTP (es. WP Mail SMTP): molti hosting non spediscono con la funzione mail di PHP.

## Privacy
Le richieste e gli iscritti sono contenuti privati, visibili solo agli amministratori. Ricordati di citare nell'informativa privacy: modulo contatti, newsletter (e Brevo come responsabile del trattamento, se lo usi), tempi di conservazione. Disattivando il plugin i dati restano nel database.

## Endpoint (per sviluppatori)
`POST /wp-json/gl/v1/newsletter` · `POST /wp-json/gl/v1/contatto` (JSON). Il tema li trova tramite `window.glCore.rest`.

## Libri e link di affiliazione Amazon (dalla 1.1.0)

- **Aggiungere libri**: Bacheca → **Libri → Aggiungi da Amazon**. Incolla uno o più link (uno per riga, vanno bene anche amzn.eu / amzn.to), scegli il tema, premi "Aggiungi libri". Per ogni link il plugin ricava il codice ASIN, crea il link di affiliazione e compila titolo, autore, anno e copertina da Google Books / Open Library (gratuiti, senza chiave). Poi apri il libro e scrivi due righe in "Perché lo consiglio".
- **eBook Kindle** (codice che inizia con B0…): non hanno ISBN, quindi i dati vanno inseriti a mano; il libro resta in bozza finché non lo completi. Meglio usare il link dell'edizione cartacea.
- **Link di affiliazione**: `https://www.amazon.it/dp/ASIN/?tag=ID`. L'ID di monitoraggio (lbbgnn491-21) è in Gianni L'Abbate → Impostazioni → Affiliazione Amazon. Con "Aggiungi il mio ID a tutti i link Amazon negli articoli" il tag viene aggiunto anche ai link già presenti nei post; i link brevi amzn.to restano come sono. Se tieni attivo un altro plugin di affiliazione che riscrive i link, spegni una delle due funzioni.
- **Informativa Amazon**: compare in automatico sotto le liste e in fondo agli articoli che contengono link Amazon.
- **Pagina Libri** (/libri/): per ogni tema i primi 4 libri e il link alla pagina del tema, più gli articoli delle categorie dei libri.
- **Pagine dei temi** (/libri/growth-hacking/ …): pagine indicizzabili, una per tema, con titolo "I migliori libri di <tema>", introduzione, tutti i libri, articoli collegati, dati strutturati (ItemList di Book, breadcrumb) e presenza nella sitemap. L'introduzione è la **descrizione del tema** (Libri → Temi dei libri → modifica): scrivila bene, è il testo che Google legge per primo e la meta description.
- **Articoli della categoria Libri**: mantengono il loro indirizzo, escono dal Blog, compaiono nella pagina Libri e hanno il percorso Home / Libri. Se gli assegni anche la categoria-tema (es. Growth Hacking), compaiono pure in /libri/growth-hacking/ sotto "Articoli sui libri di …".
- **Lista in un articolo**: blocco Shortcode con `[gl_libri tema="growth-hacking" max="5"]` (max facoltativo).
- **Ordine**: nel libro, Attributi → Ordine (0 = primo); a parità, i più recenti prima.
- **Temi dei libri**: Libri → Temi dei libri (aggiungi, rinomina, scrivi una descrizione che appare sotto il titolo della lista).

## Formati del blog

Guide, Articoli e Riflessioni: si scelgono nell'editor dell'articolo (pannello "Formati"). Ogni formato ha la sua pagina (/formato/guide/ …) e compare come filtro nel Blog. Gli articoli senza formato diventano "Articoli" (la configurazione guidata li sistema in un colpo). Gli articoli delle categorie dei libri (Impostazioni → Categorie dei libri) escono dal Blog e dalla home e vanno nella pagina Libri.

## Copertine direttamente da Amazon (Creators API, dalla 1.3.0)

La Creators API è l'API ufficiale di Amazon Associates (dal 2026 sostituisce la PA-API 5). Con le credenziali, ogni libro prende da Amazon copertina, titolo, autore e anno.

1. Amazon Associates (programma-affiliazione.amazon.it) → **Strumenti → Creators API** → crea le credenziali (versione 3.x). Copia **Credential ID** e **Credential Secret**.
2. WordPress → **Gianni L'Abbate → Impostazioni → Affiliazione Amazon e libri** → incolla le due credenziali → Salva.
   In alternativa, più sicuro: in wp-config.php `define( 'GL_AMAZON_CREDENTIAL_ID', '…' );` e `define( 'GL_AMAZON_CREDENTIAL_SECRET', '…' );`.
3. Premi **Prova e aggiorna le copertine**: se funziona, tutti i libri prendono subito la copertina di Amazon.

Regole rispettate in automatico: l'immagine resta sui server di Amazon (non viene copiata nella libreria media) e i dati vengono aggiornati ogni giorno. Se Amazon smette di fornire un prodotto, il libro torna alla copertina salvata.

Requisito di Amazon: l'account deve essere abilitato alla Creators API (di solito servono vendite qualificate recenti). Se non lo è, il pulsante di prova lo dice e il plugin continua a usare Google Books / Open Library.

## Articoli: editor classico e due layout (dalla 1.4.0)

Gli articoli si scrivono con l'**editor classico** (si può tornare a Gutenberg da Impostazioni → Articoli).

- **Guide e articoli** (layout classico): percorso, pillole formato e categoria, titolo, riassunto come sottotitolo, firma con avatar, data, "aggiornato il" e minuti di lettura, immagine in evidenza, testo con indice laterale automatico (dai titoli H2), tag, pulsanti di condivisione, box autore e "Continua a leggere".
- **Articoli sui libri**: si attiva da solo per gli articoli nelle categorie dei libri (Impostazioni → Categorie dei libri). Stesso layout, con indice "I libri", box "Manca un libro?", altre liste di libri.

### Aggiungere un libro in un articolo

Nell'editor, accanto ad "Aggiungi media", c'è **Aggiungi libro**: incolla il link Amazon (o scegli un libro già presente), titolo e autore se vuoi, per chi è, perché lo consigli → **Inserisci la scheda**. Nel testo compare:

```
[libro link="https://amzn.eu/d/…" per="chi parte da zero"]Perché lo consiglio.[/libro]
```

Sul sito diventa la scheda numerata con copertina, autore, livello e pulsante Amazon con il tuo ID. Quando salvi l'articolo, i libri nuovi entrano anche nella sezione Libri (tema preso dalle categorie dell'articolo, altrimenti Digital Marketing).

### Il modo più semplice (dalla 1.5.0)

Incolla il link Amazon del libro **da solo su una riga** dell'articolo (come si fa con un video di YouTube): sul sito, e anche nell'anteprima dell'editor in modalità Visuale, diventa la scheda numerata. Il commento lo scrivi come un normale paragrafo sotto. "Per chi è" si prende dalla scheda del libro in Libri; per scriverlo solo in quell'articolo, o per inserire titolo e autore a mano, usa il pulsante "Aggiungi libro".

Box autore di altri plugin (es. "Member since… / Edit my profile") vengono tolti dagli articoli: resta solo quello del tema. Si può disattivare in Impostazioni → Articoli.

## Dalla 1.6.0

Tolti i livelli di lettura (Base / Intermedio / Avanzato) da schede, filtri, finestra "Aggiungi libro" e pagine. Gli shortcode vecchi con `livello="…"` continuano a funzionare: il livello viene semplicemente ignorato.

## Progetti web: pagina nascosta (dalla 1.7.0)

- Pagina **/progetti/**: non compare nei menu, nelle sitemap (WordPress, Yoast, Rank Math) e nella ricerca, ed è `noindex, nofollow`. La vede solo chi ha il link.
- Bacheca → **Progetti web**: un progetto per sito, con indirizzo, "cosa ho fatto", anno, breve descrizione (riassunto) e categoria. Ordine con Attributi → Ordine.
- **Screenshot automatici**: desktop (1440×900) e telefono (390×844), generati dal servizio mShots di WordPress.com e salvati nella libreria media. La prima volta servono alcuni minuti; finché non sono pronti la pagina li carica direttamente da mShots. Per rifarli: apri il progetto → "Rifai gli screenshot". Per usare un'immagine tua: immagine in evidenza.
- I 15 siti iniziali sono già caricati in 5 categorie (Ospitalità, Ristorazione e locali, Salute benessere e cura, Personal brand, Associazioni e non profit): le categorie si cambiano da Progetti web → Categorie.
