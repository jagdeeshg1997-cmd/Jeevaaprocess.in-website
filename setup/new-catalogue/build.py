#!/usr/bin/env python3
"""Turn the supplier catalogue (products.csv) into the Jeevaa Process catalogue.

What it does, row by row:
  * gives every product a Jeevaa SKU (JP-<CAT>-<nnn>, variations -<nn>)
    and writes sku-map.csv (old SKU -> new SKU) for reference;
  * replaces the supplier's coined model names (trophies, bottles, pens,
    diaries, hampers ...) with Jeevaa model codes, in names and attributes;
  * fixes typos in names and attribute names;
  * writes fresh descriptions and short descriptions in Jeevaa's own words,
    keeping only the factual specifications;
  * drops the supplier's tracking columns (_source_*);
  * moves image URLs into the _jp_images meta so the import never fails
    on an image; images.php sideloads them afterwards.

Usage:  python3 -I build.py   (reads products.csv, writes products-jp.csv)
"""
import csv, hashlib, html, re, sys
from collections import OrderedDict, defaultdict
from pathlib import Path

HERE = Path(__file__).resolve().parent
SRC, OUT, MAP = HERE / 'products.csv', HERE / 'products-jp.csv', HERE / 'sku-map.csv'
ROOT = 'New catalogue'
WHATSAPP = '+91 70108 50889'
NATTR = 11

# Categories left out entirely: other people's artwork sold as merchandise.
SKIP_CATS = {'Creator Platform'}

# Supplier-specific category names -> plain names.
CAT_RENAME = {'Framease': 'Frameless Frames', 'Planease': 'Whiteboards'}

# Real third-party brands: keep their names as they are.
BRANDS = ['American Tourister', 'Supasac', 'Ninja Gear', 'Harrisons', 'Vacbott']

TYPO_NAME = [(r'\bAmerica Tourister\b', 'American Tourister'), (r'\bHarissons\b', 'Harrisons'),
             (r'\bPersentation\b', 'Presentation'), (r'\bDiwlai\b', 'Diwali'),
             (r'\bCheak\b', 'Check'), (r'\bTshirts\b', 'T-shirts'), (r'\bkeychain\b', 'Keychain'),
             (r'\s*/\s*Same-day Delivery', ''), (r'\s*-\s*Same Day Delivery', ''),
             (r'\s*\(Express Delivery\)', ''), (r'\bSame-Day\s+', ''), (r'\bBellissimo\b', 'Designer'),
             (r'\bThankyou\b', 'Thank You'), (r'\s+', ' ')]
TYPO_ATTR = {'Orientaction': 'Orientation', 'Oreintation': 'Orientation', 'Orentation': 'Orientation',
             'Print Szie': 'Print Size', 'Fastner Type': 'Fastener Type', 'Kid Name': 'Kit Name',
             'Wiro Colors': 'Wiro Colours'}
JUNK_VALUES = {'del', 'delete'}

# Categories whose products carry the supplier's coined model names.
# leaf category -> (attribute holding the model name, code prefix)
MODEL_CATS = {
    'Awards': ('Product', 'AW'), 'Drinkware': ('Product Name', 'DW'),
    'Backpacks': ('Bag Model', 'BG'), 'Pens': ('Pen Model', 'PN'),
    'Keychains': ('Keychain Model', 'KC'), 'Photo Albums': ('Album Name', 'PA'),
    'Premium Wedding Album': ('Album Name', 'WA'), 'Case Bound Diaries': ('Diary Name', 'DY'),
    'Medals': ('Medal Name', 'MD'), 'Gift Hampers': ('Kit Name', 'GH'),
    'Desktop Items': ('Model', 'DK'),
}

