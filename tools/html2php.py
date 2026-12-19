#!/usr/bin/env python3
"""
Переносит кусок статической вёрстки в PHP-шаблон темы.

    python3 tools/html2php.py <файл.html> <начальный_маркер> <конечный_маркер> [--inner]

Вырезает фрагмент от начального маркера до конечного (включительно; с --inner — без самих маркеров)
и заменяет:
  - src="assets/img/..."      → adaptgo_asset('img/...')
  - href="catalog.html#x" ... → adaptgo_link('catalog', '#x')
Результат печатается в stdout. Динамику (циклы Woo, поля) дописываем руками.
"""
import re
import sys

PAGES = {
    'index': 'home', 'catalog': 'catalog', 'cart': 'cart', 'checkout': 'checkout',
    'about': 'about', 'contacts': 'contacts', 'delivery': 'delivery', 'payment': 'payment',
    # Временные: карточки товаров в статике ведут на product.html — до подключения Woo ведём в каталог
    'product': 'catalog', 'page': '',
}


def convert(html: str) -> str:
    html = re.sub(
        r'(src|href)="assets/img/([^"]+)"',
        lambda m: f'{m.group(1)}="<?php echo adaptgo_asset(\'img/{m.group(2)}\'); ?>"',
        html,
    )

    def link(m):
        key = PAGES.get(m.group(2))
        if key is None:
            return m.group(0)
        if key == '':
            return f'{m.group(1)}="#"'
        hash_ = m.group(3) or ''
        arg = f", '{hash_}'" if hash_ else ''
        return f'{m.group(1)}="<?php echo adaptgo_link(\'{key}\'{arg}); ?>"'

    html = re.sub(r'(href|action)="([a-z-]+)\.html(#[^"]*)?"', link, html)
    return html


def main():
    if len(sys.argv) < 4:
        print(__doc__)
        sys.exit(1)
    path, start, end = sys.argv[1:4]
    inner = '--inner' in sys.argv
    text = open(path, encoding='utf-8').read()
    i = text.index(start)
    j = text.index(end, i + len(start))
    chunk = text[i + len(start):j] if inner else text[i:j + len(end)]
    sys.stdout.write(convert(chunk))


if __name__ == '__main__':
    main()
