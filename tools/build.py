"""Genera template, parti e pattern del tema giannilabbate (markup a blocchi)."""
import json, os, sys

ROOT = sys.argv[1]
AVATAR = open(os.path.join(os.path.dirname(os.path.abspath(__file__)), 'avatar.html'), encoding='utf-8').read()
os.makedirs(os.path.join(ROOT, 'templates'), exist_ok=True)
os.makedirs(os.path.join(ROOT, 'parts'), exist_ok=True)
os.makedirs(os.path.join(ROOT, 'patterns'), exist_ok=True)

# ---------------------------------------------------------------- helpers
def A(d):
    return (' ' + json.dumps(d, ensure_ascii=False, separators=(',', ':'))) if d else ''

def G(inner, cls=None, tag='div', anchor=None):
    a = {}
    if tag != 'div': a['tagName'] = tag
    if anchor: a['anchor'] = anchor
    if cls: a['className'] = cls
    c = 'wp-block-group' + (' ' + cls if cls else '')
    i = f' id="{anchor}"' if anchor else ''
    return f'<!-- wp:group{A(a)} -->\n<{tag}{i} class="{c}">{inner}</{tag}>\n<!-- /wp:group -->\n'

def P(html, cls=None):
    a = {'className': cls} if cls else {}
    c = f' class="{cls}"' if cls else ''
    return f'<!-- wp:paragraph{A(a)} -->\n<p{c}>{html}</p>\n<!-- /wp:paragraph -->\n'

def H(text, level=2, cls=None, anchor=None):
    a = {}
    if level != 2: a['level'] = level
    if anchor: a['anchor'] = anchor
    if cls: a['className'] = cls
    c = 'wp-block-heading' + (' ' + cls if cls else '')
    i = f' id="{anchor}"' if anchor else ''
    return f'<!-- wp:heading{A(a)} -->\n<h{level}{i} class="{c}">{text}</h{level}>\n<!-- /wp:heading -->\n'

def BTN(text, href, style=None):
    a = {'className': f'is-style-{style}'} if style else {}
    c = 'wp-block-button' + (f' is-style-{style}' if style else '')
    return f'<!-- wp:button{A(a)} -->\n<div class="{c}"><a class="wp-block-button__link wp-element-button" href="{href}">{text}</a></div>\n<!-- /wp:button -->\n'

def BTNS(*btns, cls=None):
    a = {'className': cls} if cls else {}
    c = 'wp-block-buttons' + (' ' + cls if cls else '')
    return f'<!-- wp:buttons{A(a)} -->\n<div class="{c}">' + ''.join(BTN(*b) for b in btns) + '</div>\n<!-- /wp:buttons -->\n'

def LI(html):
    return f'<!-- wp:list-item -->\n<li>{html}</li>\n<!-- /wp:list-item -->\n'

def LIST(items, cls=None, ordered=False):
    a = {}
    if ordered: a['ordered'] = True
    if cls: a['className'] = cls
    tag = 'ol' if ordered else 'ul'
    c = 'wp-block-list' + (' ' + cls if cls else '')
    return f'<!-- wp:list{A(a)} -->\n<{tag} class="{c}">' + ''.join(LI(i) for i in items) + f'</{tag}>\n<!-- /wp:list -->\n'

def IMG(src, alt, cls=None, href=None):
    a = {}
    if href: a['linkDestination'] = 'custom'; a['href'] = href
    if cls: a['className'] = cls
    c = 'wp-block-image' + (' ' + cls if cls else '')
    img = f'<img src="{src}" alt="{alt}"/>'
    if href: img = f'<a href="{href}">{img}</a>'
    attrs = A(a)
    return f'<!-- wp:image{attrs} -->\n<figure class="{c}">{img}</figure>\n<!-- /wp:image -->\n'

def HTML(raw):
    return f'<!-- wp:html -->\n{raw}\n<!-- /wp:html -->\n'

def PAT(slug):
    return f'<!-- wp:pattern {{"slug":"giannilabbate/{slug}"}} /-->\n'

def DET(q, a_html):
    return ('<!-- wp:details -->\n<details class="wp-block-details"><summary>' + q + '</summary>'
            + P(a_html) + '</details>\n<!-- /wp:details -->\n')

def ph(t):
    return f'<mark class="ph">{t}</mark>'

def asset(p):
    return f"<?php echo giannilabbate_asset( '{p}' ); ?>"

def cat(s):
    return f"<?php echo giannilabbate_cat_url( '{s}' ); ?>"

def fmt(s):
    return f"<?php echo giannilabbate_term_url( 'gl_formato', '{s}', 'formato' ); ?>"

def page(s):
    return f"<?php echo giannilabbate_page_url( '{s}' ); ?>"

BLOG = "<?php echo giannilabbate_blog_url(); ?>"
HOME = "<?php echo esc_url( home_url( '/' ) ); ?>"

def QUERY(per_page=6, inherit=False, qid=1, pagination=False, cls='post-grid'):
    q = {"perPage": per_page, "pages": 0, "offset": 0, "postType": "post", "order": "desc",
         "orderBy": "date", "author": "", "search": "", "exclude": [], "sticky": "", "inherit": inherit}
    a = {"queryId": qid, "query": q, "className": cls}
    card = G(G('\n<!-- wp:post-terms {"term":"gl_formato","className":"formato"} /-->\n'
               '<!-- wp:post-terms {"term":"category"} /-->\n', cls='post-tax')
             + '<!-- wp:post-title {"isLink":true,"level":3} /-->\n'
             '<!-- wp:post-date {"className":"meta"} /-->\n', cls='post')
    pag = ''
    if pagination:
        pag = ('<!-- wp:query-pagination -->\n'
               '<!-- wp:query-pagination-previous {"label":"← Precedenti"} /-->\n'
               '<!-- wp:query-pagination-numbers /-->\n'
               '<!-- wp:query-pagination-next {"label":"Successivi →"} /-->\n'
               '<!-- /wp:query-pagination -->\n')
    nores = ('<!-- wp:query-no-results -->\n' + P('Non ci sono ancora articoli qui.', 'muted')
             + '<!-- /wp:query-no-results -->\n')
    return (f'<!-- wp:query{A(a)} -->\n<div class="wp-block-query {cls}">'
            '<!-- wp:post-template -->\n' + card + '<!-- /wp:post-template -->\n'
            + pag + nores + '</div>\n<!-- /wp:query -->\n')

def write(rel, content):
    path = os.path.join(ROOT, rel)
    os.makedirs(os.path.dirname(path), exist_ok=True)
    with open(path, 'w', encoding='utf-8') as f:
        f.write(content)

def pattern(slug, title, body, inserter=True, desc=''):
    head = ("<?php\n/**\n"
            f" * Title: {title}\n"
            f" * Slug: giannilabbate/{slug}\n"
            " * Categories: giannilabbate\n"
            + (f" * Description: {desc}\n" if desc else '')
            + ("" if inserter else " * Inserter: no\n")
            + " */\n?>\n")
    write(f'patterns/{slug}.php', head + body)

