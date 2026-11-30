#!/usr/bin/env python3
"""
Export the German and Polish texts of the site for a native speaker to read.

Usage (the local site must be running, `npm run wp:start`):
    python3 bin/export-translations.py            # both languages
    python3 bin/export-translations.py de         # one language

Writes docs/translation-review/<lang>-review.txt: a note for the reader, then every text as
English original + translation, grouped by the page where it first appears, in page order.
Sources: amour-core/data/<lang>.json (page texts) and languages/<locale>.po (template texts).
"""

import html
import json
import re
import sys
import urllib.request
from html.parser import HTMLParser
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
SITE = 'http://localhost:8888'
OUT = ROOT / 'docs' / 'translation-review'
THEME = ROOT / 'wp-content' / 'themes' / 'amour'
DATA = ROOT / 'wp-content' / 'plugins' / 'amour-core' / 'data'
NOTES = Path(__file__).resolve().parent / 'translation-review'


def pages(lang):
    """Page paths in site order, from tests/e2e/pages.js (one list per language)."""
    js = (ROOT / 'tests' / 'e2e' / 'pages.js').read_text(encoding='utf-8')
    block = re.search(r'PAGES_' + lang.upper() + r'\s*=\s*\[(.*?)\];', js, re.S).group(1)
    return re.findall(r"'([^']+)'", block)


def norm(text):
    text = html.unescape(re.sub(r'<[^>]+>', ' ', text))
    return re.sub(r'\s+', ' ', text.replace(' ', ' ')).strip()


class Text(HTMLParser):
    """Visible text, image descriptions and the Google description of a page, in document order."""

    SKIP = {'script', 'style', 'svg', 'noscript', 'template'}

    def __init__(self):
        super().__init__(convert_charrefs=True)
        self.parts = []  # (text, kind)
        self.stack = []
        self.skip = 0

    def handle_starttag(self, tag, attrs):
        a = dict(attrs)
        if tag in self.SKIP:
            self.skip += 1
        if tag == 'meta' and a.get('name') == 'description':
            self.parts.append((a.get('content') or '', 'google'))
        for key in ('alt', 'aria-label', 'placeholder'):
            if a.get(key):
                self.parts.append((a[key], 'alt' if key == 'alt' else 'aria'))
        if tag not in ('meta', 'img', 'input', 'br', 'hr', 'link', 'source', 'use', 'path'):
            self.stack.append((tag, a.get('class') or ''))

    def handle_endtag(self, tag):
        if tag in self.SKIP and self.skip:
            self.skip -= 1
        for i in range(len(self.stack) - 1, -1, -1):
            if self.stack[i][0] == tag:
                del self.stack[i:]
                break

    def handle_data(self, data):
        if self.skip or not data.strip():
            return
        tags = [t for t, _ in self.stack]
        classes = ' '.join(c for _, c in self.stack)
        kind = 'text'
        if 'button' in tags or ('a' in tags and re.search(r'btn|button|cta', classes)):
            kind = 'button'
        elif any(h in tags for h in ('h1', 'h2', 'h3')):
            kind = 'heading'
        elif 'title' in tags:
            kind = 'title'
        self.parts.append((data, kind))


def fetch(path):
    with urllib.request.urlopen(SITE + path) as response:
        raw = response.read().decode('utf-8')
    parser = Text()
    parser.feed(raw)
    visible = [(norm(t), k) for t, k in parser.parts]
    # Map places and the booking calendar come as JSON inside scripts.
    scripts = re.sub(r'\\u([0-9a-fA-F]{4})', lambda m: chr(int(m.group(1), 16)), raw).replace('\\/', '/')
    return visible, norm(scripts)


def read_po(path):
    """Entries of a .po file: msgctxt, msgid, msgid_plural, msgstr list, references."""
    entries, cur, key = [], None, None

    def unq(s):
        return json.loads(s)

    for line in path.read_text(encoding='utf-8').splitlines() + ['']:
        if not line.strip():
            if cur and cur.get('msgid'):
                entries.append(cur)
            cur, key = None, None
            continue
        cur = cur or {'refs': [], 'msgstr': {}}
        if line.startswith('#:'):
            cur['refs'] += line[2:].split()
        elif line.startswith('#'):
            continue
        elif line.startswith('"'):
            if isinstance(key, int):
                cur['msgstr'][key] += unq(line)
            elif key:
                cur[key] += unq(line)
        else:
            m = re.match(r'(msgctxt|msgid_plural|msgid|msgstr)(?:\[(\d)\])?\s+(".*")$', line)
            if not m:
                continue
            name, idx, val = m.group(1), m.group(2), unq(m.group(3))
            if name == 'msgstr':
                key = int(idx or 0)
                cur['msgstr'][key] = val
            else:
                key = name
                cur[name] = val
    return entries


