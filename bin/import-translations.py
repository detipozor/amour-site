#!/usr/bin/env python3
"""
Bring a reviewed translation file back into the site: the pair of bin/export-translations.py.

Usage:
    python3 bin/import-translations.py de ~/Downloads/amour-de-final.txt            # write the changes
    python3 bin/import-translations.py de ~/Downloads/amour-de-final.txt --dry-run  # only list them

Reads every entry (number, EN line, translated line) and, where the translation differs from the site, writes it
into amour-core/data/<lang>.json (page titles and texts) and languages/<locale>.po, matching on the English text.
A text the dictionary keeps with line breaks or HTML is listed for a hand edit instead. Then run `npm run i18n`
(the .po → .mo and .l10n.php) and `npm run wp:reset` (the dictionary → the pages).
"""

import json
import re
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
DATA = ROOT / 'wp-content' / 'plugins' / 'amour-core' / 'data'
LANGUAGES = ROOT / 'wp-content' / 'themes' / 'amour' / 'languages'
LOCALES = {'de': 'de_DE', 'pl': 'pl_PL'}


def norm(text):
    text = re.sub(r'<[^>]+>', ' ', text).replace('\u00a0', ' ')
    return re.sub(r'\s+', ' ', text).strip()


def entries(path, lang):
    """(number, EN, translation) from a review file."""
    tag = lang.upper()
    out, number, en = [], None, None
    for line in Path(path).expanduser().read_text(encoding='utf-8').splitlines():
        if re.match(r'^' + tag + r'-\d{3}\b', line):
            number, en = line.split()[0], None
        elif number and line.startswith('EN: '):
            en = line[4:]
        elif number and en is not None and line.startswith(tag + ': '):
            out.append((number, en, line[len(tag) + 2:]))
            number, en = None, None
    return out


def po_escape(text):
    return text.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n').replace('\t', '\\t')


def po_unescape(text):
    return json.loads('"' + text + '"')


def main():
    args = [a for a in sys.argv[1:] if not a.startswith('--')]
    dry = '--dry-run' in sys.argv
    lang, review = args[0], args[1]

    data_path = DATA / (lang + '.json')
    data = json.loads(data_path.read_text(encoding='utf-8'))
    po_path = LANGUAGES / (LOCALES[lang] + '.po')
    po = po_path.read_text(encoding='utf-8').split('\n')

    # English text → where it lives: the dictionary (titles, strings) and the .po (line numbers of msgstr).
    where = {}
    for section in ('titles', 'strings'):
        for key in data[section]:
            where.setdefault(norm(key), []).append(('json', section, key))
    i = 0
    while i < len(po):
        m = re.match(r'^msgid "(.*)"$', po[i])
        if m and m.group(1):
            msgid, plural, j = po_unescape(m.group(1)), None, i + 1
            if j < len(po) and po[j].startswith('msgid_plural '):
                plural = po_unescape(po[j][len('msgid_plural "'):-1])
                j += 1
            ctx = po[i - 1] if i and po[i - 1].startswith('msgctxt ') else ''
            if 'date' not in ctx and 'calendar' not in ctx:
                lines = []
                while j < len(po) and po[j].startswith('msgstr'):
                    lines.append(j)
                    j += 1
                en = msgid + (' | ' + plural if plural else '')
                where.setdefault(norm(en), []).append(('po', lines, bool(plural)))
            i = j
        else:
            i += 1

    def current(place):
        if place[0] == 'json':
            return data[place[1]][place[2]]
        return ' | '.join(po_unescape(re.sub(r'^msgstr(\[\d\])? "(.*)"$', r'\2', po[n])) for n in place[1])

    # The same English text can stand in several places with different translations (the menu "Stay" and the
    # label "Stay"). Each entry of the file is one of them: an entry that keeps its text claims the place with that
    # text; the changed entry gets the places left over.
    todo = entries(review, lang)
    targets, by_hand = {}, []
    for en_norm in {norm(en) for _, en, _ in todo}:
        same = [(number, new) for number, en, new in todo if norm(en) == en_norm]
        places = where.get(en_norm, [])
        if len(same) == 1:
            targets[same[0][0]] = places
            continue
        left = list(places)
        for number, new in same:
            mine = [p for p in left if norm(current(p)) == norm(new)]
            targets[number] = mine
            left = [p for p in left if p not in mine]
        rest = [number for number, _ in same if not targets[number]]
        for number in rest:
            targets[number] = left if len(rest) == 1 else []
            if len(rest) > 1:
                by_hand.append((number, en_norm, 'several places', dict(same)[number]))

    changed, missing = 0, []
    for number, en, new in todo:
        places = targets.get(number)
        if not where.get(norm(en)):
            missing.append((number, en))
            continue
        for place in places:
            if place[0] == 'json':
                _, section, key = place
                old = data[section][key]
                if norm(old) == norm(new):
                    continue
                if '\n' in old or '<' in old:
                    by_hand.append((number, key, old, new))
                    continue
                data[section][key] = new
            else:
                _, lines, plural = place
                forms = [f.strip() for f in new.split(' | ')] if plural else [new]
                old = [po_unescape(re.sub(r'^msgstr(\[\d\])? "(.*)"$', r'\2', po[n])) for n in lines]
                if [norm(o) for o in old] == [norm(f) for f in forms]:
                    continue
                if len(forms) != len(lines):
                    by_hand.append((number, en, ' | '.join(old), new))
                    continue
                for n, form in zip(lines, forms):
                    prefix = re.match(r'^(msgstr(\[\d\])?) ', po[n]).group(1)
                    po[n] = prefix + ' "' + po_escape(form) + '"'
            changed += 1
            print('%s  %s' % (number, new[:90]))

    if not dry:
        data_path.write_text(json.dumps(data, ensure_ascii=False, indent='\t') + '\n', encoding='utf-8')
        po_path.write_text('\n'.join(po), encoding='utf-8')
    print('\n%s: %d changes%s' % (lang, changed, ' (dry run, nothing written)' if dry else ''))
    for number, key, old, new in by_hand:
        print('BY HAND %s  %r\n   was: %r\n   new: %r' % (number, key[:80], old[:200], new[:200]))
    for number, en in missing:
        print('NOT FOUND %s  %r' % (number, en[:100]))


if __name__ == '__main__':
    main()
