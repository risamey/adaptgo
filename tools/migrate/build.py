"""
Дамп OpenCart (raw.json) → catalog.json для импортёра WP.
В выход идёт ТОЛЬКО каталог: никаких клиентов, заказов, адресов.
"""
import collections
import html
import itertools
import json
import re
from datetime import date

d = json.load(open('raw.json'))
RU = '1'
TODAY = date.today().isoformat()

TR = dict(zip('абвгдеёжзийклмнопрстуфхцчшщъыьэюя',
              ['a', 'b', 'v', 'g', 'd', 'e', 'e', 'zh', 'z', 'i', 'j', 'k', 'l', 'm', 'n', 'o', 'p', 'r', 's', 't', 'u', 'f',
               'h', 'c', 'ch', 'sh', 'sh', '', 'y', '', 'e', 'yu', 'ya']))


def translit(s: str) -> str:
    s = html.unescape(s).lower()
    s = ''.join(TR.get(c, c) for c in s)
    s = re.sub(r'[^a-z0-9]+', '-', s).strip('-')
    return s[:180].rstrip('-')


def clean_html(s: str) -> str:
    s = html.unescape(s or '')
    s = re.sub(r'</?o:p>', '', s)
    s = re.sub(r'\s(class|style|lang|align)="[^"]*"', '', s)
    s = re.sub(r'<span>\s*</span>|<p>(\s|&nbsp;|<br\s*/?>)*</p>', '', s)
    s = re.sub(r'<span>(.*?)</span>', r'\1', s, flags=re.S)
    s = re.sub(r'\n{3,}', '\n\n', s.replace('\r', ''))
    return s.strip()


def text(s: str) -> str:
    return re.sub(r'\s+', ' ', html.unescape(s or '')).strip()


def img(path: str) -> str:
    return path.strip() if path and path.strip() and not path.endswith('no_image.png') else ''


def num(v, default=0.0) -> float:
    try:
        return float(v)
    except (TypeError, ValueError):
        return default


# ---------- справочники ----------
alias = {a['query']: a['keyword'].strip() for a in d['oc_url_alias'] if a['keyword'].strip()}
desc = lambda table, key: {r[key]: r for r in d[table] if r['language_id'] == RU}

cat_desc = desc('oc_category_description', 'category_id')
prod_desc = desc('oc_product_description', 'product_id')
attr_name = {r['attribute_id']: text(r['name']) for r in d['oc_attribute_description'] if r['language_id'] == RU}
attr_sort = {r['attribute_id']: int(r['sort_order']) for r in d['oc_attribute']}
opt_name = {r['option_id']: text(r['name']) for r in d['oc_option_description'] if r['language_id'] == RU}
opt_type = {r['option_id']: r['type'] for r in d['oc_option']}
optval_name = {r['option_value_id']: text(r['name']) for r in d['oc_option_value_description'] if r['language_id'] == RU}
optval_sort = {r['option_value_id']: int(r['sort_order']) for r in d['oc_option_value']}
stock_name = {r['stock_status_id']: text(r['name']) for r in d['oc_stock_status'] if r['language_id'] == RU}
mfr_desc = desc('oc_manufacturer_description', 'manufacturer_id') if d.get('oc_manufacturer_description') else {}

used_slugs = collections.defaultdict(set)


def unique_slug(kind: str, wanted: str) -> str:
    base = wanted or kind
    slug, i = base, 2
    while slug in used_slugs[kind]:
        slug, i = f'{base}-{i}', i + 1
    used_slugs[kind].add(slug)
    return slug


# ---------- категории ----------
cats_raw = {c['category_id']: c for c in d['oc_category']}


def cat_path_ids(cid):
    out = []
    while cid and cid != '0' and cid in cats_raw and cid not in out:
        out.insert(0, cid)
        cid = cats_raw[cid]['parent_id']
    return out