THEMES = [
    dict(slug='growth-hacking', name='Growth Hacking', short='Growth', n='01', tc='tc-growth', band='band-navy',
         sub='Esperimenti, funnel e growth loop per crescere senza sprecare budget.',
         intro='Come progetto esperimenti, leggo i funnel e costruisco growth loop che portano clienti in modo ripetibile. Metodo prima degli hack.',
         title='Growth Hacking', ntools='7',
         levels=[('Base', 'Se il growth hacking ti sembra una parola di moda: cosa è davvero e da dove partire.',
                  [('[Growth hacking: cos’è davvero, senza hype]', 'Definizione, mentalità e cosa non è.'),
                   ('[Il funnel AARRR spiegato con un caso reale]', 'Acquisizione, attivazione, retention, referral, ricavi.'),
                   ('I migliori libri sul Growth Hacking', 'Le letture da cui partire.')]),
                 ('Pratica', 'Se vuoi far partire i primi esperimenti con il tuo team.',
                  [('[Come scrivo un’ipotesi di esperimento]', 'Il template che uso con i clienti.'),
                   ('[A/B test con GrowthBook, passo passo]', 'Dalla configurazione alla lettura dei risultati.'),
                   ('[ICE score: dare priorità alle idee]', 'Impatto, fiducia, facilità: come ordinarle.')]),
                 ('Avanzato', 'Se cerchi crescita che si alimenta da sola.',
                  [('[Growth loop: cos’è e come costruirne uno]', 'Dal funnel lineare al ciclo che si rinforza.'),
                   ('[Retention prima dell’acquisizione]', 'Perché la crescita parte da chi resta.'),
                   ('[Product-led growth per servizi]', 'Applicare il PLG anche se non vendi software.')])],
         tools=[('GrowthBook', 'A/B test e feature flag per validare ogni idea.'), ('PostHog', 'Analytics di prodotto, funnel e session replay.'),
                ('Hotjar', 'Heatmap e registrazioni per capire dove si blocca l’utente.'), ('Google Analytics 4', 'Misurare cosa succede sul sito.'),
                ('Looker Studio', 'Report chiari per clienti e team.'), ('Google Tag Manager', 'Tutti i tag in un posto solo.')],
         book='I migliori libri sul Growth Hacking', work='Growth audit e roadmap di esperimenti a 90 giorni.'),
    dict(slug='intelligenza-artificiale', name='Intelligenza Artificiale', short='IA', n='02', tc='tc-ia', band='band-coral',
         sub='Prompt, agenti e flussi di lavoro con l’IA per team di marketing.',
         intro='Come uso l’IA ogni giorno per ricerca, scrittura, creatività e analisi. Guide pratiche, prompt testati e flussi di lavoro che puoi copiare nel tuo team.',
         title='Intelligenza Artificiale per il marketing', ntools='10',
         levels=[('Base', 'Se l’IA la usi poco o in modo sparso: le basi per farla lavorare bene.',
                  [('[Cos’è un buon prompt (e perché il tuo non funziona)]', 'Contesto, ruolo, esempi: la struttura che uso sempre.'),
                   ('[ChatGPT, Claude o Gemini: quale per cosa]', 'Un confronto pratico per i compiti di marketing.'),
                   ('[10 compiti di marketing da delegare oggi all’IA]', 'Ricerca, bozze, riassunti, idee: da dove iniziare.')]),
                 ('Pratica', 'Se la usi ogni giorno e vuoi metodo: flussi ripetibili per il team.',
                  [('[Il mio flusso IA per scrivere un articolo]', 'Dalla ricerca alla revisione, con i prompt che uso.'),
                   ('[Creatività per le ads con l’IA]', 'Varianti di copy e immagini da testare in campagna.'),
                   ('[Analizzare i dati di campagna con l’IA]', 'Dal file esportato agli insight, senza formule.')]),
                 ('Avanzato', 'Se vuoi automatizzare: agenti, integrazioni e visibilità nelle risposte IA.',
                  [('[Agenti IA per il marketing: cosa funziona oggi]', 'Casi d’uso reali e limiti da conoscere.'),
                   ('[Automazioni con n8n e IA]', 'Collegare strumenti e modelli in flussi che girano da soli.'),
                   ('[AEO: farsi trovare nelle risposte delle IA]', 'Come cambia la SEO quando le risposte le dà un modello.')])],
         tools=[('Claude', 'Strategia, scrittura lunga e analisi di documenti.'), ('ChatGPT', 'Brainstorming, varianti di copy, analisi dati veloci.'),
                ('Perplexity', 'Ricerca con fonti citate.'), ('NotebookLM', 'Studiare report e materiali lunghi.'),
                ('Nano Banana', 'Immagini e mockup per contenuti e ads.'), ('n8n', 'Automazioni che collegano strumenti e modelli IA.')],
         book='I 10 migliori libri sull’Intelligenza Artificiale (2026)', work='Workshop di una giornata sull’IA per il tuo team marketing.'),
    dict(slug='content-design', name='Content Design', short='Content Design', n='03', tc='tc-content', band='band-block',
         sub='Contenuti progettati per chi li legge: struttura, parole, formati.',
         intro='Il content design parte da chi legge e da cosa deve fare, poi sceglie parole, struttura e formato. Qui trovi metodo, esempi e strumenti.',
         title='Content Design', ntools='6',
         levels=[('Base', 'Se scrivi per il web e vuoi farti leggere.',
                  [('[Content design: scrivere per chi legge davvero]', 'Cos’è e perché cambia il modo di scrivere.'),
                   ('5 libri sul copywriting da non perdere', 'Le letture che consiglio sempre.'),
                   ('[Scrivere titoli che si leggono (e si cliccano)]', 'Chiarezza prima della creatività.')]),
                 ('Pratica', 'Se produci contenuti con regolarità.',
                  [('[Il brief di contenuto che uso con i clienti]', 'Pubblico, obiettivo, messaggio, formato.'),
                   ('[Un articolo, dieci formati]', 'Riusare un contenuto lungo su social, newsletter e video.'),
                   ('[Template Figma e Canva per contenuti social]', 'Coerenza visiva senza rifare tutto ogni volta.')]),
                 ('Avanzato', 'Se gestisci un sistema di contenuti.',
                  [('[Design system per contenuti]', 'Tono di voce, componenti e regole condivise.'),
                   ('[Misurare un contenuto oltre i like]', 'Metriche che dicono se ha funzionato.'),
                   ('[Contenuti pensati anche per le IA]', 'Struttura e chiarezza per essere citati.')])],
         tools=[('Figma', 'Progettare pagine, template e sistemi visivi.'), ('Canva', 'Contenuti social e creatività in volume.'),
                ('Framer', 'Landing page pubblicate in poche ore.'), ('Adobe Firefly', 'Immagini generate per uso commerciale.'),
                ('CapCut', 'Montaggio video verticali e sottotitoli.'), ('Opus Clip', 'Clip brevi da video lunghi.')],
         book='5 libri sul copywriting da non perdere', work='Revisione dei contenuti e linee guida editoriali per il tuo brand.'),
    dict(slug='advertising-dati', name='Advertising &amp; Dati', short='Advertising', n='04', tc='tc-adv', band='band-line',
         sub='Campagne Meta, Google e TikTok misurate con tracciamento solido.',
         intro='Campagne a pagamento costruite su dati affidabili: tracciamento, struttura, creatività e lettura dei risultati.',
         title='Advertising &amp; Dati', ntools='8',
         levels=[('Base', 'Se stai iniziando a investire in pubblicità online.',
                  [('Fare pubblicità su Instagram: la guida completa', 'Pubblico, budget e prima campagna.'),
                   ('TikTok Ads: guida completa alla pubblicità su TikTok', 'Formati e impostazione delle campagne.'),
                   ('Come installare il Pixel di Facebook', 'La base del tracciamento per Meta.')]),
                 ('Pratica', 'Se gestisci già campagne e vuoi migliorarle.',
                  [('[Conversions API: perché il Pixel non basta più]', 'Tracciamento lato server spiegato semplice.'),
                   ('[Testare le creatività su Meta con metodo]', 'Struttura dei test e lettura dei risultati.'),
                   ('[Performance Max senza perdere il controllo]', 'Segnali, asset e cosa guardare.')]),
                 ('Avanzato', 'Se lavori su budget importanti e più canali.',
                  [('[Attribuzione nel 2026: cosa possiamo ancora misurare]', 'Modelli, limiti e scelte pratiche.'),
                   ('[Report con Looker Studio che i clienti leggono]', 'Dalla dashboard alla decisione.'),
                   ('[Incrementality test per PMI]', 'Capire cosa porta davvero risultati.')])],
         tools=[('Meta Ads', 'Campagne Facebook e Instagram, dal test allo scale.'), ('Google Ads', 'Search, Performance Max e Demand Gen.'),
                ('TikTok Ads', 'Campagne native con creatività verticali.'), ('LinkedIn Ads', 'Lead generation B2B.'),
                ('Google Analytics 4', 'Misurare cosa succede sul sito.'), ('Meta Conversions API', 'Tracciamento lato server per le campagne Meta.')],
         book='I 10 migliori libri di Digital Marketing (2026)', work='Audit di account pubblicitari e tracciamento.'),
]

def txt(t):
    """Segnaposto tra parentesi quadre → evidenziati."""
    import re
    return re.sub(r'\[([^\]]+)\]', lambda m: ph('[' + m.group(1) + ']'), t)

# ---------------------------------------------------------------- header / footer
nav_links = [('Temi', cat('intelligenza-artificiale')), ('Blog', BLOG), ('Libri', page('libri')), ('Stack', page('stack')),
             ('Newsletter', HOME + '#newsletter'), ('Chi sono', page('chi-sono'))]
nav = ('<!-- wp:navigation {"overlayMenu":"mobile","className":"nav","layout":{"type":"flex","justifyContent":"right","flexWrap":"wrap"}} -->\n'
       + ''.join('<!-- wp:navigation-link {"label":"%s","url":"%s","kind":"custom"} /-->\n' % (l, u) for l, u in nav_links)
       + '<!-- wp:navigation-link {"label":"Lavora con me","url":"%s","kind":"custom","className":"menu-cta"} /-->\n' % page('lavora-con-me')
       + '<!-- /wp:navigation -->\n')
logo = G(IMG(asset('assets/brand/logo-color.svg'), 'giannilabbate', 'logo-l', HOME)
         + IMG(asset('assets/brand/logo-white.svg'), 'giannilabbate', 'logo-d', HOME), cls='site-logo')
pattern('header', 'Header', G(G(logo + nav, cls='wrap head-row'), cls='site-header'), inserter=False)