AREAS = [
    (('page-book.php', 'inc/booking.php', 'template-parts/date-search.php'), 'booking'),
    (('page-contact.php', 'inc/contact-form.php'), 'contact'),
    (('template-parts/cookie-banner.php',), 'cookies'),
    (('page-thanks.php',), 'thanks'),
    (('404.php',), 'notfound'),
    (('page-legal.php',), 'legal'),
]


def area(refs):
    files = [r.rsplit(':', 1)[0] for r in refs]
    for names, label in AREAS:
        if any(f in names for f in files):
            return label
    return 'common'


def items(lang, locale):
    """Every pair to check: dict(en, tr, plural, source, area)."""
    out = []
    data = json.loads((DATA / (lang + '.json')).read_text(encoding='utf-8'))
    for en, tr in list(data.get('titles', {}).items()) + list(data['strings'].items()):
        if isinstance(tr, str) and tr.strip() and norm(tr) != norm(en):
            out.append({'en': en, 'tr': tr, 'plural': False, 'area': 'other'})
    for e in read_po(THEME / 'languages' / (locale + '.po')):
        ctx = e.get('msgctxt', '')
        if 'date' in ctx or 'calendar' in ctx:
            continue  # date patterns: shown as examples in the note
        forms = [e['msgstr'][i] for i in sorted(e['msgstr'])]
        if not any(f.strip() for f in forms):
            continue
        if e.get('msgid_plural'):
            out.append({'en': e['msgid'] + ' | ' + e['msgid_plural'], 'tr': ' | '.join(forms), 'plural': True,
                        'area': area(e['refs'])})
        elif norm(forms[0]) != norm(e['msgid']):
            out.append({'en': e['msgid'], 'tr': forms[0], 'plural': False, 'area': area(e['refs'])})
    # The same English text can come from both sources: keep it once.
    seen, unique = set(), []
    for it in out:
        k = (norm(it['en']), norm(it['tr']))
        if k not in seen:
            seen.add(k)
            unique.append(it)
    return unique


def pattern(tr):
    """A regex for a translation with %s / %d / %1$s codes."""
    parts = re.split(r'%(?:\d\$)?[sd]', norm(tr))
    return re.compile('.+?'.join(re.escape(p) for p in parts)) if len(parts) > 1 else None


def place(lang, all_items):
    """Assign every item to the first page where its translation shows, in page order."""
    for path in pages(lang):
        visible, scripts = fetch(path)
        flat = [(t, k) for t, k in visible if t]
        for it in all_items:
            if 'page' in it:
                continue
            tr = norm(it['tr'].split(' | ')[0]) if it['plural'] else norm(it['tr'])
            rx = pattern(tr)
            for pos, (text, kind) in enumerate(flat):
                literal = len(re.sub(r'%(?:\d\$)?[sd]', '', tr))
                if rx:
                    found = rx.fullmatch(text) or (literal > 24 and rx.search(text))
                else:
                    found = tr and (text == tr or (len(tr) > 24 and tr in text))
                if found:
                    it.update(page=path, pos=pos, kind=kind)
                    break
            else:
                if tr and not rx and len(tr) > 3 and tr in scripts:
                    it.update(page=path, pos=10 ** 6, kind='interactive')
    return all_items