CAT_CODE = {
    'Photo Frames': 'PFR', 'Canvas': 'CNV', 'Photo Mugs': 'MUG', 'T-Shirts': 'TSH', 'Posters': 'PST',
    'Fridge Magnets': 'MAG', 'Photo Prints': 'PRN', 'Photo Albums': 'ALB', 'Business Cards': 'BCD',
    'Letterheads': 'LTH', 'Bill Books': 'BIL', 'Brochures': 'BRO', 'Certificates': 'CRT',
    'Greeting cards': 'GRT', 'Envelopes': 'ENV', 'ID Cards': 'IDC', 'Lanyards': 'LAN', 'Standees': 'STD',
    'Flyers': 'FLY', 'Case Bound Diaries': 'DRY', 'Organizers': 'ORG', 'Wiro Diaries': 'WDR',
    'Desk Calendars': 'DCL', 'Wall Calendars': 'WCL', 'Drinkware': 'DRK', 'Caps': 'CAP',
    'Backpacks': 'BAG', 'Keychains': 'KEY', 'Pens': 'PEN', 'Awards': 'AWD', 'Premium Wedding Album': 'WAL',
    'Medals': 'MDL', 'Tent Card': 'TNT', 'Document Printing': 'DOC', 'Photo Plaque': 'PLQ',
    'ID Card Accessories': 'IDA', 'Packaging Labels': 'LBL', 'Hang Tags': 'TAG', 'Notebooks': 'NBK',
    'Food & Cake Boxes': 'FBX', 'Door Hangers': 'DRH', 'Mono Carton Boxes': 'MCB', 'Booklets': 'BKL',
    'Cards': 'CRD', 'Rubber Stamps': 'STM', 'Design Services': 'DSN', 'Courier Poly Bags': 'CPB',
    'Shipping and Flat Mailer Boxes': 'SHB', 'Packing Tape': 'TPE', 'Printed Product Design': 'PPD',
    'Cotton Carry Bags': 'CCB', 'Paper Pouches': 'PPO', 'Pizza Boxes': 'PZB',
    'Sweatshirts and Hoodies': 'HOD', 'Banners': 'BNR', 'Button Badges': 'BDG', 'Notepads': 'NPD',
    'Bookmarks': 'BMK', 'Stickers': 'STK', 'Playing Cards': 'PLC', 'Sketch Books': 'SKB',
    'Coasters': 'CST', 'Packaging Sleeves': 'SLV', 'Danglers': 'DNG', 'Frameless Frames': 'FLF',
    'Placemats': 'PLM', 'Decals': 'DCL2', 'Mousepads': 'MSP', 'Whiteboards': 'WBD',
    'Sipper and Bottles': 'SIP', 'Mobile Accessories': 'MOB', 'Luggage Tags': 'LUG', 'Paper Bags': 'PBG',
    'Acrylic Keychain': 'AKC', 'Kids and Games': 'KID', 'Invitation Cards': 'INV',
    'Laptop Sleeves': 'LSV', 'Tote Bags': 'TOT', 'Selfie Frames': 'SLF', 'Menu Cards': 'MNU',
    'Presentation Folders': 'FLD', 'Acrylic Photo Frames': 'APF', 'Gift Hampers': 'HMP',
    'Signages & Banners': 'SGN', 'Name Plates': 'NMP', 'Sheet Stickers': 'SST',
    'Acrylic Desk Stands': 'ADS', 'Stand up Pouches': 'SUP', 'Sample Kit': 'SMP',
    'Desktop Items': 'DSK', 'Gift Wrapping Paper': 'GWP', 'Shipping Envelopes': 'SHE',
    'Casebound Notebook': 'CNB', 'Jute Bags': 'JUT',
}
CAT_CODE['Decals'] = 'DCA'