foot = G(
    G(IMG(asset('assets/brand/logo-white.svg'), 'giannilabbate')
      + P('Growth, intelligenza artificiale e content design per il marketing che si misura.', 'on-block-muted')
      + HTML('<div class="copy-row"><span style="font-weight:600;user-select:all">me@giannilabbate.com</span><button class="copy-btn" type="button" data-copy="me@giannilabbate.com">Copia email</button></div>'),
      cls='foot-brand')
    + G(P('Temi', 'lbl') + ''.join(P(f'<a href="{cat(t["slug"])}">{t["name"]}</a>') for t in THEMES), cls='foot-col')
    + G(P('Risorse', 'lbl') + P(f'<a href="{BLOG}">Blog</a>') + P(f'<a href="{page("libri")}">Libri</a>') + P(f'<a href="{page("stack")}">Stack</a>')
        + P(f'<a href="{HOME}#newsletter">Newsletter</a>') + P(f'<a href="{page("chi-sono")}">Press kit</a>'), cls='foot-col')
    + G(P('Gianni', 'lbl') + P(f'<a href="{page("chi-sono")}">Chi sono</a>') + P(f'<a href="{page("lavora-con-me")}">Lavora con me</a>')
        + P('<a href="#linkedin">LinkedIn</a>') + P('<a href="https://instagram.com/giannilabbate">Instagram</a>'), cls='foot-col'),
    cls='wrap foot-grid')
foot_base = G(P('© <?php echo esc_html( gmdate( \'Y\' ) ); ?> Gianni L’Abbate · P. IVA ' + ph('[numero]'))
              + P(f'<a href="{page("privacy-policy")}">Privacy</a> · <a href="{page("cookie-policy")}">Cookie</a> · Alcuni link sono affiliati'),
              cls='wrap foot-base')
pattern('footer', 'Footer', G(foot + foot_base, cls='site-footer'), inserter=False)

write('parts/header.html', PAT('header'))
write('parts/footer.html', PAT('footer'))

# ---------------------------------------------------------------- home patterns
hero = G(
    G(P('<span class="chip chip-growth">Growth Hacking</span> <span class="chip chip-ia">Intelligenza Artificiale</span> <span class="chip chip-content">Content Design</span>', 'chips')
      + H('Il marketing che cresce <span class="hl-navy">si progetta</span>, si misura e <span class="hl-coral">si racconta.</span>', 1, 'd1 mt-m')
      + P('Sono Gianni L’Abbate, digital marketing strategist. Aiuto aziende e team a crescere con metodo: esperimenti rapidi, intelligenza artificiale usata bene, contenuti progettati per chi li legge.', 'lead mt-m')
      + BTNS(('Iscriviti alla newsletter', '#newsletter', None), ('Lavora con me', page('lavora-con-me'), 'ghost'), cls='mt-l'),
      cls='hero-main')
    + G(G(HTML(AVATAR), cls='photo has-avatar')
        + G(IMG(asset('assets/brand/mark-navy.svg'), '', 'logo-l') + IMG(asset('assets/brand/mark-white.svg'), '', 'logo-d')
            + P('<strong style="font-family:var(--display);font-size:22px">' + ph('[N]') + '</strong><br>lettori della newsletter', 'small'), cls='float'),
        cls='hero-side'),
    cls='wrap hero')
pattern('hero-home', 'Home: apertura', hero)

pattern('proof-bar', 'Fascia "Ne ho parlato a"', G(G(
    P('Ne ho parlato a', 'small') + P(ph('[Evento]')) + P(ph('[Università / Master]')) + P(ph('[Testata]')) + P(ph('[Podcast]')) + P(ph('[Azienda cliente]')),
    cls='wrap'), cls='proof', tag='section'))

cards = ''.join(G(P(t['n']) + P(t['name'], 'tname') + P(t['sub'], 'muted' if t['tc'] == 'tc-adv' else None)
                  + P(f'<a href="{cat(t["slug"])}">Esplora →</a>', 'go stretch'), cls=f'theme-card {t["tc"]}') for t in THEMES)
pattern('temi-grid', 'Home: i quattro temi', G(
    G(G(H('Di cosa mi occupo', 2, 'd2') + P('Quattro temi, ognuno con guide, strumenti, letture e un percorso dal base all’avanzato.', 'lead mt-s')), cls='sec-head')
    + G(cards, cls='grid g4'), cls='wrap block', tag='section'))

pattern('manifesto', 'Manifesto', G(G(
    P('Gli strumenti cambiano ogni sei mesi. <span class="hl-navy">Il metodo resta.</span>', 'big')
    + LIST(['<strong>Prima la domanda, poi il tool.</strong> Ogni guida parte da un problema reale di marketing.',
            '<strong>Test piccoli, decisioni grandi.</strong> Meglio dieci esperimenti misurati che un piano perfetto.',
            '<strong>L’IA amplifica, non sostituisce.</strong> Il giudizio resta nostro.']),
    cls='manifesto'), cls='wrap block', tag='section'))

def tema_pills(current=None):
    links = []
    for t in THEMES:
        cur = ' aria-current="page"' if t['slug'] == current else ''
        links.append(f'<a class="pill" href="{cat(t["slug"])}"{cur}>{t["name"]}</a>')
    return HTML('<nav class="pills" aria-label="Temi">' + ''.join(links) + '</nav>')

pattern('filtro-temi', 'Pillole dei temi', tema_pills())

FORMATI = [('guide', 'Guide'), ('articoli', 'Articoli'), ('riflessioni', 'Riflessioni')]
pattern('filtro-formati', 'Pillole dei formati', HTML(
    '<nav class="pills" aria-label="Formati"><span class="pills-label">Formato</span>'
    f'<a class="pill" href="{BLOG}">Tutti</a>'
    + ''.join(f'<a class="pill" href="{fmt(sl)}">{n}</a>' for sl, n in FORMATI) + '</nav>'))

pattern('ultimi-articoli', 'Ultimi articoli', G(
    G(H('Ultime dal blog', 2, 'd2') + PAT('filtro-temi'), cls='sec-head')
    + QUERY(6, False, 1)
    + P(f'<a href="{BLOG}"><strong>Tutti gli articoli →</strong></a>', 'mt-m'),
    cls='wrap block', tag='section'))

chips = ''.join(f'<span class="chip {c}" style="font-size:15px;padding:8px 14px">{n}</span> ' for n, c in
                [('Claude', 'chip-ia'), ('ChatGPT', 'chip-ia'), ('GrowthBook', 'chip-growth'), ('PostHog', 'chip-growth'),
                 ('Figma', 'chip-content'), ('Canva', 'chip-content'), ('Meta Ads', 'chip-adv'), ('GA4', 'chip-adv')])
pattern('stack-teaser', 'Anteprima dello stack', G(G(
    G(H('Il mio stack', 2, 'd3') + P('Gli strumenti che uso oggi per growth, IA, contenuti e campagne. Aggiornato ogni trimestre.', 'muted mt-s'), cls='flex-1')
    + G(P(chips, 'chips') + BTNS(('Tutto lo stack →', page('stack'), 'ink'), cls='mt-m'), cls='flex-1'),
    cls='band band-line'), cls='wrap block', tag='section'))

def nl_form(fid, btn_style='btn-coral', label='Iscriviti gratis', note_cls='on-navy-muted'):
    return HTML(f'''<!-- Gestito dal plugin Gianni L'Abbate Core (iscritti salvati e, se configurato, inviati a Brevo). -->
<form class="nl-form" data-gl-form="newsletter" novalidate>
  <label for="{fid}">La tua email</label>
  <div class="nl-row"><input id="{fid}" type="email" name="email" placeholder="nome@esempio.it" autocomplete="email" required><button class="btn {btn_style}" type="submit">{label}</button></div>
  <div class="gl-hp" aria-hidden="true"><label>Sito web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <p class="form-note {note_cls}">Niente spam, ti cancelli con un clic. Leggi l’<a href="<?php echo giannilabbate_page_url( 'privacy-policy' ); ?>">informativa privacy</a>.</p>
  <p class="form-msg" aria-live="polite"></p>
</form>''')

pattern('newsletter', 'Newsletter (blocco grande)', G(G(
    G(IMG(asset('assets/brand/mark-white.svg'), '', 'nl-mark')
      + H(ph('[Nome newsletter]'), 2, 'd2 mt-m')
      + P('Ogni ' + ph('[giorno]') + ': un esperimento di growth, un uso concreto dell’IA e un contenuto che vale la pena studiare. Letta da ' + ph('[N]') + ' marketer.', 'lead on-navy-muted mt-s'),
      cls='flex-2')
    + nl_form('nl-main'),
    cls='band band-navy'), cls='wrap block', tag='section', anchor='newsletter'))

pattern('newsletter-sidebar', 'Newsletter (barra laterale)', G(
    P('Un libro e tre link utili, ogni mese.', 'h4') + nl_form('nl-side', label='Iscriviti'),
    cls='band band-navy band-col'))

