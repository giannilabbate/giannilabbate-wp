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
