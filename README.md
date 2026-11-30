# giannilabbate.com — tema e plugin WordPress

| Cartella | Cosa contiene |
|---|---|
| `theme/giannilabbate/` | Tema a blocchi "Gianni L'Abbate" (WordPress 6.5+, PHP 7.4+, consigliato PHP 8.4) |
| `plugin/giannilabbate-core/` | Plugin core: moduli newsletter e contatti (Brevo), SEO di base, redirect 301, pulizie |
| `tools/` | Generatore di template e pattern (`build.py`) e sorgenti dell'avatar animato |
| `.github/workflows/release.yml` | Crea gli zip di tema e plugin |
| `.github/workflows/deploy.yml` | Pubblica tema e plugin su Netsons via SSH |

Le guide d'uso sono in `theme/giannilabbate/LEGGIMI.md` e `plugin/giannilabbate-core/LEGGIMI.md`.

## Ottenere gli zip

- **Nuova versione**: aggiorna il numero di versione in `style.css` / `functions.php` (tema) o nel file del plugin, poi crea un tag `vX.Y.Z` (GitHub → Releases → *Draft a new release*). L'Action pubblica la release con `giannilabbate.zip` e `giannilabbate-core.zip`.
- **Al volo**: GitHub → Actions → *Zip tema e plugin* → *Run workflow*; gli zip si scaricano dal riepilogo dell'esecuzione.

Poi in WordPress: Aspetto → Temi → Carica tema (oppure Plugin → Aggiungi nuovo → Carica plugin) e sostituisci la versione attuale.

## Pubblicazione automatica su Netsons

`.github/workflows/deploy.yml` copia tema e plugin sul sito a ogni push su `main` che modifica `theme/` o `plugin/` (oppure a mano: Actions → *Pubblica su Netsons* → *Run workflow*). Tocca solo le due cartelle `wp-content/themes/giannilabbate` e `wp-content/plugins/giannilabbate-core`.

Configurazione, una volta sola (tutto da browser, niente terminale):

1. **cPanel Netsons** → Sicurezza → *Accesso SSH* → *Gestisci chiavi SSH* → **Genera una nuova chiave**: nome `github`, password vuota, tipo Ed25519 (o RSA 4096). Poi, nell'elenco delle chiavi pubbliche, *Gestisci* → **Autorizza**. Nell'elenco delle chiavi private, *Visualizza/Scarica* → copia il testo.
2. **GitHub** → repo → Settings → Secrets and variables → Actions → *New repository secret*, tre volte:

| Secret | Valore |
|---|---|
| `NETSONS_SSH_KEY` | il testo della chiave privata copiato al passo 1 (tutto, righe BEGIN/END comprese) |
| `NETSONS_USER` | il nome utente cPanel (in alto a destra o in *Informazioni generali*) |
| `NETSONS_HOST` | il server (*Informazioni generali* → nome host / server, es. `srv123.netsons.com`) |

3. GitHub → Actions → *Pubblica su Netsons* → **Run workflow**. Verde = fatto. Rosso = apri l'esecuzione e leggi il messaggio.

Facoltativi: `NETSONS_WP_PATH` se WordPress non è in `/home/UTENTE/public_html`; `NETSONS_PORT` se la porta SSH non è `65100`; `NETSONS_KNOWN_HOSTS` per fissare l'impronta del server.

Prima di copiare, l'Action controlla che nel percorso ci sia `wp-config.php`: se il percorso è sbagliato si ferma senza scrivere nulla.

## Rigenerare template e pattern

`templates/`, `parts/` e `patterns/` del tema sono generati da `tools/build.py`:

```bash
python3 tools/build.py theme/giannilabbate
```

Se modifichi un pattern dall'editor di WordPress, le modifiche restano nel database: riportale in `build.py` se vuoi tenerle anche qui.