svc_cards = ''.join(G(P(t, 'h4') + P(x, 'muted') + P(f'<a href="{page("lavora-con-me")}"><strong>Scopri →</strong></a>', 'stretch hl-navy'), cls='card')
                    for t, x in [('Consulenza', 'Growth audit e strategia per aziende che vogliono crescere online con metodo.'),
                                 ('Workshop', 'Formazione pratica per team di marketing: IA, growth e content design.'),
                                 ('Speaking', 'Interventi per eventi, università e aziende sul marketing che cambia.')])
pattern('servizi-teaser', 'Home: lavoriamo insieme', G(H('Lavoriamo insieme', 2, 'd2') + G(svc_cards, cls='grid g3 mt-l'), cls='wrap block', tag='section'))

# ---------------------------------------------------------------- pattern tema (uno per categoria)
for t in THEMES:
    s = t['slug']
    tabs = ''.join(
        f'<button class="pill" type="button" role="tab" id="tab-{s}-{i}" aria-controls="lv-{s}-{i}" aria-selected="{"true" if i == 0 else "false"}">{lv[0]}</button>'
        for i, lv in enumerate(t['levels']))
    panels = ''
    for i, (lname, lintro, steps) in enumerate(t['levels']):
        items = ''.join(G(P(str(k + 1), 'step-n') + P(txt(ti), 'h4') + P(tx, 'muted'), cls='card') for k, (ti, tx) in enumerate(steps))
        panels += G(P(lintro, 'muted') + G(items, cls='grid g3 mt-m'), cls='tab-panel', anchor=f'lv-{s}-{i}')
    tools = ''.join(G(P(n, 'h4') + P(u, 'muted'), cls='tool-mini') for n, u in t['tools'])
    on_light = t['band'] == 'band-line'
    body = (
        G(tema_pills(s), cls='wrap tema-nav')
        + G(G(
            G(P('Tema ' + t['n'], 'eyebrow') + H(t['title'], 1, 'd1 mt-s') + P(t['intro'], 'lead mt-m' if on_light else 'mt-m'), cls='flex-2')
            + G(P(f'<strong>{ph("[N]")}</strong> guide e tutorial', 'tema-stat') + P(f'<strong>{t["ntools"]}</strong> strumenti nello stack', 'tema-stat'), cls='stats-col'),
            cls=f'band {t["band"]}'), cls='wrap')
        + G(G(G(H('Parti da qui', 2, 'd2') + P('Un percorso in tre livelli. Scegli da dove partire.', 'lead mt-s'))
              + HTML(f'<div class="pills" role="tablist" aria-label="Livello">{tabs}</div>'), cls='sec-head')
            + panels, cls='wrap block', tag='section')
        + G(G(G(H('Gli strumenti che uso', 2, 'd3') + P(f'<a href="{page("stack")}"><strong>Tutto lo stack →</strong></a>'), cls='sec-head')
              + G(tools, cls='grid g3'), cls='soft'), cls='wrap block', tag='section')
        + G(G(HTML('<div class="book-bars" aria-hidden="true"><span style="background:var(--navy)"></span><span style="background:var(--coral)"></span><span style="background:var(--fg)"></span></div>')
              + G(P('Da leggere', 'eyebrow') + P(f'<a href="{BLOG}">{t["book"]}</a>', 'h4 stretch mt-s'), cls='flex-1'), cls='card', )
            + G(P('Lavoriamo insieme', 'eyebrow hl-coral') + P(t['work'], 'h4') + BTNS(('Parliamone', page('lavora-con-me'), 'coral')), cls='band band-block band-col'),
            cls='wrap block grid g2', tag='section')
    )
    pattern(f'tema-{s}', f'Tema: {t["name"]}', body, desc='Apertura, percorso per livelli, strumenti e approfondimenti del tema.')

# ---------------------------------------------------------------- stack
STACK = [
    ('growth', 'Growth', 'esperimenti e funnel', 'var(--navy)', [('GrowthBook', 'A/B test e feature flag per validare ogni idea.', 1, 0), ('PostHog', 'Analytics di prodotto, funnel e session replay.', 1, 0), ('Hotjar', 'Heatmap e registrazioni per capire dove si blocca l’utente.', 0, 0)]),
    ('ia', 'Intelligenza Artificiale', 'ricerca, scrittura, creatività', 'var(--coral)', [('Claude', 'Strategia, scrittura lunga e analisi di documenti.', 0, 1), ('ChatGPT', 'Brainstorming, varianti di copy, analisi dati veloci.', 0, 1), ('Perplexity', 'Ricerca con fonti citate.', 0, 0), ('NotebookLM', 'Studiare report e materiali lunghi.', 0, 0), ('Nano Banana', 'Immagini e mockup per contenuti e ads.', 1, 0), ('Veo', 'Video brevi generati da testo per test creativi.', 1, 0)]),
    ('content', 'Content Design', 'progettare e produrre contenuti', 'var(--fg)', [('Figma', 'Progettare pagine, template e sistemi visivi.', 0, 0), ('Canva', 'Contenuti social e creatività in volume.', 0, 1), ('Framer', 'Landing page pubblicate in poche ore.', 1, 0), ('Adobe Firefly', 'Immagini generate per uso commerciale.', 0, 0), ('CapCut', 'Montaggio video verticali e sottotitoli.', 0, 0), ('Opus Clip', 'Clip brevi da video lunghi.', 0, 0)]),
    ('adv', 'Advertising', 'dove investo i budget', 'var(--navy-ink)', [('Meta Ads', 'Campagne Facebook e Instagram, dal test allo scale.', 0, 1), ('Google Ads', 'Search, Performance Max e Demand Gen.', 0, 0), ('TikTok Ads', 'Campagne native con creatività verticali.', 0, 1), ('LinkedIn Ads', 'Lead generation B2B.', 0, 0)]),
    ('dati', 'Dati', 'come misuro', 'var(--navy-ink)', [('Google Analytics 4', 'Misurare cosa succede sul sito.', 0, 0), ('Google Tag Manager', 'Tutti i tag in un posto solo.', 0, 0), ('Looker Studio', 'Report chiari per clienti e team.', 0, 0), ('Meta Conversions API', 'Tracciamento lato server per le campagne Meta.', 0, 1)]),
    ('auto', 'Automazione &amp; CRM', 'cosa gira da solo', 'var(--navy-ink)', [('n8n', 'Automazioni che collegano strumenti e modelli IA.', 1, 0), ('Make', 'Flussi rapidi senza codice.', 0, 0), ('HubSpot', 'CRM, lead scoring e automazioni di marketing.', 0, 0), ('Brevo', 'Email e newsletter per PMI.', 0, 0)]),
    ('seo', 'SEO &amp; AI search', 'farsi trovare, anche dalle IA', 'var(--coral)', [('Google Search Console', 'Query, indicizzazione e performance organica.', 0, 0), ('Semrush', 'Ricerca keyword e analisi concorrenti.', 0, 0), ('[Tool AEO]', '[Monitorare la visibilità nelle risposte delle IA]', 1, 0)]),
]
total = sum(len(g[4]) for g in STACK)
side = ('<aside class="stack-side" aria-label="Categorie">'
        + f'<button class="cat-btn" type="button" data-stack-cat="tutto" aria-pressed="true"><span>Tutto</span><span>{total}</span></button>'
        + ''.join(f'<button class="cat-btn" type="button" data-stack-cat="{k}" aria-pressed="false"><span>{n}</span><span>{len(items)}</span></button>' for k, n, _, _, items in STACK)
        + '</aside>')
groups = ''
for k, n, note, dot, items in STACK:
    rows = ''
    for name, use, new, guide in items:
        nhtml = txt(name) + (' <span class="chip chip-new">Nuovo</span>' if new else '')
        ahtml = f'<a class="guide" href="{BLOG}">Guida →</a>' if guide else ''
        rows += G(P(nhtml, 'n') + P(txt(use), 'u') + P(ahtml, 'a'), cls='trow')
    groups += G(G(HTML(f'<span class="dot" style="background:{dot}" aria-hidden="true"></span>') + H(n, 2, 'd3') + P(note, 'muted'), cls='grp-head')
                + G(rows, cls='tbl'), cls=f'stack-group grp-{k}', tag='section')