# ---------------------------------------------------------------- copy ----
# Groups decide the tone of the description. Matched on the leaf category.
GROUPS = [
    ('frames', ['Photo Frames', 'Acrylic Photo Frames', 'Frameless Frames', 'Selfie Frames', 'Photo Plaque', 'Canvas']),
    ('prints', ['Posters', 'Photo Prints']),
    ('albums', ['Photo Albums', 'Premium Wedding Album']),
    ('awards', ['Awards', 'Medals', 'Certificates']),
    ('apparel', ['T-Shirts', 'Sweatshirts and Hoodies', 'Caps']),
    ('drinkware', ['Drinkware', 'Photo Mugs', 'Sipper and Bottles']),
    ('bags', ['Backpacks', 'Laptop Sleeves', 'Tote Bags', 'Cotton Carry Bags', 'Jute Bags']),
    ('diaries', ['Case Bound Diaries', 'Wiro Diaries', 'Organizers', 'Notebooks', 'Casebound Notebook', 'Notepads', 'Sketch Books']),
    ('calendars', ['Desk Calendars', 'Wall Calendars']),
    ('stationery', ['Business Cards', 'Letterheads', 'Envelopes', 'Bill Books', 'Document Printing', 'Booklets', 'Bookmarks', 'Presentation Folders', 'Rubber Stamps']),
    ('marketing', ['Brochures', 'Flyers', 'Cards', 'Menu Cards', 'Tent Card', 'Door Hangers', 'Danglers']),
    ('invites', ['Invitation Cards', 'Greeting cards']),
    ('signage', ['Banners', 'Standees', 'Decals', 'Signages & Banners', 'Name Plates', 'Whiteboards']),
    ('idcards', ['ID Cards', 'Lanyards', 'ID Card Accessories', 'Button Badges']),
    ('labels', ['Packaging Labels', 'Stickers', 'Sheet Stickers', 'Hang Tags']),
    ('packaging', ['Mono Carton Boxes', 'Shipping and Flat Mailer Boxes', 'Food & Cake Boxes', 'Pizza Boxes', 'Courier Poly Bags', 'Paper Pouches', 'Stand up Pouches', 'Packing Tape', 'Packaging Sleeves', 'Placemats', 'Gift Wrapping Paper', 'Shipping Envelopes', 'Paper Bags']),
    ('samples', ['Sample Kit']),
    ('hampers', ['Gift Hampers']),
    ('gifts', ['Keychains', 'Acrylic Keychain', 'Pens', 'Fridge Magnets', 'Coasters', 'Acrylic Desk Stands', 'Desktop Items', 'Kids and Games', 'Playing Cards', 'Mousepads', 'Mobile Accessories', 'Luggage Tags']),
    ('design', ['Design Services', 'Printed Product Design']),
]
GROUP_OF = {c: g for g, cs in GROUPS for c in cs}

