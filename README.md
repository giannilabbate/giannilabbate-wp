# giannilabbate.com — tema e plugin WordPress

| Cartella | Cosa contiene |
|---|---|
| `theme/giannilabbate/` | Tema a blocchi "Gianni L'Abbate" (WordPress 6.5+, PHP 7.4+, consigliato PHP 8.4) |
| `plugin/giannilabbate-core/` | Plugin core: moduli newsletter e contatti (Brevo), SEO di base, redirect 301, pulizie |
| `tools/` | Generatore di template e pattern (`build.py`) e sorgenti dell'avatar animato |
| `.github/workflows/release.yml` | Crea gli zip di tema e plugin |

Le guide d'uso sono in `theme/giannilabbate/LEGGIMI.md` e `plugin/giannilabbate-core/LEGGIMI.md`.

## Ottenere gli zip

- **Nuova versione**: aggiorna il numero di versione in `style.css` / `functions.php` (tema) o nel file del plugin, poi crea un tag `vX.Y.Z` (GitHub → Releases → *Draft a new release*). L'Action pubblica la release con `giannilabbate.zip` e `giannilabbate-core.zip`.
- **Al volo**: GitHub → Actions → *Zip tema e plugin* → *Run workflow*; gli zip si scaricano dal riepilogo dell'esecuzione.

Poi in WordPress: Aspetto → Temi → Carica tema (oppure Plugin → Aggiungi nuovo → Carica plugin) e sostituisci la versione attuale.

## Rigenerare template e pattern

`templates/`, `parts/` e `patterns/` del tema sono generati da `tools/build.py`:

```bash
python3 tools/build.py theme/giannilabbate
```

Se modifichi un pattern dall'editor di WordPress, le modifiche restano nel database: riportale in `build.py` se vuoi tenerle anche qui.