stack = (
    G(G(P('<span class="chip chip-new" style="font-size:15px;padding:6px 14px">Aggiornato a ' + ph('[mese]') + ' 2026</span>')
        + H('Lo stack con cui <span class="hl-navy">lavoro oggi.</span>', 1, 'd1 mt-m')
        + P('Growth, intelligenza artificiale, content design e campagne. Ogni strumento è qui perché lo uso su progetti reali; dove c’è una guida, la trovi collegata.', 'lead mt-m'), cls='hero-main')
      + G(P('Legenda', 'eyebrow') + P('<span class="chip chip-new">Nuovo</span> aggiunto questo trimestre') + P('<span class="guide">Guida</span> c’è un tutorial sul blog'), cls='card'),
      cls='wrap hero')
    + G(HTML(side)
        + G(groups
            + G(G(IMG(asset('assets/brand/mark-white.svg'), '', 'nl-mark') + P('Vuoi questo stack configurato per la tua azienda?', 'd3'), cls='flex-1 band-col')
                + BTNS(('Parliamone', page('lavora-con-me'), 'coral')), cls='band band-navy')
            + P('Alcuni link sono affiliati: se acquisti, ricevo una piccola commissione. Non cambia cosa consiglio.', 'muted small'),
            cls='stack-main'),
        cls='wrap stack-wrap')
)
pattern('stack', 'Pagina Stack', stack)

# ---------------------------------------------------------------- chi sono
def chapter(label, title, paras, quote=None):
    body = ''.join(P(x, 'quote' if x == quote else None) for x in paras)
    head = P(label, 'eyebrow hl-coral') + (H(title, 2, 'd3') if title else '')
    return G(G(head, cls='cap-head') + G(body, cls='cap-body prose'), cls='capitolo', tag='section')

storia = G(
    chapter('Gli inizi · 2010', '', [
        'La mia storia nel digitale comincia intorno al 2010. Frequentavo il liceo scientifico e, mentre i miei compagni pensavano ai compiti del giorno dopo, io trascorrevo buona parte del tempo libero a smanettare con HTML, forum e piattaforme per la creazione di siti web.',
        'MSN, ForumFree, WordPress e Joomla sono stati alcuni dei miei primi strumenti. Non avevo un progetto preciso in mente, ma una curiosità piuttosto forte: capire come funzionava il web e, soprattutto, come utilizzarlo per costruire qualcosa.',
        'Ben presto quella curiosità si è trasformata in qualcosa di più.'])
    + chapter('La prima exit', 'Dalla passione ai primi progetti', [
        'All’epoca avevo un’altra grande passione: il giornalismo sportivo. Seguivo il calcio, divoravo notizie di mercato e amavo scrivere. Così, quasi naturalmente, ho deciso di mettere insieme queste passioni e creare un blog dedicato alle notizie sportive e al calciomercato.',
        'Quello che era nato come un piccolo esperimento ha iniziato a crescere rapidamente. Ho costruito una community su Facebook, coinvolto i primi collaboratori e trasformato il progetto in una vera e propria attività editoriale.',
        'In pochi mesi il sito aveva raggiunto numeri importanti: quasi 50.000 visitatori unici al mese e milioni di visite nell’arco dell’anno.',
        'Avevo appena diciotto anni e mi ritrovavo a gestire un progetto decisamente più grande di quanto avessi immaginato.',
        'A diciannove anni ho preso una decisione che, probabilmente, ha influenzato tutto quello che è venuto dopo: ho venduto il sito.',
        'È stata la mia prima exit, ma soprattutto la prima volta in cui ho capito concretamente che una passione, se accompagnata da idee, competenze e capacità di esecuzione, può diventare un vero business.',
        'Da quel momento ho continuato a sperimentare, studiare e costruire nuovi progetti.'],
        quote='È stata la mia prima exit, ma soprattutto la prima volta in cui ho capito concretamente che una passione, se accompagnata da idee, competenze e capacità di esecuzione, può diventare un vero business.')
    + chapter('2013 – 2017', 'Studio, sperimentazione e nuove opportunità', [
        'Nel 2013 ho iniziato un nuovo percorso nell’affiliate marketing, mettendo a frutto le competenze che avevo maturato nei primi anni di attività online.',
        'Parallelamente mi sono trasferito a Pavia, dove ho frequentato il corso di laurea in Comunicazione, Innovazione e Multimedialità. Un’esperienza importante, non soltanto dal punto di vista accademico, che si è conclusa nel febbraio 2017 con una laurea e una tesi dedicata alla comunicazione pubblica, alla digitalizzazione e ai social media nella Pubblica Amministrazione.',
        'Durante quegli anni ho avuto anche l’opportunità di entrare nel mondo delle agenzie creative, grazie a un tirocinio che si è trasformato nella mia prima vera esperienza professionale nel settore.',
        'Ho lavorato su progetti per brand come Adidas, L’Oréal, Sky e Brancamenta, entrando in contatto con dinamiche, strategie e approcci alla comunicazione che fino a quel momento avevo conosciuto soprattutto attraverso i miei esperimenti personali.',
        'È stato un passaggio importante: ho iniziato a mettere in relazione ciò che avevo imparato costruendo progetti in autonomia con le competenze e i processi del mondo professionale.',
        'Da lì sono arrivate le prime collaborazioni come freelance, i progetti per i clienti, le esperienze come ambassador e influencer e tante nuove occasioni per continuare a sperimentare.',
        'Tra queste, anche le Olimpiadi Invernali di Toritto 2017: un evento nato quasi per gioco, diventato virale su Facebook e finito persino in televisione, con una partecipazione a Propaganda Live su La7.'])
    + chapter('Oggi', 'E oggi?', [
        'Oggi lavoro come Digital Marketing Strategist in un’agenzia creativa.',
        'Mi occupo di strategie digitali, comunicazione, contenuti e progetti che mettono insieme creatività e obiettivi di business.',
        'Continuo a studiare, sperimentare e osservare un settore che cambia continuamente. E, soprattutto, continuo ad avere quella stessa curiosità che mi portava a trascorrere i pomeriggi davanti al computer per capire come funzionasse un sito web.',
        'Questo spazio nasce proprio da qui.',
        'Un luogo in cui condividere esperienze, idee, riflessioni e competenze maturate negli anni: dal Digital Marketing alla Content Creation, dalla strategia alla sperimentazione, passando per strumenti, piattaforme e tutto ciò che può aiutare a comprendere meglio il mondo digitale.',
        'Non ho la pretesa di avere tutte le risposte. Mi piace piuttosto studiare, mettere in pratica, testare e condividere quello che imparo.'])
    + G(P('Perché, in fondo, è così che è iniziato tutto.', 'storia-fine'), cls='capitolo capitolo-fine', tag='section'),
    cls='wrap block storia')

about = (
    G(G(H('Piacere, sono <span class="hl-navy">Gianni.</span>', 1, 'd1')
        + P('E questa è la mia storia.', 'h4 mt-m')
        + P('Mi occupo di Digital Marketing, strategia e comunicazione digitale. Ma, prima ancora di diventare un lavoro, per me tutto questo è stato una passione nata davanti a uno schermo, quando internet era ancora un posto da esplorare e passavo i pomeriggi a capire come funzionavano i siti web.', 'lead mt-m'),
        cls='hero-main')
      + G(G(HTML(AVATAR), cls='photo has-avatar'), cls='hero-side'),
      cls='wrap hero')
    + G(G(''.join(G(P(n, 'n') + P(l, 'on-navy-muted')) for n, l in
                  [('2010', 'il primo sito, ai tempi del liceo'), ('50.000', 'visitatori unici al mese sul mio primo blog, a 18 anni'),
                   ('19', 'anni, quando ho venduto il blog: la mia prima exit'), ('2017', 'laurea in Comunicazione, Innovazione e Multimedialità a Pavia')]),
          cls='wrap stats'), cls='stats-band', tag='section')
    + storia
    + G(H('In cosa credo', 2, 'd2')
        + G(''.join(G(P(t, 'h4') + P(x, 'muted'), cls='card') for t, x in
                    [('Prima la domanda, poi il tool', 'Gli strumenti si sostituiscono. Un buon problema di marketing no.'),
                     ('Test piccoli, decisioni grandi', 'Dieci esperimenti misurati valgono più di un piano perfetto.'),
                     ('L’IA amplifica il giudizio', 'Usata bene moltiplica il lavoro buono. Non sostituisce chi decide.'),
                     ('I contenuti si progettano', 'Prima chi legge e cosa deve fare, poi le parole e il formato.')]), cls='grid g4 mt-l'),
        cls='wrap block', tag='section')
    + G(H('Dove mi trovi', 2, 'd2') + P('Interventi, docenze e apparizioni recenti.', 'lead mt-s')
        + G(''.join(G(P(k, 'k eyebrow') + P(txt(v), 'v') + P(txt(y), 'muted')) for k, v, y in
                    [('Talk', '[Titolo dell’intervento] — [Evento]', '[Città, anno]'), ('Docenza', '[Modulo] — [Master / Università / Academy]', '[Anno]'),
                     ('Podcast', '[Titolo puntata] — [Podcast]', '[Anno]'), ('Media', '[Titolo articolo o intervista] — [Testata]', '[Anno]')]), cls='rows mt-l')
        + P(f'<a href="{page("lavora-con-me")}"><strong>Invitami al tuo evento →</strong></a>', 'mt-m'),
        cls='wrap block', tag='section')
    + G(G(G(H('Press kit', 2, 'd3')
            + HTML('<div class="pills" role="tablist" aria-label="Lunghezza bio"><button class="pill" type="button" role="tab" id="tab-bio-b" aria-controls="bio-breve" aria-selected="true">Bio breve</button><button class="pill" type="button" role="tab" id="tab-bio-e" aria-controls="bio-estesa" aria-selected="false">Bio estesa</button></div>')
            + G(P('Gianni L’Abbate è Digital Marketing Strategist in un’agenzia creativa. Si occupa di strategie digitali, comunicazione e contenuti, e su giannilabbate.com condivide esperienze, strumenti e riflessioni sul marketing digitale.'), cls='bio-box tab-panel', anchor='bio-breve')
            + G(P('Gianni L’Abbate, classe 1991, è cresciuto a Polignano a Mare e lavora nel digitale dal 2010. A diciotto anni ha fondato un blog di calcio e calciomercato arrivato a quasi 50.000 visitatori unici al mese, venduto l’anno dopo. Laureato in Comunicazione, Innovazione e Multimedialità all’Università di Pavia, ha lavorato in agenzia su progetti per brand come Adidas, L’Oréal, Sky e Brancamenta. Oggi è Digital Marketing Strategist in un’agenzia creativa e su giannilabbate.com condivide guide, strumenti e riflessioni sul marketing digitale.'), cls='bio-box tab-panel', anchor='bio-estesa')
            + HTML('<div class="copy-row"><button class="pill" type="button" data-copy-bio>Copia la bio</button></div>'),
            cls='flex-2 band-col')
          + G(P('Materiali', 'eyebrow') + ''.join(P(f'{m} <span class="muted">su richiesta</span>', 'material') for m in ['Foto in alta risoluzione', 'Logo (SVG e PNG)', 'Scheda tecnica per eventi']), cls='flex-1 band-col'),
          cls='soft band'), cls='wrap block', tag='section')
    + G(G(P('Facciamoci una chiacchierata.', 'd2 flex-2') + BTNS(('Lavora con me', page('lavora-con-me'), 'ink')), cls='band band-coral'), cls='wrap block', tag='section')
)
pattern('chi-sono', 'Pagina Chi sono', about)