INTRO = {
    'frames': [
        'Our {name} turns a favourite photograph or a proud moment into a finished piece that is ready to display at home, at the office or at reception.',
        'The {name} is printed and assembled in our Hosur workshop, so your picture arrives framed, finished and ready to hang or stand.',
        'Give an everyday photo a permanent place on the wall with the {name}, printed sharp and finished by hand.',
    ],
    'prints': [
        'The {name} gives you bright, accurate colour on the material you choose, ideal for décor, displays and events.',
        'Print your artwork or photographs as {name} with crisp detail and colours checked by our pre-press team.',
    ],
    'albums': [
        'The {name} keeps your memories together in a printed book that you will want to open again and again.',
        'Lay out your favourite pictures in the {name}, printed on heavy photo stock and bound to last for years.',
    ],
    'awards': [
        'Recognise effort the right way with the {name}, personalised with your organisation\'s name, logo and the achiever\'s details.',
        'The {name} is a dignified way to honour employees, students and partners at annual days, sports meets and corporate events.',
        'Celebrate achievement with the {name}, finished with clean engraving or printing that stays sharp for years.',
    ],
    'apparel': [
        'The {name} carries your logo or message on comfortable fabric that teams, volunteers and customers are happy to wear.',
        'Dress your team in the {name}, printed or embroidered with your brand for events, uniforms and giveaways.',
    ],
    'drinkware': [
        'The {name} puts your logo on something people use every day, which makes it a gift that keeps your brand in view.',
        'Personalise the {name} with a name, a photo or your company logo for corporate gifting, events and celebrations.',
    ],
    'bags': [
        'The {name} is a practical bag that carries your brand wherever your team, clients or customers go.',
        'Add your logo to the {name} for employee welcome kits, conferences and premium client gifting.',
    ],
    'diaries': [
        'The {name} is a well-made writing companion, branded with your logo for employees, clients and events.',
        'Keep notes and plans in one place with the {name}, customised with your name or company branding.',
    ],
    'calendars': [
        'The {name} keeps your brand on the desk or wall of your clients for the whole year.',
        'Print your own photographs, products or brand message on the {name}, a gift that stays in use for twelve months.',
    ],
    'stationery': [
        'Professional {name} say a lot about a business before a word is spoken. We print them to the standard our corporate clients have trusted since 1975.',
        'The {name} is printed in our own Hosur press with careful colour matching, so every piece looks consistent and professional.',
        'Order {name} with confidence: our team checks your artwork before printing and keeps your files ready for repeat orders.',
    ],
    'marketing': [
        'The {name} helps you share your offer clearly, whether it is handed over the counter, posted or placed on a table.',
        'Promote your business with {name} printed in sharp colour on quality stock, with finishes that suit your brand.',
    ],
    'invites': [
        'Set the tone for your occasion with the {name}, printed on quality stock with your own design or one we create for you.',
        'The {name} is designed to make a good first impression, for weddings, family functions and corporate events alike.',
    ],
    'signage': [
        'The {name} is made to be seen, with bold colour and durable materials for shops, offices, factories and events.',
        'Make your message visible with the {name}, printed in large format at our Hosur facility and finished for indoor or outdoor use.',
    ],
    'idcards': [
        'The {name} helps your organisation identify staff, students and visitors at a glance, printed with clear photos and text.',
        'Schools, factories and offices rely on our {name} for everyday identification and access, printed in-house for consistent quality.',
    ],
    'labels': [
        'The {name} gives your products a neat, professional finish with sharp print and reliable adhesion.',
        'Brand, inform and organise with {name}, cut to your shape and printed in colours that match your packaging.',
    ],
    'packaging': [
        'The {name} protects your products and presents your brand from the moment the parcel arrives.',
        'Upgrade your packaging with the {name}, printed with your logo and sized for your products.',
    ],
    'samples': [
        'The {name} lets you see and feel the materials before you place a bulk order, so you choose with confidence.',
    ],
    'hampers': [
        'The {name} is a curated corporate gift set that can be branded with your logo for employees, clients and festive greetings.',
        'Send a gift that is remembered: the {name} brings together useful, good-looking items, each personalised with your brand.',
    ],
    'gifts': [
        'The {name} is a thoughtful personalised gift that works equally well for corporate giveaways and personal occasions.',
        'Personalise the {name} with a name, photo or logo to create a keepsake that people actually use.',
    ],
    'design': [
        'Our design team helps you get print-ready artwork without the back and forth. The {name} is handled by designers who understand how files print.',
    ],
    None: [
        'The {name} is produced at Jeevaa Process in Hosur, with the same attention to detail we have given our customers since 1975.',
    ],
}

IDEAL = {
    'frames': 'homes, offices, reception areas, gifting and award displays',
    'prints': 'home and office décor, exhibitions, retail displays and events',
    'albums': 'weddings, birthdays, travel, school memories and family milestones',
    'awards': 'annual days, employee recognition, sports events and academic achievement',
    'apparel': 'team uniforms, corporate events, college fests, marathons and brand promotion',
    'drinkware': 'corporate gifting, welcome kits, festive gifts and personal keepsakes',
    'bags': 'employee welcome kits, conferences, client gifts and retail use',
    'diaries': 'new-year gifting, employee kits, conferences and personal use',
    'calendars': 'new-year gifting to clients, dealers and employees',
    'stationery': 'offices, schools, clinics, shops and professional services',
    'marketing': 'product launches, store promotions, restaurants and events',
    'invites': 'weddings, birthdays, house-warmings, corporate events and festivals',
    'signage': 'shops, factories, offices, exhibitions and events',
    'idcards': 'factories, offices, schools, colleges and events',
    'labels': 'food products, cosmetics, retail packaging, shipping and inventory',
    'packaging': 'e-commerce shipping, food businesses, retail and gifting',
    'samples': 'checking materials and print quality before a bulk order',
    'hampers': 'Diwali and new-year gifting, employee onboarding and client appreciation',
    'gifts': 'corporate giveaways, events, birthdays and personal gifting',
    'design': 'businesses that need artwork for print or digital use',
    None: 'businesses, institutions and personal occasions',
}