categories = []
redirect_keywords = {}  # последний сегмент старого ЧПУ → [тип, oc_id]
for cid in sorted(cats_raw, key=lambda x: (len(cat_path_ids(x)), int(cats_raw[x]['sort_order']), int(x))):
    c, ds = cats_raw[cid], cat_desc.get(cid, {})
    name = text(ds.get('name', '')) or f'Категория {cid}'
    kw = alias.get(f'category_id={cid}', '')
    slug = unique_slug('cat', kw.lower() or translit(name))
    if kw:
        redirect_keywords[kw.lower()] = ['category', cid]
    categories.append({
        'oc_id': cid,
        'parent': c['parent_id'] if c['parent_id'] in cats_raw else '0',
        'name': name,
        'slug': slug,
        'description': clean_html(ds.get('description', '')),
        'seo': {'title': text(ds.get('meta_title')), 'description': text(ds.get('meta_description')), 'h1': text(ds.get('meta_h1'))},
        'image': img(c['image']),
        'sort': int(c['sort_order']),
        'status': c['status'] == '1',
    })

# ---------- бренды ----------
brands = []
for m in d['oc_manufacturer']:
    mid = m['manufacturer_id']
    kw = alias.get(f'manufacturer_id={mid}', '')
    name = text(m['name'])
    md = mfr_desc.get(mid, {})
    brands.append({
        'oc_id': mid, 'name': name, 'slug': unique_slug('brand', kw.lower() or translit(name)),
        'image': img(m['image']),
        'description': clean_html(md.get('description', '')) if md else '',
    })
    if kw:
        redirect_keywords[kw.lower()] = ['brand', mid]

# ---------- фильтры OCFilter → глобальные атрибуты WooCommerce ----------
f_name = {r['filter_id']: text(r['name']) for r in d['oc_ocfilter_filter_description'] if r['language_id'] == RU}
v_name = {r['value_id']: text(r['name']) for r in d['oc_ocfilter_filter_value_description'] if r['language_id'] == RU}
v_filter = {r['value_id']: r['filter_id'] for r in d['oc_ocfilter_filter_value']}
v_sort = {r['value_id']: int(r['sort_order']) for r in d['oc_ocfilter_filter_value']}
filters = {}  # одинаковые названия («Тип» ×2) сливаем в один атрибут
for fid, fname in f_name.items():
    key = translit(fname)[:25].rstrip('-')
    filters.setdefault(key, {'slug': key, 'name': fname, 'values': {}})
for vid, fid in v_filter.items():
    if fid not in f_name or vid not in v_name:
        continue
    key = translit(f_name[fid])[:25].rstrip('-')
    vslug = translit(v_name[vid])
    filters[key]['values'].setdefault(vslug, {'slug': vslug, 'name': v_name[vid], 'sort': v_sort.get(vid, 0)})
prod_filters = collections.defaultdict(lambda: collections.defaultdict(set))
for r in d['oc_ocfilter_filter_value_to_product']:
    vid, fid = r['value_id'], r['filter_id']
    if fid in f_name and vid in v_name:
        prod_filters[r['product_id']][translit(f_name[fid])[:25].rstrip('-')].add(translit(v_name[vid]))

# ---------- товары ----------
p2c = collections.defaultdict(list)
for r in d['oc_product_to_category']:
    if r['category_id'] in cats_raw:
        p2c[r['product_id']].append(r['category_id'])
gallery = collections.defaultdict(list)
for r in sorted(d['oc_product_image'], key=lambda r: (int(r['sort_order']), int(r['product_image_id']))):
    if img(r['image']):
        gallery[r['product_id']].append(img(r['image']))
attrs = collections.defaultdict(list)
for r in d['oc_product_attribute']:
    if r['language_id'] == RU and r['attribute_id'] in attr_name and text(r['text']):
        attrs[r['product_id']].append((attr_sort.get(r['attribute_id'], 0), attr_name[r['attribute_id']], text(r['text'])))
related = collections.defaultdict(list)
for r in d['oc_product_related']:
    related[r['product_id']].append(r['related_id'])