# ---------------------------------------------------------------- lavora con me
def service(kind, band, who, title, desc, bullets, price, cta, style):
    return G(P(who, 'eyebrow') + H(title, 2, 'd3') + P(desc) + LIST(bullets) + P(txt(price), 'price')
             + BTNS((cta, '#contatto', style)), cls=f'service {band} svc-{kind}', tag='article')
faq = [('Lavori anche con piccole aziende?', 'Sì. La consulenza parte da un audit e si adatta al budget: spesso il primo passo è sistemare dati e tracciamento.'),
       ('I workshop sono personalizzati?', 'Sempre. Prima della giornata raccolgo i vostri casi reali e costruisco esercizi e prompt su quelli.'),
       ('Gestisci direttamente le campagne?', txt('[Rispondi in base a come lavori: gestione diretta, affiancamento al team interno o entrambi.]')),
       ('Lavori da remoto?', txt('[Rispondi indicando dove lavori in presenza e se segui progetti in tutta Italia.]'))]
contact_form = HTML('''<!-- Gestito dal plugin Gianni L'Abbate Core (richieste salvate in bacheca e inviate per email). -->
<form class="contact-form" data-gl-form="contatto" novalidate>
  <label>Nome<input id="c-nome" type="text" name="nome" autocomplete="name" required></label>
  <label>Email<input id="c-mail" type="email" name="email" autocomplete="email" required></label>
  <label>Azienda<input id="c-az" type="text" name="azienda" autocomplete="organization"></label>
  <label>Mi interessa<select id="c-tipo" name="servizio"><option>Consulenza</option><option>Workshop</option><option>Speaking</option><option>Altro</option></select></label>
  <label class="full">Messaggio<textarea id="c-msg" name="messaggio" rows="4" required></textarea></label>
  <div class="gl-hp" aria-hidden="true"><label>Sito web<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
  <label class="full gl-check"><input type="checkbox" name="privacy" value="1" required> Ho letto l’<a href="<?php echo giannilabbate_page_url( 'privacy-policy' ); ?>">informativa privacy</a> e acconsento al trattamento dei dati per ricevere una risposta.</label>
  <div class="full" style="display:flex;flex-wrap:wrap;gap:16px;align-items:center"><button class="btn btn-coral" type="submit">Invia richiesta</button><span class="form-msg" aria-live="polite"></span></div>
</form>''')
work = (
    G(H('Più crescita, meno tentativi <span class="hl-navy">a caso.</span>', 1, 'd1')
      + P('Lavoro con aziende e team di marketing in tre modi. Scegli quello che ti serve, oppure scrivimi e lo capiamo insieme.', 'lead mt-l'),
      cls='wrap page-head')
    + G(service('consulenza', 'band-navy', 'Per aziende e PMI', 'Consulenza strategica', 'Growth audit, piano di esperimenti e affiancamento su campagne, tracciamento e IA.',
                ['Audit di funnel, dati e canali', 'Roadmap di esperimenti a 90 giorni', 'Call mensili di revisione'], 'Da [€ prezzo] · [durata]', 'Richiedi una call', 'coral')
        + service('workshop', 'band-coral', 'Per team di marketing', 'Workshop e formazione', 'Giornate pratiche su IA per il marketing, growth hacking e content design, costruite sui vostri casi.',
                  ['In presenza o online', 'Materiali e prompt da tenere', 'Follow-up a 30 giorni'], 'Da [€ prezzo] · mezza giornata o giornata', 'Richiedi il programma', 'ink')
        + service('speaking', 'band-line', 'Per eventi e università', 'Speaking', 'Talk e lezioni sul marketing che cambia: IA, crescita e contenuti, con esempi concreti.',
                  ['Keynote da 20 a 45 minuti', 'Lezioni per master e academy', 'Panel e moderazioni'], 'Scheda tecnica nel press kit', 'Invitami', 'ink'),
        cls='wrap grid g3 block', tag='section')
    + G(H('Come lavoro', 2, 'd2')
        + G(''.join(G(P(str(i + 1), 'num') + P(t, 'h4') + P(x, 'muted'), tag='div') for i, (t, x) in enumerate(
            [('Ascolto', 'Una call gratuita per capire obiettivi, numeri e vincoli.'), ('Proposta', 'Un piano scritto con priorità, tempi e costi chiari.'),
             ('Esecuzione', 'Esperimenti, campagne e contenuti, insieme al tuo team.'), ('Misura', 'Report chiari e decisioni basate sui dati, non sulle opinioni.')])),
            cls='steps mt-l'),
        cls='wrap block', tag='section')
    + G(H('Cosa dicono', 2, 'd2')
        + G(''.join(G(P(txt(q), 'quote') + P('<strong>' + ph('[Nome Cognome]') + '</strong><br>' + ph(r), 'small'), cls='soft')
                    for q, r in [('[Testimonianza di un cliente, due righe al massimo]', '[Ruolo, Azienda]'),
                                 ('[Testimonianza di un partecipante a un workshop]', '[Ruolo, Azienda]'),
                                 ('[Testimonianza di un organizzatore di evento]', '[Ruolo, Evento]')]), cls='grid g3 mt-l'),
        cls='wrap block', tag='section')
    + G(H('Domande frequenti', 2, 'd2') + G(''.join(DET(q, a) for q, a in faq), cls='faq'), cls='wrap block grid g2', tag='section')
    + G(G(G(IMG(asset('assets/brand/logo-white.svg'), 'giannilabbate', 'foot-logo')
            + H('Raccontami il tuo progetto.', 2, 'd2')
            + P('Rispondo entro ' + ph('[N]') + ' giorni lavorativi. Puoi anche scrivere a <strong>me@giannilabbate.com</strong>.', 'on-block-muted'),
            cls='flex-1 band-col')
          + contact_form, cls='band band-block'), cls='wrap block', tag='section', anchor='contatto')
)
pattern('lavora-con-me', 'Pagina Lavora con me', work)