GOOD_TO_KNOW = {
    'frames': 'Photos are colour-corrected before printing, and frames are packed with corner protection for safe delivery.',
    'albums': 'Our team checks every page layout before printing, so faces and text are never cut at the edges.',
    'awards': 'Send us the names and titles as a list and we will personalise each piece for you.',
    'apparel': 'Sizes can be mixed within one order. Share a size-wise list and we will pack them accordingly.',
    'drinkware': 'Print or engraving is placed to suit the shape of the product for a clean, centred look.',
    'stationery': 'We keep your approved artwork on file so repeat orders are quick and consistent.',
    'idcards': 'Send employee or student data in Excel with photos, and we will set every card for you.',
    'labels': 'Not sure about the right material? Ask us for a sample before you place a large order.',
    'packaging': 'Box and pouch sizes can be customised for bulk orders. Ask us for a quote.',
    'hampers': 'Contents can be swapped or branded to suit your budget for bulk corporate orders.',
    'signage': 'Need it installed in or around Hosur? Ask us about fitting when you order.',
}

DROP_SPEC = {'quantity priced', 'minimum quantity', 'moq'}
# Spec rows written as sales copy rather than plain facts are left out.
SALES_COPY = re.compile(r'\b(your|prevent|protect|suit|available during|minimum order|same-day|same day)\b', re.I)
# Option values that promise a service we do not offer as standard.
VALUE_MAP = {'same day delivery': 'Standard Delivery', 'same-day delivery': 'Standard Delivery'}


def map_value(v):
    return VALUE_MAP.get(v.strip().lower(), v.strip())


def h(s):
    return html.escape(s, quote=False)


def pick(options, key):
    n = int(hashlib.md5(key.encode()).hexdigest(), 16)
    return options[n % len(options)]


def leaf_of(cat):
    return cat.split('>')[-1].strip()


def spec_pairs(desc):
    out = OrderedDict()
    for k, v in re.findall(r'<th>(.*?)</th><td>(.*?)</td>', desc, flags=re.S):
        k, v = html.unescape(k).strip(), html.unescape(re.sub('<[^>]+>', ' ', v)).strip()
        k = TYPO_ATTR.get(k, k)
        if k.lower() in DROP_SPEC or not v or k.lower() in out_lower(out) or SALES_COPY.search(v):
            continue
        out[k] = map_value(v)
    return out


def out_lower(d):
    return {k.lower() for k in d}


def min_order(desc):
    m = dict((a.lower(), b) for a, b in re.findall(r'<th>(.*?)</th><td>(.*?)</td>', desc))
    v = m.get('minimum quantity', '').strip()
    return v if v.isdigit() and int(v) > 1 else ''


def describe(name, group, specs, options, minq, model):
    intro = pick(INTRO.get(group) or INTRO[None], name).format(name=h(name))
    parts = [f'<p>{intro}</p>']
    parts.append(f'<p><strong>Ideal for:</strong> {IDEAL.get(group, IDEAL[None])}.</p>')
    if options:
        parts.append('<h3>Choose your options</h3><ul>')
        for k, vals in options:
            parts.append(f'<li><strong>{h(k)}:</strong> {h(", ".join(vals))}</li>')
        parts.append('</ul>')
    rows = list(specs.items())
    if model:
        rows.insert(0, ('Jeevaa model', model))
    if minq:
        rows.append(('Minimum order', f'{minq} units'))
    if rows:
        parts.append('<h3>Specifications</h3><table><tbody>')
        for k, v in rows:
            parts.append(f'<tr><th>{h(k)}</th><td>{h(v)}</td></tr>')
        parts.append('</tbody></table>')
    if group in GOOD_TO_KNOW:
        parts.append(f'<p><strong>Good to know:</strong> {GOOD_TO_KNOW[group]}</p>')
    parts.append(
        '<h3>How your order is made</h3><ol>'
        '<li>Choose your options and place the order, or send us an enquiry.</li>'
        '<li>Share your artwork, or ask our design team to prepare it for you.</li>'
        '<li>We send a digital proof. Printing starts only after you approve it.</li>'
        '<li>Your order is produced at our Hosur facility and dispatched with tracking.</li></ol>'
        f'<p>Need bulk quantities, special sizes or a corporate quote? Message us on WhatsApp at {WHATSAPP}. '
        'Jeevaa Process has served businesses, schools and institutions since 1975.</p>')
    return ''.join(parts)


