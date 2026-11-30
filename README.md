# giannilabbate.com — tema e plugin WordPress

| Cartella | Cosa contiene |
|---|---|
| `theme/giannilabbate/` | Tema a blocchi "Gianni L'Abbate" (WordPress 6.5+, PHP 7.4+, consigliato PHP 8.4) |
| `plugin/giannilabbate-core/` | Plugin core: moduli newsletter e contatti (Brevo), SEO di base, redirect 301, pulizie |
| `tools/` | Generatore di template e pattern (`build.py`) e sorgenti dell'avatar animato |
| `.github/workflows/release.yml` | Crea gli zip di tema e plugin |
| `.github/workflows/deploy.yml` | Pubblica tema e plugin su Netsons via FTPS |

Le guide d'uso sono in `theme/giannilabbate/LEGGIMI.md` e `plugin/giannilabbate-core/LEGGIMI.md`.

## Ottenere gli zip

- **Nuova versione**: aggiorna il numero di versione in `style.css` / `functions.php` (tema) o nel file del plugin, poi crea un tag `vX.Y.Z` (GitHub → Releases → *Draft a new release*). L'Action pubblica la release con `giannilabbate.zip` e `giannilabbate-core.zip`.
- **Al volo**: GitHub → Actions → *Zip tema e plugin* → *Run workflow*; gli zip si scaricano dal riepilogo dell'esecuzione.

Poi in WordPress: Aspetto → Temi → Carica tema (oppure Plugin → Aggiungi nuovo → Carica plugin) e sostituisci la versione attuale.

## Pubblicazione automatica su Netsons

`.github/workflows/deploy.yml` copia tema e plugin sul sito via FTP cifrato (FTPS) a ogni push su `main` che modifica `theme/` o `plugin/` (oppure a mano: Actions → *Pubblica su Netsons* → *Run workflow*). Copia solo i file cambiati.

Configurazione, una volta sola:

1. **cPanel Netsons** → File → **Account FTP** → *Aggiungi account FTP*:
   - Accesso: `github`
   - Password: generala con il pulsante e copiala
   - Directory: `public_html/wp-content` (la cartella `wp-content` del tuo WordPress)
   Così l'account vede solo `wp-content` e non il resto del sito.
2. Nella stessa pagina, accanto al nuovo account → *Configura client FTP*: annota il **server** (es. `ftp.giannilabbate.com` o `srvXXX.netsons.com`) e il **nome utente completo** (es. `github@giannilabbate.com`).
3. **GitHub** → repo → Settings → Secrets and variables → Actions → *New repository secret*, tre volte:

| Secret | Valore |
|---|---|
| `FTP_SERVER` | il server del passo 2 |
| `FTP_USERNAME` | il nome utente completo del passo 2 |
| `FTP_PASSWORD` | la password del passo 1 |

4. GitHub → Actions → *Pubblica su Netsons* → **Run workflow**. Verde = fatto.

Se fallisce con un errore di certificato o TLS, prova come server il nome `srvXXX.netsons.com` mostrato in cPanel; come ultima risorsa aggiungi il secret `FTP_PROTOCOL` con valore `ftp` (non cifrato, sconsigliato).

## Rigenerare template e pattern

`templates/`, `parts/` e `patterns/` del tema sono generati da `tools/build.py`:

```bash
python3 tools/build.py theme/giannilabbate
```

Se modifichi un pattern dall'editor di WordPress, le modifiche restano nel database: riportale in `build.py` se vuoi tenerle anche qui.