# ---------------------------------------------------------------- libri
BOOKS = [
    ['Digital Marketing Integrato', 'Francesco De Nobili · 2018', 'intermedio', 'chi vuole un manuale', '#3B5E46', 'Come integrare online e offline partendo dai dati: SEO, lead generation, chatbot, email, CRM e neuromarketing.', 'https://amzn.to/2KuwpvD'],
    ['Il metodo Aranzulla', 'Salvatore Aranzulla · Mondadori', 'base', 'aspiranti imprenditori', '#2F5F63', 'La storia di un business online nato in provincia: più ispirazione che tecnica, e si legge in un fiato.', 'https://amzn.to/35EYGvy'],
    ['Il primo manuale operativo per Consulenti di Web Marketing', 'Alessandro Mazzù', 'intermedio', 'freelance', '#6B5A2A', 'Dal brief al preventivo: un metodo per organizzare la consulenza.', 'https://amzn.to/38P7n8A'],
    ['Ecommerce, marketing e vendite', 'Francesco Antonacci', 'intermedio', 'chi gestisce uno shop', '#5A3B5E', 'Budget, risorse e scelte per costruire una strategia e-commerce che regga.', 'https://amzn.to/2BYO4Zx'],
    ['Minuti scritti', 'Annamaria Testa', 'base', 'chi scrive', '#6B4A2A', 'Dodici esercizi per allenare pensiero e scrittura prima ancora di scrivere.', 'https://amzn.to/2Ce0z3x'],
    ['Growth Hacker', 'Raffaele Gaito', 'intermedio', 'startup e marketer', '#2E4F7A', 'Mindset e strumenti per una crescita basata su test e dati.', 'https://amzn.to/2Ce0RaD'],
    ['Retail 4.0', 'Philip Kotler', 'avanzato', 'retail e brand', '#4A3F66', 'Dieci regole per un retail che deve offrire esperienze, non solo prodotti.', 'https://amzn.to/2LhRNEH'],
    ['Instagram Marketing', 'Ilaria Barbotti, Luca Conti', 'base', 'social media manager', '#7A3B5A', 'Strategie e regole dell’influencer marketing sul social più visivo.', 'https://amzn.to/2A1FnMH'],
    ['Il succo del web marketing', 'Alessandro Sportelli', 'base', 'chi parte da zero', '#3A5A2E', 'Le basi su cui poggia tutto il resto, con casi concreti.', 'https://amzn.to/2Qt6J8G'],
    ['La mucca viola', 'Seth Godin', 'base', 'tutti', '#7A3B2E', 'Il classico su come farsi notare: essere straordinari, non solo bravi.', 'https://amzn.to/2CdaGWh'],
]

def book(i, t, a, l, f, c, x, url):
    return G(
        G(P('[Copertina]'), cls='cover')
        + G(P(f'{i:02d}', 'idx') + H(t, 2) + P(a, 'muted') + P(x, 'txt')
            + P(f'<span class="tag-coral">Per: {f}</span>', 'tags')
            + BTNS(('Vedi su Amazon', url, 'coral')) + P('Link affiliato', 'aff'),
            cls='body'),
        cls='book')

filtro = HTML('<div class="pills" data-filtro-livello role="group" aria-label="Filtra per livello"><span style="font-weight:600;align-self:center;margin-right:6px">Livello</span>'
              '<button class="pill" type="button" data-livello="tutti" aria-pressed="true">Tutti</button>'
              '<button class="pill" type="button" data-livello="base" aria-pressed="false">Base</button>'
              '<button class="pill" type="button" data-livello="intermedio" aria-pressed="false">Intermedio</button>'
              '<button class="pill" type="button" data-livello="avanzato" aria-pressed="false">Avanzato</button></div>')
manca = G(G(P('Manca un libro?', 'h4') + P('Suggeriscimelo: se lo leggo e merita, entra nella prossima versione della lista.'), cls='flex-1')
          + BTNS(('Scrivimi', page('lavora-con-me') + '#contatto', 'ink')), cls='band band-coral')

pattern('scheda-libro', 'Scheda libro', book(1, 'Titolo del libro', 'Autore · Anno', 'base', 'chi è il lettore ideale', '#2C3587', 'Perché lo consiglio, in due righe.', 'https://amzn.to/'),
        desc='Copertina, titolo, autore e link Amazon. Negli articoli è più semplice incollare il link Amazon su una riga.')
pattern('manca-un-libro', 'Box "Manca un libro?"', manca)
pattern('libri-digital-marketing', 'Articolo: 10 libri di Digital Marketing',
        P('Il digital marketing cambia in fretta: ogni piattaforma nuova sposta le regole. Questa lista unisce manuali operativi e libri che aiutano a pensare, perché lo strumento cambia ma il metodo resta.')
        + ''.join(book(i + 1, *b) for i, b in enumerate(BOOKS)) + manca,
        desc='Contenuto completo dell’articolo sui libri, da incollare nel post esistente.')

# ---------------------------------------------------------------- 404 e breadcrumb
pattern('pagina-404', 'Pagina 404', G(
    G(P('Errore 404', 'eyebrow hl-coral') + H('Questa pagina <span class="hl-navy">non esiste.</span>', 1, 'd1 mt-s')
      + P('Forse l’indirizzo è cambiato con il nuovo sito. Prova dal blog o cerca un argomento.', 'lead mt-m')
      + '<!-- wp:search {"label":"Cerca nel sito","buttonText":"Cerca","placeholder":"Es. TikTok Ads","className":"mt-l"} /-->\n'
      + BTNS(('Torna alla home', HOME, None), ('Vai al blog', BLOG, 'ghost'), cls='mt-m'), cls='flex-2')
    + G(IMG(asset('assets/brand/mark-navy.svg'), '', 'logo-l') + IMG(asset('assets/brand/mark-white.svg'), '', 'logo-d'), cls='flex-1 big-mark'),
    cls='wrap hero'), inserter=False)

pattern('breadcrumb', 'Percorso articolo', G(
    P(f'<a href="{HOME}">Home</a> /') + P(f'<a href="{BLOG}">Blog</a> /') + '<!-- wp:post-terms {"term":"category"} /-->\n', cls='breadcrumb'), inserter=False)

pattern('pagina-blog-testa', 'Testata del blog', G(
    H('Blog', 1, 'd1') + P('Guide, articoli e riflessioni su growth hacking, intelligenza artificiale, content design e advertising.', 'lead mt-m')
    + G(PAT('filtro-formati') + PAT('filtro-temi'), cls='mt-l filtri'), cls='wrap page-head'), inserter=False)

pattern('pagina-libri', 'Pagina Libri', G(
    H('Libri', 1, 'd1') + P('I libri che consiglio su digital marketing, growth hacking, intelligenza artificiale, content design e advertising. Scegli un tema e trovi la lista completa, con il perché di ogni libro.', 'lead mt-m'),
    cls='wrap page-head')
    + G('<!-- wp:shortcode -->\n[gl_libri_pagina]\n<!-- /wp:shortcode -->\n', cls='wrap block')
    + G(manca, cls='wrap block'), inserter=False,
    desc='Tutti i temi dei libri e gli ultimi libri aggiunti (Libri → Aggiungi da Amazon).')

# ---------------------------------------------------------------- templates
HEADER = '<!-- wp:template-part {"slug":"header","tagName":"header"} /-->\n'
FOOTER = '<!-- wp:template-part {"slug":"footer","tagName":"footer"} /-->\n'

def main(inner):
    return G(inner, cls='site-main', tag='main')

write('templates/front-page.html', HEADER + main(PAT('hero-home') + PAT('proof-bar') + PAT('temi-grid') + PAT('manifesto') + PAT('ultimi-articoli')
                                                 + PAT('stack-teaser') + PAT('newsletter') + PAT('servizi-teaser')) + FOOTER)

blog_list = G(QUERY(12, True, 2, pagination=True), cls='wrap block', tag='section')
write('templates/home.html', HEADER + main(PAT('pagina-blog-testa') + blog_list + PAT('newsletter')) + FOOTER)
write('templates/index.html', HEADER + main(PAT('pagina-blog-testa') + blog_list + PAT('newsletter')) + FOOTER)

archive_head = G('<!-- wp:query-title {"type":"archive","showPrefix":false,"className":"d1"} /-->\n'
                 '<!-- wp:term-description {"className":"lead mt-m"} /-->\n', cls='wrap page-head')
formato_head = G('<!-- wp:query-title {"type":"archive","showPrefix":false,"className":"d1"} /-->\n'
                 '<!-- wp:term-description {"className":"lead mt-m"} /-->\n'
                 + G(PAT('filtro-formati') + PAT('filtro-temi'), cls='mt-l filtri'), cls='wrap page-head')
write('templates/taxonomy-gl_formato.html', HEADER + main(formato_head + blog_list + PAT('newsletter')) + FOOTER)
pattern('pagina-libri-tema', 'Pagina di un tema dei libri', G(
    '<!-- wp:shortcode -->\n[gl_libri_tema]\n<!-- /wp:shortcode -->\n', cls='wrap page-head')
    + G(manca, cls='wrap block'), inserter=False,
    desc='Pagina indicizzabile /libri/<tema>/: titolo, introduzione (descrizione del tema), tutti i libri, articoli correlati.')