def short_desc(name, group, highlights):
    lead = {
        'awards': 'Personalised recognition, finished to a premium standard.',
        'apparel': 'Custom branded apparel for teams and events.',
        'drinkware': 'Personalised drinkware with your logo, name or photo.',
        'labels': 'Custom printed labels and stickers for your products.',
        'packaging': 'Branded packaging made for your business.',
        'hampers': 'Curated gift set that can carry your brand.',
        'stationery': 'Business printing, done professionally since 1975.',
        'signage': 'Durable, high-visibility printing for your space.',
    }.get(group, 'Custom printed at Jeevaa Process, Hosur.')
    li = ''.join(f'<li>{h(k)}: {h(v)}</li>' for k, v in highlights[:4])
    return f'<p>{lead}</p>' + (f'<ul>{li}</ul>' if li else '')


# ------------------------------------------------------------- naming ----
def clean_name(n):
    for pat, rep in TYPO_NAME:
        n = re.sub(pat, rep, n)
    return n.strip(' -')


COLOURS = r'(Black|White|Brown|Grey|Gray|Green|Tan|Beige|Blue|Red|Yellow|Gold|Silver|Bronze|Purple|Pink|Neon Pink|Dark Blue|Pink Blue)'


def colour_suffix(n):
    m = re.search(r'(?:\s+-\s*|-|\s+)' + COLOURS + r'$', n, flags=re.I)
    return m.group(1).title() if m else ''


def drink_noun(n):
    low = n.lower()
    noun = next((w for w in ('tumbler', 'mug', 'bottle', 'sipper') if w in low), 'bottle')
    qual = []
    if 'spill' in low: qual.append('Spill-Free')
    if 'hot & cold' in low or 'insulated' in low: qual.append('Insulated')
    if ' ss ' in f' {low} ' or 'steel' in low: qual.append('Steel')
    if 'glass' in low: qual.append('Glass')
    if 'ceramic' in low: qual.append('Ceramic')
    cap = re.search(r'(\d{3,4})\s*ml', low)
    base = ' '.join(qual + [noun.title()])
    return base + (f' {cap.group(1)} ml' if cap else '')


def model_name(leaf, old, attrs, code):
    """Name for a product whose supplier name is a coined model name."""
    col = colour_suffix(old)
    if leaf == 'Awards':
        t = attrs.get('Type', '')
        mat = {'Wood': 'Wooden', 'Fibre': 'Fibre', 'Metal': 'Metal', 'Acrylic': 'Acrylic', 'Crystal': 'Crystal'}.get(t, t)
        kind = 'Plaque' if 'plaque' in old.lower() else ('Award' if t in ('Crystal', 'Acrylic') else 'Trophy')
        if 'rossette' in old.lower() or 'rossotte' in old.lower():
            kind = 'Rosette Trophy'
        base = f'{mat} {kind}'.strip()
    elif leaf == 'Drinkware':
        base = drink_noun(old)
    elif leaf == 'Backpacks':
        base = 'Laptop Sleeve' if 'sleeve' in old.lower() else 'Laptop Bag'
    elif leaf == 'Pens':
        low = old.lower()
        base = 'Roller Ball Pen' if 'roller' in low else ('Metal Pen' if 'metal' in low else ('Executive Pen' if 'executive' in low else 'Ballpoint Pen'))
    elif leaf == 'Keychains':
        base = 'Metal Keychain' if 'metal' in old.lower() else ('Leather Keychain' if 'vintage' in old.lower() else 'Engraved Keychain')
    elif leaf in ('Photo Albums', 'Premium Wedding Album'):
        rest = re.sub(r'^(Eterna|Unica|Arden|Crest|Orian|Serene|Sterling|Terra|Heritage|Luxe|Legacy|Regal|ACROLUXE PRO)\s+', '', old, flags=re.I)
        base = rest.title() if rest.isupper() else rest
        if not re.search(r'album|book', base, flags=re.I):
            base += ' Photo Album'
    elif leaf == 'Case Bound Diaries':  # only the coined lines reach here
        g = attrs.get('Product Group', 'Diaries')
        base = {'Leatherette Diaries': 'Leatherette Diary', 'Softbound Diaries': 'Softbound Diary'}.get(g, 'Casebound Diary')
    elif leaf == 'Medals':
        base = 'Award Medal'
    elif leaf == 'Gift Hampers':
        low = old.lower()
        base = 'Corporate Gift Set' if 'set' in low or 'collection' in low else 'Corporate Gift Hamper'
    elif leaf == 'Desktop Items':
        base = 'Wooden Desk Calendar' if 'calendar' in old.lower() else 'Desktop Organiser'
    else:
        base = old
    return f'{base} {code}' + (f' - {col}' if col and leaf != 'Photo Albums' else '')


