#!/usr/bin/env python3
"""Copia menù e piede della home (index.html) in tutte le altre pagine del sito.

Uso, dalla cartella del sito:  python3 strumenti/aggiorna-menu.py
Le pagine sono le cartelle con un index.html (es. contatti/index.html).
Il menù si modifica solo nella home; questo comando lo riporta uguale ovunque,
con i percorsi giusti (../) e la voce della pagina aperta evidenziata.
"""
import pathlib
import re

RADICE = pathlib.Path(__file__).resolve().parent.parent
TESTATA = ('<a href="#contenuto" class="skip">', '</header>')
PIEDE = ('<!-- Piede -->', '</footer>')
# pagine raggiungibili solo dal piede: nessuna voce del menù da evidenziare
SOLO_PIEDE = {'non-trovata'}


def blocco(testo, inizio, fine):
    i = testo.index(inizio)
    return i, testo.index(fine, i) + len(fine)


def adatta(html, cartella):
    """Adatta un blocco della home a una pagina dentro una cartella."""
    def href(m):
        v = m.group(1)
        if re.match(r'(https?:|mailto:|tel:)', v) or v == '#contenuto':
            return m.group(0)
        return 'href="../{}"'.format('' if v == './' else v)
    html = re.sub(r'href="([^"]*)"', href, html)
    # immagini (logo): stesse regole dei link
    html = re.sub(r'(src|srcset)="assets/', r'\1="../assets/', html)
    # «Scrivi» apre il modulo a comparsa solo nella home; altrove porta alla pagina Contatti
    html = html.replace(' id="apri-contatti" aria-haspopup="dialog"', '')
    # voce attiva: quella della pagina aperta
    html = html.replace(' nav-on', '').replace(' aria-current="page"', '')
    voce = 'href="../{}/"'.format(cartella)
    html = html.replace(voce + ' class="nav-a"', voce + ' class="nav-a nav-on" aria-current="page"')
    html = html.replace(voce + ' class="mob-a"', voce + ' class="mob-a" aria-current="page"')
    # pagina Verifica copertura: evidenziato il pulsante giallo in alto
    html = html.replace(voce + ' class="cta hdr-cta"', voce + ' class="cta hdr-cta" aria-current="page"')
    html = html.replace(voce + ' class="mob-cta"', voce + ' class="mob-cta" aria-current="page"')
    # pagine dentro una tendina (Servizi, Contatti): evidenziati il pulsante della tendina e la voce nella tendina e nel cassetto
    if voce + ' class="drop-a"' in html:
        html = html.replace(voce + ' class="drop-a"', voce + ' class="drop-a" aria-current="page"')
        for tendina in re.findall(r'<li class="has-drop.*?</div>\n        </li>', html, re.S):
            if voce in tendina:
                html = html.replace(tendina, tendina.replace('class="nav-a" id="btn-', 'class="nav-a nav-on" id="btn-', 1))
        html = html.replace('<li><a ' + voce + '>', '<li><a ' + voce + ' aria-current="page">', 1)
    return html


def main():
    casa = (RADICE / 'index.html').read_text(encoding='utf-8')
    parti = [casa[slice(*blocco(casa, *b))] for b in (TESTATA, PIEDE)]
    for pagina in sorted(RADICE.glob('*/index.html')):
        cartella = pagina.parent.name
        if cartella == 'pacchetto':  # copia per l'FTP, si rifà con prepara-ftp.py
            continue
        testo = pagina.read_text(encoding='utf-8')
        nuovo = testo
        for (inizio, fine), parte in zip((TESTATA, PIEDE), parti):
            i, j = blocco(nuovo, inizio, fine)
            nuovo = nuovo[:i] + adatta(parte, cartella) + nuovo[j:]
        if cartella not in SOLO_PIEDE and 'aria-current="page"' not in nuovo.split('</header>')[0]:
            print(f'ATTENZIONE: {cartella}/ non è una voce del menù: nessuna voce evidenziata')
        if nuovo != testo:
            pagina.write_text(nuovo, encoding='utf-8')
            print(f'aggiornata {cartella}/index.html')
        else:
            print(f'già a posto {cartella}/index.html')


if __name__ == '__main__':
    main()