write('templates/taxonomy-gl_tema_libro.html', HEADER + main(PAT('pagina-libri-tema') + PAT('newsletter')) + FOOTER)
pattern('pagina-progetti', 'Pagina Progetti web', G(
    H('Progetti web', 1, 'd1')
    + P('Una selezione dei siti che ho realizzato, divisi per settore. Clicca su un progetto per aprire il sito.', 'lead mt-m'),
    cls='wrap page-head')
    + G('<!-- wp:shortcode -->\n[gl_progetti]\n<!-- /wp:shortcode -->\n', cls='wrap block')
    + G(G(G(P('Il prossimo può essere il tuo', 'eyebrow on-navy-muted')
              + H('Hai bisogno di un sito che lavori per te?', 2, 'd2')
              + P('Che sia il primo sito della tua attività o il rifacimento di uno che non ti rappresenta più, partiamo da cosa deve ottenere: più prenotazioni, più richieste di contatto, più clienti che ti trovano e ti scelgono.', 'lead mt-m'),
              cls='cta-sito-head')
          + G(''.join(G(P(str(i + 1), 'num') + P(t, 'h4') + P(x, 'on-navy-muted'), tag='div') for i, (t, x) in enumerate(
              [('Ascolto', 'Una prima chiacchierata per capire attività, clienti, obiettivi e tempi.'),
               ('Progetto', 'Struttura, testi e grafica pensati per chi ti cerca, a partire dal telefono.'),
               ('Online', 'Pubblicazione, misurazione dei risultati e un sito che puoi aggiornare da solo.'),
               ('Crescita', 'Restiamo in contatto: guardiamo i numeri e miglioriamo quello che serve.')])),
              cls='steps cta-steps')
          + G(BTNS(('Raccontami il tuo progetto', page('lavora-con-me') + '#contatto', 'coral'))
              + HTML('<div class="copy-row"><span class="cta-mail" style="user-select:all">me@giannilabbate.com</span><button class="copy-btn" type="button" data-copy="me@giannilabbate.com">Copia email</button></div>'),
              cls='cta-sito-azioni'),
          cls='band band-navy cta-sito'), cls='wrap block', tag='section', anchor='contattami'),
    inserter=False,
    desc='Elenco dei progetti web (Bacheca → Progetti web) con screenshot e filtro per categoria, più invito a contattarti.')
write('templates/page-progetti.html', HEADER + main(PAT('pagina-progetti')) + FOOTER)
write('templates/page-libri.html', HEADER + main(PAT('pagina-libri') + PAT('newsletter')) + FOOTER)

write('templates/archive.html', HEADER + main(archive_head + G(PAT('filtro-temi'), cls='wrap mt-l') + blog_list + PAT('newsletter')) + FOOTER)

cat_head = G(G(G('<!-- wp:query-title {"type":"archive","showPrefix":false,"level":1,"className":"d1"} /-->\n'
                 '<!-- wp:term-description {"className":"mt-m"} /-->\n', cls='flex-2'), cls='band band-navy'), cls='wrap page-head')
write('templates/category.html', HEADER + main(G(PAT('filtro-temi'), cls='wrap tema-nav') + cat_head + blog_list + PAT('newsletter')) + FOOTER)

for t in THEMES:
    write(f'templates/category-{t["slug"]}.html', HEADER + main(
        PAT(f'tema-{t["slug"]}')
        + G(H('Tutti gli articoli del tema', 2, 'd3') + G(QUERY(12, True, 3, pagination=True), cls='mt-l'), cls='wrap block', tag='section')
        + PAT('newsletter')) + FOOTER)

# ---------- Articoli: due layout classici ----------
pattern('breadcrumb-libri', 'Percorso articolo sui libri', G(
    P(f'<a href="{HOME}">Home</a> /') + P(f'<a href="{page("libri")}">Libri</a> /') + '<!-- wp:post-terms {"term":"category"} /-->\n', cls='breadcrumb'), inserter=False)

pattern('condividi', 'Condividi articolo', HTML(
    '<div class="share" data-share><p class="eyebrow">Condividi</p><div class="share-row">'
    '<a class="pill" data-share-net="linkedin" href="#" target="_blank" rel="noopener">LinkedIn</a>'
    '<a class="pill" data-share-net="x" href="#" target="_blank" rel="noopener">X</a>'
    '<a class="pill" data-share-net="whatsapp" href="#" target="_blank" rel="noopener">WhatsApp</a>'
    '<a class="pill" data-share-net="email" href="#">Email</a>'
    '<button class="pill" type="button" data-share-copy>Copia link</button></div></div>'), inserter=False)

pattern('box-autore', 'Box autore', G(
    G('<!-- wp:avatar {"size":72} /-->\n', cls='author-pic')
    + G(P('Scritto da', 'eyebrow') + P(f'<a href="{page("chi-sono")}">Gianni L’Abbate</a>', 'author-name')
        + P('Digital Marketing Strategist in un’agenzia creativa. Nel digitale dal 2010: qui condivido guide, strumenti e riflessioni su growth hacking, intelligenza artificiale, content design e advertising.', 'muted')
        + P(f'<a href="{page("chi-sono")}">La mia storia →</a>', 'author-more'), cls='author-txt'),
    cls='author-box'), inserter=False)

def art_head(crumb):
    return G(PAT(crumb)
             + G('<!-- wp:post-terms {"term":"gl_formato","className":"formato"} /-->\n'
                 '<!-- wp:post-terms {"term":"category"} /-->\n', cls='post-tax mt-m')
             + '<!-- wp:post-title {"level":1,"className":"art-title"} /-->\n'
             + '<!-- wp:post-excerpt {"className":"lead art-lead"} /-->\n'
             + G('<!-- wp:avatar {"size":44} /-->\n'
                 + G('<!-- wp:post-author-name {"isLink":true} /-->\n<!-- wp:post-date {"className":"muted byline-date"} /-->\n', cls='byline-meta'),
                 cls='byline'),
             cls='wrap art-head art-classic')

art_after = ('<!-- wp:post-terms {"term":"post_tag","prefix":"Tag: ","className":"art-tags"} /-->\n'
             + PAT('condividi') + PAT('box-autore'))

def toc(label):
    return HTML(f'<nav class="card toc" aria-label="{label}"><p class="eyebrow">{label}</p><ol></ol></nav>')

single = (HEADER + HTML('<div class="progress" aria-hidden="true"><i></i></div>')
          + main(
              art_head('breadcrumb')
              + G(G('<!-- wp:post-featured-image {"className":"art-cover"} /-->\n'
                    '<!-- wp:post-content {"className":"entry-content","layout":{"type":"default"}} /-->\n'
                    + art_after, cls='art-main')
                  + G(G(toc('Indice') + PAT('newsletter-sidebar'), cls='art-side-in'), cls='art-side', tag='aside'),
                  cls='wrap art-wrap art-classic-wrap')
              + G(H('Continua a leggere', 2, 'd3') + G(QUERY(3, False, 4), cls='mt-l'), cls='wrap block', tag='section'))
          + FOOTER)
write('templates/single.html', single)

pattern('articolo-libri-correlati', 'Altri articoli sui libri',
        G('<!-- wp:shortcode -->\n[gl_libri_correlati]\n<!-- /wp:shortcode -->\n', cls='wrap block', tag='section'), inserter=False)

single_libri = (HEADER + HTML('<div class="progress" aria-hidden="true"><i></i></div>')
          + main(
              art_head('breadcrumb-libri')
              + G(G('<!-- wp:post-featured-image {"className":"art-cover"} /-->\n'
                    '<!-- wp:post-content {"className":"entry-content entry-libri","layout":{"type":"default"}} /-->\n'
                    + G(PAT('manca-un-libro'), cls='mt-l') + art_after, cls='art-main')
                  + G(G(toc('I libri') + PAT('newsletter-sidebar'), cls='art-side-in'), cls='art-side', tag='aside'),
                  cls='wrap art-wrap art-classic-wrap')
              + PAT('articolo-libri-correlati'))
          + FOOTER)
write('templates/articolo-libri.html', single_libri)

write('templates/page.html', HEADER + main(
    G('<!-- wp:post-title {"level":1,"className":"d2"} /-->\n', cls='wrap page-head')
    + G('<!-- wp:post-content {"className":"entry-content","layout":{"type":"default"}} /-->\n', cls='wrap mt-l')) + FOOTER)
write('templates/page-wide.html', HEADER + main('<!-- wp:post-content {"layout":{"type":"default"}} /-->\n') + FOOTER)
write('templates/page-stack.html', HEADER + main(PAT('stack')) + FOOTER)
write('templates/page-chi-sono.html', HEADER + main(PAT('chi-sono')) + FOOTER)
write('templates/page-lavora-con-me.html', HEADER + main(PAT('lavora-con-me')) + FOOTER)
write('templates/404.html', HEADER + main(PAT('pagina-404')) + FOOTER)
write('templates/search.html', HEADER + main(
    G('<!-- wp:query-title {"type":"search","className":"d2"} /-->\n'
      '<!-- wp:search {"label":"Cerca nel sito","showLabel":false,"buttonText":"Cerca","className":"mt-m"} /-->\n', cls='wrap page-head')
    + blog_list) + FOOTER)

print('ok')