# Names in model categories that are already plain descriptions: keep them.
KEEP_NAME = {
    'Pens': r'^(Slim Stylus|Wooden|Bulk)\b',
    'Backpacks': r'^Bulk\b',
    'Case Bound Diaries': r'^(?!(Retrova|Office Orbit|Nimbus|Amber)\b)',
    'Gift Hampers': r'^((Starter|Professional|Executive) Kit \d+|(Classic|Modern) Gift Set)$',
    'Drinkware': r'^Glass Bottle\b',
}


def keeps_name(leaf, name):
    if any(b.lower() in name.lower() for b in BRANDS):
        return True
    pat = KEEP_NAME.get(leaf)
    return bool(pat and re.search(pat, name))


def model_or_value(v, i, model_attr, brand, map_model):
    an = TYPO_ATTR.get(v[f'Attribute {i} name'], v[f'Attribute {i} name'])
    val = v[f'Attribute {i} value(s)']
    return map_model(val) if an == model_attr and not brand else map_value(val)


# --------------------------------------------------------------- main ----
def main():
    rows = list(csv.DictReader(open(SRC, encoding='utf-8')))
    header = list(rows[0].keys())
    parents = [r for r in rows if r['Type'] != 'variation']
    vars_by_parent = defaultdict(list)
    for r in rows:
        if r['Type'] == 'variation':
            vars_by_parent[r['Parent']].append(r)

    out, sku_map, counters, model_codes = [], [], defaultdict(int), {}
    names_seen = defaultdict(int)
    skipped = 0

    for p in parents:
        path = [c.strip() for c in p['Categories'].split('>')][1:]
        if any(c in SKIP_CATS for c in path):
            skipped += 1
            continue
        path = [CAT_RENAME.get(c, c) for c in path]
        leaf = path[-1]
        group = GROUP_OF.get(leaf)
        code = CAT_CODE[leaf]
        counters[code] += 1
        new_sku = f'JP-{code}-{counters[code]:03d}'

        # attributes (rename typos, map model names to codes, drop junk)
        kids = vars_by_parent[p['SKU']]
        model_attr, mprefix = MODEL_CATS.get(leaf, (None, None))
        brand = keeps_name(leaf, clean_name(p['Name']))
        used = defaultdict(set)
        for v in kids:
            for i in range(1, NATTR + 1):
                if v[f'Attribute {i} name']:
                    used[TYPO_ATTR.get(v[f'Attribute {i} name'], v[f'Attribute {i} name'])].add(v[f'Attribute {i} value(s)'])

        def map_model(val):
            key = (leaf, val.strip().lower())
            if key not in model_codes:
                n = sum(1 for k in model_codes if k[0] == leaf) + 1
                model_codes[key] = f'{mprefix}-{n:02d}'
            return model_codes[key]

        attrs_old = {p[f'Attribute {i} name']: p[f'Attribute {i} value(s)'] for i in range(1, NATTR + 1) if p[f'Attribute {i} name']}
        options, highlights, model_label = [], [], ''
        newp = dict(p)
        for i in range(1, NATTR + 1):
            an = p[f'Attribute {i} name']
            if not an:
                continue
            an2 = TYPO_ATTR.get(an, an)
            vals = [v.strip() for v in p[f'Attribute {i} value(s)'].split(',') if v.strip()]
            vals = [map_value(v) for v in vals if v.lower() not in JUNK_VALUES]
            if an.lower() == 'delete' and not used.get(an):
                for f in ('name', 'value(s)', 'visible', 'global', 'default'):
                    newp[f'Attribute {i} {f}'] = ''
                continue
            if an2 == model_attr and not brand:
                if kids and used.get(an2):
                    vals = [v for v in vals if v in used[an2]] or vals
                vals = [map_model(v) for v in vals]
                an2 = 'Model'
                model_label = vals[0] if len(vals) == 1 else ''
                if p[f'Attribute {i} default']:
                    newp[f'Attribute {i} default'] = map_model(p[f'Attribute {i} default'])
            elif p[f'Attribute {i} default']:
                newp[f'Attribute {i} default'] = map_value(p[f'Attribute {i} default'])
            newp[f'Attribute {i} name'] = an2
            newp[f'Attribute {i} value(s)'] = ', '.join(vals)
            if an2 not in ('Pack Quantity', 'Model') and vals:
                if len(vals) > 1:
                    options.append((an2, vals))
                else:
                    highlights.append((an2, vals[0]))

        # name
        old_name = p['Name']
        name = clean_name(old_name)
        if model_attr and not brand:
            mval = attrs_old.get(model_attr, '')
            code_for_name = model_label or (map_model(mval.split(',')[0]) if mval else f'{mprefix}-{counters[code]:02d}')
            name = model_name(leaf, name, attrs_old, code_for_name)
        names_seen[name.lower()] += 1
        if names_seen[name.lower()] > 1:
            name = f'{name} ({names_seen[name.lower()]})'
        newp['Name'] = name

        # copy
        specs = spec_pairs(p['Description'])
        if model_attr and not brand:
            specs = OrderedDict((k, v) for k, v in specs.items()
                                if k.lower() not in {model_attr.lower(), 'product name', 'product', 'kit name', 'model'})
        newp['Description'] = describe(name, group, specs, options, min_order(p['Description']), model_label)
        hl = highlights or [(k, v) for k, v in specs.items()][:4]
        newp['Short description'] = short_desc(name, group, hl)
        newp['Categories'] = ' > '.join([ROOT] + path)
        newp['SKU'] = new_sku
        newp['Meta: _jp_images'] = p['Images']
        newp['Images'] = ''
        newp['Meta: _jp_old_sku'] = p['SKU']
        out.append(newp)
        sku_map.append((p['SKU'], new_sku, old_name, name))

        for j, v in enumerate(kids, 1):
            nv = dict(v)
            nv['SKU'] = f'{new_sku}-{j:02d}'
            nv['Parent'] = new_sku
            vals = [v[f'Attribute {i} value(s)'] for i in range(1, NATTR + 1) if v[f'Attribute {i} value(s)']]
            nv['Name'] = name + (' - ' + ', '.join(model_or_value(v, i, model_attr, brand, map_model) for i in range(1, NATTR + 1) if v[f'Attribute {i} value(s)']) if vals else '')
            for i in range(1, NATTR + 1):
                an = v[f'Attribute {i} name']
                if not an:
                    continue
                an2 = TYPO_ATTR.get(an, an)
                if an2 == model_attr and not brand:
                    nv[f'Attribute {i} value(s)'] = map_model(v[f'Attribute {i} value(s)'])
                    an2 = 'Model'
                else:
                    nv[f'Attribute {i} value(s)'] = map_value(v[f'Attribute {i} value(s)'])
                nv[f'Attribute {i} name'] = an2
            nv['Meta: _jp_images'] = ''
            nv['Meta: _jp_old_sku'] = v['SKU']
            out.append(nv)
            sku_map.append((v['SKU'], nv['SKU'], v['Name'], nv['Name']))

    cols = [c for c in header if not c.startswith('Meta: _source_')] + ['Meta: _jp_images', 'Meta: _jp_old_sku']
    with open(OUT, 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, fieldnames=cols, extrasaction='ignore')
        w.writeheader()
        w.writerows(out)
    with open(MAP, 'w', newline='', encoding='utf-8') as f:
        w = csv.writer(f)
        w.writerow(['old_sku', 'new_sku', 'old_name', 'new_name'])
        w.writerows(sku_map)
    np = sum(1 for r in out if r['Type'] != 'variation')
    print(f'products {np}, variations {len(out) - np}, skipped {skipped}', file=sys.stderr)


if __name__ == '__main__':
    main()