def render(lang, all_items, note):
    labels = note['labels']
    lines = [note['header'].rstrip(), '']
    groups = []
    for path in pages(lang):
        on_page = sorted((it for it in all_items if it.get('page') == path), key=lambda it: it['pos'])
        if on_page:
            groups.append((note['page'] + ' ' + path, on_page))
    # A dictionary text found on no page and in no source any more is left over from an older draft: skip it.
    sources = '\n'.join(
        f.read_text(encoding='utf-8') for f in
        [ROOT / 'assets' / 'manifest.csv'] + sorted(DATA.glob('*.json')) + sorted(DATA.parent.glob('inc/*.php'))
        + sorted(THEME.rglob('*.php')) + sorted(THEME.glob('assets/js/*.js'))
        if f.name not in ('de.json', 'pl.json') and 'languages' not in f.parts
    )
    rest = [it for it in all_items if 'page' not in it and (it['area'] != 'other' or it['en'] in sources
                                                              or json.dumps(it['en'])[1:-1] in sources)]
    for key in ('booking', 'contact', 'cookies', 'thanks', 'notfound', 'legal', 'common', 'other'):
        chunk = [it for it in rest if it['area'] == key]
        if chunk:
            groups.append((labels[key], chunk))
    n = 0
    for title, chunk in groups:
        lines += ['', '=' * 72, title, '=' * 72, '']
        for it in chunk:
            n += 1
            tags = []
            if it['plural']:
                tags.append(note['plural'])
            if it.get('kind') in note['kinds']:
                tags.append(note['kinds'][it['kind']])
            lines.append('%s-%03d%s' % (lang.upper(), n, ('   (' + '; '.join(tags) + ')') if tags else ''))
            lines.append('EN: ' + norm(it['en']))
            lines.append(lang.upper() + ': ' + norm(it['tr']))
            lines.append('')
    lines += ['', note['footer'].rstrip(), '']
    words = sum(len(norm(it['tr']).split()) for _, chunk in groups for it in chunk)
    return '\n'.join(lines).replace('{COUNT}', str(n)).replace('{WORDS}', str(round(words, -2))), n, words


# Section names and marks in the reader's language; the note itself is bin/translation-review/<lang>.txt.
WORDS = {
    'de': {
        'page': 'SEITE',
        'plural': 'Mehrzahl',
        'kinds': {'button': 'Button', 'heading': 'Überschrift', 'alt': 'Bildbeschreibung', 'google': 'Google',
                  'title': 'Seitentitel', 'aria': 'Vorlesetext', 'interactive': 'Karte oder Kalender'},
        'labels': {
            'booking': 'BUCHUNG UND KALENDER: Meldungen, die erst während der Buchung erscheinen',
            'contact': 'KONTAKTFORMULAR: Meldungen und Fehler',
            'cookies': 'COOKIE-HINWEIS',
            'thanks': 'SEITE NACH DER BUCHUNG',
            'notfound': 'SEITE NICHT GEFUNDEN (404)',
            'legal': 'RECHTLICHE SEITEN: Hinweise',
            'common': 'AUF MEHREREN SEITEN: Menü, Fußzeile und Kleinteile',
            'other': 'WEITERE TEXTE: Karte, Fragen und Bildbeschreibungen',
        },
        'footer': 'Ende der Datei. Vielen Dank für Ihre Hilfe!',
    },
    'pl': {
        'page': 'STRONA',
        'plural': 'liczba mnoga',
        'kinds': {'button': 'przycisk', 'heading': 'nagłówek', 'alt': 'opis zdjęcia', 'google': 'Google',
                  'title': 'tytuł strony', 'aria': 'tekst dla czytnika ekranu', 'interactive': 'mapa lub kalendarz'},
        'labels': {
            'booking': 'REZERWACJA I KALENDARZ: komunikaty widoczne dopiero podczas rezerwacji',
            'contact': 'FORMULARZ KONTAKTOWY: komunikaty i błędy',
            'cookies': 'BANER COOKIES',
            'thanks': 'STRONA PO REZERWACJI',
            'notfound': 'STRONA NIE ZNALEZIONA (404)',
            'legal': 'STRONY PRAWNE: uwagi',
            'common': 'NA WIELU STRONACH: menu, stopka i drobne elementy',
            'other': 'INNE TEKSTY: mapa, pytania i opisy zdjęć',
        },
        'footer': 'Koniec pliku. Bardzo dziękujemy za pomoc!',
    },
}


def main():
    langs = sys.argv[1:] or ['de', 'pl']
    OUT.mkdir(parents=True, exist_ok=True)
    for lang in langs:
        locale = {'de': 'de_DE', 'pl': 'pl_PL'}[lang]
        note = dict(WORDS[lang], header=(NOTES / (lang + '.txt')).read_text(encoding='utf-8'))
        all_items = place(lang, items(lang, locale))
        text, n, words = render(lang, all_items, note)
        target = OUT / (lang + '-review.txt')
        target.write_text(text, encoding='utf-8')
        print('%s: %d texts, %d words -> %s' % (lang, n, words, target.relative_to(ROOT)))


if __name__ == '__main__':
    main()
