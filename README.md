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

Configurazione, una volta sola:

1. **Chiave SSH** sul tuo computer: `ssh-keygen -t ed25519 -f ~/.ssh/netsons_deploy -N "" -C "github-deploy"`
2. **cPanel Netsons** → Sicurezza → *Accesso SSH* → *Gestisci chiavi SSH* → *Importa chiave*: incolla il contenuto di `netsons_deploy.pub`, poi *Gestisci* → **Autorizza**.
3. **Prova** dal terminale: `ssh -p 65100 -i ~/.ssh/netsons_deploy UTENTE@SERVER.netsons.com` (utente e server sono nel riepilogo di cPanel). Una volta dentro, `ls` ti mostra la cartella del sito (di solito `public_html`).
4. **Impronta del server**: `ssh-keyscan -p 65100 SERVER.netsons.com`
5. **GitHub** → repo → Settings → Secrets and variables → Actions → *New repository secret*:

| Secret | Valore |
|---|---|
| `NETSONS_HOST` | es. `srv123.netsons.com` |
| `NETSONS_USER` | utente cPanel |
| `NETSONS_SSH_KEY` | tutto il contenuto di `~/.ssh/netsons_deploy` (la chiave privata) |
| `NETSONS_KNOWN_HOSTS` | l'output del passo 4 |
| `NETSONS_WP_PATH` | percorso assoluto di WordPress, es. `/home/utente/public_html` |
| `NETSONS_PORT` | facoltativo, predefinito `65100` |

6. Lancia a mano la prima esecuzione e controlla il sito. Se usi un plugin di cache, svuotala dopo ogni pubblicazione.

Prima di copiare, l'Action controlla che nel percorso ci sia `wp-config.php`: se il percorso è sbagliato si ferma senza scrivere nulla.

## Rigenerare template e pattern

`templates/`, `parts/` e `patterns/` del tema sono generati da `tools/build.py`:

```bash
python3 tools/build.py theme/giannilabbate
```

Se modifichi un pattern dall'editor di WordPress, le modifiche restano nel database: riportale in `build.py` se vuoi tenerle anche qui.