specials = collections.defaultdict(list)
for r in d['oc_product_special']:
    if r['customer_group_id'] == '1':
        specials[r['product_id']].append(r)
popts = collections.defaultdict(list)
for r in d['oc_product_option']:
    popts[r['product_id']].append(r)
povals = collections.defaultdict(list)
for r in d['oc_product_option_value']:
    povals[r['product_option_id']].append(r)

weight_k = {'1': 1.0, '2': 0.001}  # кг / г → кг
length_k = {'1': 1.0, '2': 0.1}    # см / мм → см

stats = collections.Counter()
skipped_options = collections.Counter()
products = []
for p in d['oc_product']:
    pid = p['product_id']
    ds = prod_desc.get(pid)
    if not ds:
        stats['без описания (пропущен)'] += 1
        continue
    name = text(ds['name'])
    kw = alias.get(f'product_id={pid}', '')
    if kw:
        redirect_keywords[kw.lower()] = ['product', pid]
    price = num(p['price'])

    # акция: действующая или будущая, с наименьшим приоритетом
    sale = None
    cand = [s for s in specials[pid] if (s['date_end'] in ('0000-00-00', '') or s['date_end'] >= TODAY)]
    if cand:
        s = sorted(cand, key=lambda s: (int(s['priority']), num(s['price'])))[0]
        if 0 < num(s['price']) < price:
            sale = {
                'price': num(s['price']),
                'from': '' if s['date_start'] in ('0000-00-00', '') else s['date_start'],
                'to': '' if s['date_end'] in ('0000-00-00', '') else s['date_end'],
            }

    # наличие
    qty = int(num(p['quantity']))
    manage = p['subtract'] == '1'
    ss = p['stock_status_id']
    if qty > 0:
        stock_status, note = 'instock', ''
    elif ss == '7':
        stock_status, note, manage = 'instock', '', False
    elif ss in ('6', '8'):
        stock_status, note, manage = 'onbackorder', stock_name.get(ss, ''), False
    else:
        stock_status, note, manage = 'outofstock', '', False

    # опции → вариации
    options = []
    for po in popts[pid]:
        t = opt_type.get(po['option_id'])
        vals = sorted(povals[po['product_option_id']], key=lambda v: optval_sort.get(v['option_value_id'], 0))
        if t not in ('select', 'radio', 'checkbox') or not vals:
            skipped_options[f'{t}'] += 1
            continue
        options.append({
            'name': opt_name.get(po['option_id'], 'Вариант'),
            'type': t,
            'values': [{
                'name': optval_name.get(v['option_value_id'], v['option_value_id']),
                'delta': num(v['price']) * (-1 if v['price_prefix'] == '-' else 1),
                'qty': int(num(v['quantity'])),
                'subtract': v['subtract'] == '1',
            } for v in vals],
        })
    # одинаковые названия опций у одного товара — разводим
    seen = collections.Counter()
    for o in options:
        seen[o['name']] += 1
        if seen[o['name']] > 1:
            o['name'] = f"{o['name']} {seen[o['name']]}"

    variations = []
    if options:
        for combo in itertools.product(*[o['values'] for o in options]):
            delta = sum(v['delta'] for v in combo)
            subtract = [v for v in combo if v['subtract']]
            variations.append({
                'attrs': [v['name'] for v in combo],
                'price': round(price + delta, 2),
                'sale': round(sale['price'] + delta, 2) if sale else None,
                'qty': min(v['qty'] for v in subtract) if (subtract and manage) else None,
            })
        stats['вариаций'] += len(variations)

    cats = p2c[pid]
    w = num(p['weight']) * weight_k.get(p['weight_class_id'], 1)
    k = length_k.get(p['length_class_id'], 1)
    main = img(p['image'])
    gal = [g for g in gallery[pid] if g != main]

    products.append({
        'oc_id': pid,
        'status': 'publish' if p['status'] == '1' else 'draft',
        'name': name,
        'slug': unique_slug('product', kw.lower() or translit(name)),
        'sku': text(p['sku']) or text(p['model']),
        'model': text(p['model']),
        'price': price,
        'sale': sale,
        'stock': {'status': stock_status, 'manage': manage and qty > 0, 'qty': qty, 'note': note},
        'weight': round(w, 3) if w > 0 else '',
        'dims': [round(num(p[x]) * k, 1) if num(p[x]) > 0 else '' for x in ('length', 'width', 'height')],
        'brand': p['manufacturer_id'] if p['manufacturer_id'] != '0' else '',
        'cats': cats,
        'image': main,
        'gallery': gal,
        'description': clean_html(ds.get('description', '')),
        'seo': {'title': text(ds.get('meta_title')), 'description': text(ds.get('meta_description')), 'h1': text(ds.get('meta_h1'))},
        'attrs': [[n, v] for _, n, v in sorted(attrs[pid])],
        'filters': {k2: sorted(v2) for k2, v2 in prod_filters[pid].items()},
        'options': [{'name': o['name'], 'values': [v['name'] for v in o['values']]} for o in options],
        'variations': variations,
        'related': related[pid],
        'sort': int(p['sort_order']),
    })
    stats['товаров'] += 1
    stats['активных' if p['status'] == '1' else 'отключённых'] += 1
    if options:
        stats['вариативных'] += 1
    if sale:
        stats['с акцией'] += 1

images = sorted({c['image'] for c in categories if c['image']} | {b['image'] for b in brands if b['image']}
                | {p['image'] for p in products if p['image']} | {g for p in products for g in p['gallery']})

out = {
    'source': 'adaptgo.ru (OpenCart)',
    'image_base': 'https://adaptgo.ru/image/',
    'categories': categories,
    'brands': brands,
    'filters': [{'slug': f['slug'], 'name': f['name'], 'values': sorted(f['values'].values(), key=lambda v: v['sort'])} for f in filters.values()],
    'products': products,
    'redirect_keywords': redirect_keywords,
}
json.dump(out, open('catalog.json', 'w'), ensure_ascii=False, separators=(',', ':'))

print(dict(stats))
print('категорий', len(categories), 'брендов', len(brands), 'фильтров', len(out['filters']), 'картинок', len(images))
print('пропущенные типы опций', dict(skipped_options))
print('старых ЧПУ', len(redirect_keywords))

# ---------- раскладка для импортёра: мелкие файлы, чтобы PHP не грузил всё сразу ----------
import gzip, os, shutil
for p in products:
    p['cert'] = 'электронному сертификату' in p['description'].lower()
    for v in p['variations']:
        v['attrs'] = [a.replace('|', '/') for a in v['attrs']]
    for o in p['options']:
        o['values'] = [a.replace('|', '/') for a in o['values']]
    p['attrs'] = [[n.replace('|', '/'), v.replace('|', '/')] for n, v in p['attrs']]

OUT = '/home/claude/adaptgo/mu-plugins/adaptgo-import/data'
shutil.rmtree(OUT, ignore_errors=True)
os.makedirs(OUT + '/products')
def dump(name, obj):
    with gzip.open(f'{OUT}/{name}.json.gz', 'wt', encoding='utf-8', compresslevel=9) as f:
        json.dump(obj, f, ensure_ascii=False, separators=(',', ':'))
CHUNK = 50
chunks = [products[i:i + CHUNK] for i in range(0, len(products), CHUNK)]
for i, ch in enumerate(chunks):
    dump(f'products/{i:03d}', ch)
dump('meta', {
    'source': out['source'], 'image_base': out['image_base'],
    'categories': categories, 'brands': brands, 'filters': out['filters'],
    'redirect_keywords': redirect_keywords,
    'info_redirects': {'about_us': 'about', 'delivery': 'delivery', 'contact-us': 'contacts', 'payment': 'payment'},
    'chunks': len(chunks),
    'counts': {'products': len(products), 'variations': stats['вариаций'], 'categories': len(categories), 'brands': len(brands), 'images': len(images)},
})
print('chunks', len(chunks))
