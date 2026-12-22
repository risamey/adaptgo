<?php
/**
 * Чистая разметка для описаний со старого сайта.
 *
 * Старый редактор заворачивал списки в <h1>, подзаголовки набирал жирным или <h6>, списки — дефисами.
 * Здесь описание разбирается на блоки по смыслу: заголовок / абзац / список / таблица / картинка.
 * Тексты в базе не меняются, правка в админке работает как обычно.
 *
 * Блок: ['t' => 'h'|'p'|'ul'|'ol'|'table'|'img', 'html' => string, 'items' => string[], 'bold' => bool]
 */
defined('ABSPATH') || exit;

final class Adaptgo_Description
{
    private const BLOCK = ['p', 'div', 'ul', 'ol', 'li', 'table', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'section', 'article',
        'blockquote', 'figure', 'center', 'dl', 'dt', 'dd', 'hr', 'img', 'address', 'header', 'footer', 'pre'];

    /** Слова, с которых начинаются подзаголовки, даже если их не выделили. */
    private const TITLES = '~^((основные|технические|ключевые|отличительные|базовая|стандартная|дополнительн\S+|общие)\s+)?(преимущества|особенности|характеристики|данные|комплектация|показания|противопоказания|назначение|функции|функционал|опции|оснащение|размеры|таблица размеров|способ (надевания|применения)|рекомендации|состав|уход)(?!\p{L})~iu';

    public static function format(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }
        // Без блочных тегов это простой текст: переносы строк в нём значимы
        if (!preg_match('~<(p|div|ul|ol|table|h[1-6]|br)\b~i', $html)) {
            $html = wpautop($html);
        }
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<?xml encoding="UTF-8"><body>' . $html . '</body>', LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        $body = $ok ? $doc->getElementsByTagName('body')->item(0) : null;
        if (!$body) {
            return $html;
        }
        return self::render(self::refine(self::blocks($body)));
    }

    /* ---------- Разбор ---------- */

    private static function has_block(DOMNode $n): bool
    {
        foreach ($n->childNodes as $c) {
            if ($c instanceof DOMElement && (in_array($c->nodeName, self::BLOCK, true) || self::has_block($c))) {
                return true;
            }
        }
        return false;
    }

    private static function blocks(DOMNode $node, bool $heading = false, bool $bold = false): array
    {
        $out = [];
        $run = '';
        $flush = function () use (&$out, &$run, $heading, $bold) {
            foreach (self::paragraphs($run) as $p) {
                $all = $bold || self::all_bold($p);
                $out[] = ['t' => $heading ? 'h' : 'p', 'html' => $all ? self::unbold($p) : $p, 'bold' => $all];
            }
            $run = '';
        };
        foreach ($node->childNodes as $c) {
            if (!$c instanceof DOMElement) {
                $run .= $c instanceof DOMText ? self::text($c->nodeValue) : '';
                continue;
            }
            $tag = $c->nodeName;
            if (!in_array($tag, self::BLOCK, true) && !self::has_block($c)) {
                $run .= self::inline($c);
                continue;
            }
            $flush();
            if ($tag === 'img') {
                $out[] = ['t' => 'img', 'html' => self::img($c)];
            } elseif ($tag === 'ul' || $tag === 'ol') {
                array_push($out, ...self::list_blocks($c, $tag));
            } elseif ($tag === 'table') {
                array_push($out, ...self::table_blocks($c));
            } elseif (preg_match('~^h[1-6]$~', $tag)) {
                array_push($out, ...self::blocks($c, !self::has_block($c)));
            } else {
                array_push($out, ...self::blocks($c, $heading, $bold || $tag === 'b' || $tag === 'strong'));
            }
        }
        $flush();
        return $out;
    }

    /** Список. Пункты с заголовками, таблицами и картинками внутри — это не пункты, выносим их наружу. */
    private static function list_blocks(DOMElement $list, string $tag): array
    {
        $out = [];
        $items = [];
        $flush = function () use (&$out, &$items, $tag) {
            if ($items) {
                $out[] = ['t' => $tag, 'items' => $items];
            }
            $items = [];
        };
        foreach ($list->childNodes as $c) {
            if ($c instanceof DOMText && trim(self::text($c->nodeValue)) === '') {
                continue;
            }
            if ($c instanceof DOMElement && ($c->nodeName === 'ul' || $c->nodeName === 'ol')) {
                // <ul> прямо в <ul> — просто лишний отступ
                foreach (self::list_blocks($c, $c->nodeName) as $b) {
                    if (isset($b['items'])) {
                        array_push($items, ...$b['items']);
                    } else {
                        $flush();
                        $out[] = $b;
                    }
                }
                continue;
            }
            if ($c instanceof DOMElement) {
                $inner = self::blocks($c);
            } else {
                $inner = $c instanceof DOMText ? [['t' => 'p', 'html' => trim(self::text($c->nodeValue)), 'bold' => false]] : [];
            }
            if (!$inner) {
                continue;
            }
            $types = array_column($inner, 't');
            $first = $inner[0];
            $is_title = ($first['t'] === 'h' || !empty($first['bold'])) && isset($first['html'])
                && (count($inner) > 1 || str_ends_with(self::plain($first['html']), ':')) && self::titleish(self::plain($first['html']));
            if ($is_title || array_intersect($types, ['table', 'img'])) {
                $flush();
                array_push($out, ...$inner);
                continue;
            }
            $html = '';
            foreach ($inner as $b) {
                if (isset($b['items'])) {
                    $html .= self::render([$b]);
                } else {
                    $html .= ($html !== '' ? '<br>' : '') . (!empty($b['bold']) ? '<strong>' . $b['html'] . '</strong>' : $b['html']);
                }
            }
            $items[] = $html;
        }
        $flush();
        return $out;
    }

    private static function table_blocks(DOMElement $table): array
    {
        $rows = [];
        $complex = false;
        $walk = function (DOMNode $n) use (&$walk, &$rows) {
            foreach ($n->childNodes as $c) {
                if ($c->nodeName === 'tr') {
                    $rows[] = $c;
                } elseif (in_array($c->nodeName, ['thead', 'tbody', 'tfoot'], true)) {
                    $walk($c);
                }
            }
        };
        $walk($table);
        $grid = [];
        $width = 0;
        foreach ($rows as $tr) {
            $cells = [];
            $w = 0;
            foreach ($tr->childNodes as $td) {
                if (!$td instanceof DOMElement || !in_array($td->nodeName, ['td', 'th'], true)) {
                    continue;
                }
                $col = max(1, min(30, (int) $td->getAttribute('colspan')));
                $row = max(1, min(60, (int) $td->getAttribute('rowspan')));
                $b = self::blocks($td);
                $complex = $complex || in_array('table', array_column($b, 't'), true);
                $cells[] = ['b' => $b, 'c' => $col, 'r' => $row, 'th' => $td->nodeName === 'th'];
                $w += $col;
            }
            if ($cells) {
                $grid[] = $cells;
                $width = max($width, $w);
            }
        }
        // Таблица «для расположения» — не таблица
        if ($complex || $width < 2 || (count($grid) === 1 && $width < 3)) {
            $out = [];
            foreach ($grid as $cells) {
                foreach ($cells as $c) {
                    array_push($out, ...$c['b']);
                }
            }
            return $out;
        }
        $html = '';
        $n = 0;
        $spans = false;
        foreach ($grid as $cells) {
            $filled = array_filter($cells, fn($c) => (bool) $c['b']);
            foreach ($cells as $c) {
                $spans = $spans || $c['r'] > 1;
            }
            if (!$filled && !$spans) {
                continue;
            }
            $bold = fn($c) => $c['b'] && !array_filter($c['b'], fn($b) => empty($b['bold']) && $b['t'] !== 'h');
            $head = $n === 0 && count($filled) > 1 && !array_filter($filled, fn($c) => !$c['th'] && !$bold($c));
            $html .= '<tr>';
            foreach ($cells as $c) {
                $parts = [];
                foreach ($c['b'] as $b) {
                    $parts[] = isset($b['items']) ? implode('<br>', $b['items']) : $b['html'];
                }
                $text = implode('<br>', $parts);
                $th = $head || (count($cells) === 1 && $c['c'] >= $width && $width > 1);
                if (!$th && $bold($c) && $c !== $cells[0]) {
                    $text = '<strong>' . $text . '</strong>';
                }
                $tag = $th ? 'th' : 'td';
                $html .= "<$tag" . ($c['c'] > 1 ? ' colspan="' . $c['c'] . '"' : '') . ($c['r'] > 1 ? ' rowspan="' . $c['r'] . '"' : '') . ">$text</$tag>";
            }
            $html .= '</tr>';
            $n++;
        }
        return $n ? [['t' => 'table', 'html' => $html, 'cols' => $width]] : [];
    }

    /* ---------- Что заголовок, а что текст ---------- */

    /** Похоже на заголовок: коротко, не предложение и не «параметр: значение». */
    private static function titleish(string $s): bool
    {
        $len = mb_strlen($s);
        return $len >= 3 && $len <= 90 && preg_match('~\p{L}{3}~u', $s) && !preg_match('~[.!;,]$~u', $s)
            && !preg_match('~:\s*\S~u', $s) && !preg_match('~^(\d\d-\d\d-\d\d|данный товар|код тср|внимание|важно|цена|\*)~iu', $s);
    }

    private static function refine(array $blocks): array
    {
        // Абзацы и строки, начинающиеся с дефиса или точки, — это список
        $out = [];
        $dash = '~^(?:<strong>)?\s*(?:[-–—•·●▪✓]|&bull;|&middot;)\s*(?=\S)~u';
        $n = count($blocks);
        for ($i = 0; $i < $n; $i++) {
            $b = $blocks[$i];
            if ($b['t'] !== 'p' && $b['t'] !== 'h') {
                $out[] = $b;
                continue;
            }
            $lines = explode('<br>', $b['html']);
            $marks = array_map(fn($l) => (bool) preg_match($dash, trim($l)) && !preg_match('~^\s*[-–—]\s*\d+\s*(°|град)~u', $l), $lines);
            if (array_sum($marks) >= 2 || (count($lines) === 1 && $marks[0])) {
                $text = [];
                $items = [];
                foreach ($lines as $k => $l) {
                    $l = trim($l);
                    if ($marks[$k]) {
                        if ($text) {
                            $out[] = ['t' => 'p', 'html' => implode('<br>', $text), 'bold' => $b['bold']];
                            $text = [];
                        }
                        $items[] = self::balance(trim((string) preg_replace($dash, '', $l)));
                    } elseif ($l !== '') {
                        if ($items) {
                            $out[] = ['t' => 'ul', 'items' => $items, 'dash' => true];
                            $items = [];
                        }
                        $text[] = $l;
                    }
                }
                if ($items) {
                    $last = count($out) - 1;
                    if ($last >= 0 && !empty($out[$last]['dash']) && !$text) {
                        array_push($out[$last]['items'], ...$items);
                    } else {
                        $out[] = ['t' => 'ul', 'items' => $items, 'dash' => true];
                    }
                }
                if ($text) {
                    $out[] = ['t' => 'p', 'html' => implode('<br>', $text), 'bold' => $b['bold']];
                }
                continue;
            }
            // «Заголовок:<br>текст» в одном абзаце
            if (count($lines) > 1 && self::all_bold(trim($lines[0])) && self::titleish(self::plain($lines[0]))) {
                $out[] = ['t' => 'p', 'html' => self::unbold(trim($lines[0])), 'bold' => true];
                $b['html'] = trim(implode('<br>', array_slice($lines, 1)));
            }
            $out[] = $b;
        }
        $blocks = array_values(array_filter($out, fn($b) => isset($b['items']) ? $b['items'] : trim($b['html']) !== ''));

        $blocks = self::pairs($blocks);

        // Заголовок — короткий, выделенный, и после него есть содержимое
        $n = count($blocks);
        $cand = [];
        foreach ($blocks as $i => $b) {
            $text = isset($b['html']) && in_array($b['t'], ['h', 'p'], true) ? self::plain($b['html']) : '';
            $single = $text !== '' && !str_contains($b['html'], '<br>');
            $before_list = $single && isset($blocks[$i + 1]['items']) && mb_strlen($text) <= 80 && preg_match('~^[\p{Lu}\d]~u', $text);
            $before_list = $before_list || ($single && mb_strlen($text) <= 70 && preg_match(self::TITLES, $text));
            $cand[$i] = $text !== '' && $i < $n - 1 && ($b['t'] === 'h' || !empty($b['bold']) || $before_list) && self::titleish($text);
        }
        for ($i = 0; $i < $n; $i++) {
            $b = &$blocks[$i];
            if ($b['t'] !== 'h' && $b['t'] !== 'p') {
                continue;
            }
            // Три и больше «заголовков» подряд — это текст, набранный крупно
            $from = $to = $i;
            while ($from > 0 && $cand[$from - 1]) {
                $from--;
            }
            while ($to < $n - 1 && $cand[$to + 1]) {
                $to++;
            }
            $is = $cand[$i] && ($to - $from < 2 || $i === $to);
            if ($is) {
                $b = ['t' => 'h', 'html' => self::decap((string) preg_replace('~[\s:]+$~u', '', self::plain($b['html'], true)))];
                continue;
            }
            $short = mb_strlen(self::plain($b['html'])) <= 90;
            if (preg_match('~^([^:<]{3,60}:)\s*(\S.*)$~us', $b['html'], $m) && (!empty($b['bold']) || $b['t'] === 'h')) {
                $b['html'] = '<strong>' . $m[1] . '</strong> ' . $m[2];
            } elseif ($short && !empty($b['bold'])) {
                $b['html'] = '<strong>' . $b['html'] . '</strong>';
            }
            $b['t'] = 'p';
        }
        unset($b);
        // Над текстом уже стоит заголовок «Описание»
        foreach (array_slice($blocks, 0, 4, true) as $i => $b) {
            if ($b['t'] === 'h' && preg_match('~^описание(\s+(изделия|товара|модели))?$~iu', $b['html'])) {
                unset($blocks[$i]);
                break;
            }
        }
        return array_values($blocks);
    }

    /** Три и больше «параметр — значение» подряд (в строку или столбиком) собираем в таблицу. */
    private static function pairs(array $blocks): array
    {
        $line = function (array $b): array {
            $rows = [];
            if ($b['t'] !== 'p' || str_contains($b['html'], '<a ')) {
                return [];
            }
            foreach (explode('<br>', $b['html']) as $l) {
                if (!preg_match('~^([^:]{2,60}?)\s*:\s*(\S.{0,89})$~u', self::plain($l, true), $m) || preg_match('~^(код тср|https?|внимание|важно|артикул wb)~iu', $m[1])) {
                    return [];
                }
                $rows[] = [$m[1], $m[2]];
            }
            return $rows;
        };
        $pair = function (?array $a, ?array $b): array {
            foreach ([$a, $b] as $x) {
                if (!$x || !in_array($x['t'], ['p', 'h'], true) || str_contains($x['html'], '<br>') || str_contains($x['html'], '<a ')) {
                    return [];
                }
            }
            $k = self::plain($a['html'], true);
            $v = self::plain($b['html'], true);
            $colon = str_ends_with($k, ':');
            $marked = $a['t'] === 'h' || !empty($a['bold']);
            if (mb_strlen($k) > 60 || preg_match('~^\d.*размер|размер\s*№?\s*\d~iu', $k) || (!$colon && preg_match(self::TITLES, $k)) || str_ends_with($v, ':') || mb_strlen($v) > ($colon ? 80 : 60) || !preg_match('~\p{L}{3}~u', $k)
                || (!$colon && (!$marked || $b['t'] === 'h' || !empty($b['bold']) || preg_match('~[.!;]$~u', $k)))) {
                return [];
            }
            return [[rtrim($k, ': '), $v]];
        };
        $out = [];
        $n = count($blocks);
        for ($i = 0; $i < $n;) {
            $rows = [];
            $kind = null; // «параметр: значение» и «заголовок / значение» в одну таблицу не смешиваем
            $j = $i;
            while ($j < $n) {
                if ($r = $line($blocks[$j])) {
                    $step = 1;
                    $colon = true;
                } elseif ($r = $pair($blocks[$j], $blocks[$j + 1] ?? null)) {
                    $step = 2;
                    $colon = str_ends_with(self::plain($blocks[$j]['html']), ':');
                } else {
                    break;
                }
                if ($kind !== null && $kind !== $colon) {
                    break;
                }
                $kind = $colon;
                $j += $step;
                array_push($rows, ...$r);
            }
            if (count($rows) >= 3) {
                $out[] = ['t' => 'table', 'cols' => 2, 'html' => implode('', array_map(fn($r) => "<tr><td>$r[0]</td><td>$r[1]</td></tr>", $rows))];
                $i = $j;
            } else {
                $out[] = $blocks[$i++];
            }
        }
        return $out;
    }

    /** «ТЕХНИЧЕСКИЕ ДАННЫЕ» → «Технические данные»; сокращения и марки не трогаем. */
    private static function decap(string $s): string
    {
        if (preg_match('~[a-zа-яё\d]~u', $s) || preg_match('~[A-Z]~', $s)) {
            return $s;
        }
        foreach (preg_split('~[^\p{L}]+~u', $s, -1, PREG_SPLIT_NO_EMPTY) as $w) {
            if (mb_strlen($w) < 5 && !in_array($w, ['И', 'К', 'В', 'С', 'НА', 'ДЛЯ', 'ПО', 'ОТ', 'ИЛИ', 'ПРИ', 'ВЕС', 'РАМА'], true)) {
                return $s;
            }
        }
        return mb_strtoupper(mb_substr($s, 0, 1)) . mb_strtolower(mb_substr($s, 1));
    }

    /* ---------- Сборка ---------- */

    private static function render(array $blocks): string
    {
        $html = '';
        foreach ($blocks as $b) {
            switch ($b['t']) {
                case 'h':
                    $html .= '<h3>' . $b['html'] . "</h3>\n";
                    break;
                case 'ul':
                case 'ol':
                    $items = $b['items'];
                    // Список, целиком набранный жирным, — обычный список
                    if (!array_filter($items, fn($i) => !self::all_bold($i))) {
                        $items = array_map([self::class, 'unbold'], $items);
                    }
                    $html .= "<{$b['t']}>" . implode('', array_map(fn($i) => "<li>$i</li>", $items)) . "</{$b['t']}>\n";
                    break;
                case 'table':
                    $html .= '<div class="table-wrap"><table' . ($b['cols'] > 2 ? ' class="is-wide"' : '') . '><tbody>' . $b['html'] . "</tbody></table></div>\n";
                    break;
                case 'img':
                    $html .= '<figure>' . $b['html'] . "</figure>\n";
                    break;
                default:
                    $html .= '<p>' . $b['html'] . "</p>\n";
            }
        }
        return $html;
    }

    /* ---------- Мелочи ---------- */

    private static function text(string $s): string
    {
        $s = str_replace(["\u{200B}", "\u{FEFF}", "\u{00AD}"], '', $s);
        return htmlspecialchars((string) preg_replace('~[\s\x{00A0}]+~u', ' ', $s), ENT_NOQUOTES, 'UTF-8');
    }

    private static function inline(DOMElement $n): string
    {
        if ($n->nodeName === 'br') {
            return '<br>';
        }
        if (in_array($n->nodeName, ['script', 'style', 'iframe', 'object', 'embed'], true)) {
            return '';
        }
        $in = '';
        foreach ($n->childNodes as $c) {
            $in .= $c instanceof DOMElement ? self::inline($c) : ($c instanceof DOMText ? self::text($c->nodeValue) : '');
        }
        if (trim(strip_tags($in)) === '') {
            return str_contains($in, '<br>') ? '<br>' : ($in === '' ? '' : ' ');
        }
        $wrap = ['b' => 'strong', 'strong' => 'strong', 'i' => 'em', 'em' => 'em', 'sub' => 'sub', 'sup' => 'sup'][$n->nodeName] ?? '';
        if ($wrap === 'strong' || $wrap === 'em') {
            // Перенос строки внутри выделения разрывает его, чтобы строки можно было разбирать отдельно
            $in = strip_tags($in, $wrap === 'strong' ? '<br><a><em><sub><sup>' : '<br><a><strong><sub><sup>');
            return implode('<br>', array_map(function ($l) use ($wrap) {
                preg_match('~^(\s*)(.*?)(\s*)$~us', $l, $m);
                return $m[2] === '' ? $l : "$m[1]<$wrap>$m[2]</$wrap>$m[3]";
            }, explode('<br>', $in)));
        }
        if ($wrap) {
            return "<$wrap>$in</$wrap>";
        }
        if ($n->nodeName === 'a' && ($href = trim($n->getAttribute('href'))) !== '' && !preg_match('~^(#|javascript:)~i', $href)) {
            return '<a href="' . esc_url($href) . '">' . trim(str_replace('<br>', ' ', $in)) . '</a>';
        }
        return $in;
    }

    private static function img(DOMElement $n): string
    {
        $a = '';
        foreach (['src', 'srcset', 'sizes', 'width', 'height', 'class'] as $k) {
            if ($n->getAttribute($k) !== '') {
                $a .= " $k=\"" . esc_attr($n->getAttribute($k)) . '"';
            }
        }
        return "<img$a alt=\"" . esc_attr($n->getAttribute('alt')) . '" loading="lazy" decoding="async">';
    }

    /** Делит строку на абзацы по двойным переносам и подчищает края. */
    private static function paragraphs(string $s): array
    {
        $s = (string) preg_replace(['~</(strong|em)>(\s*)<\1>~u', '~\s*<br>\s*~u', '~ {2,}~'], ['$2', '<br>', ' '], $s);
        $out = [];
        foreach (preg_split('~(?:<br>){2,}~', $s) as $p) {
            $p = trim((string) preg_replace('~^(<br>|\s)+|(<br>|\s)+$~u', '', $p));
            if (trim(html_entity_decode(strip_tags($p))) !== '') {
                $out[] = $p;
            }
        }
        return $out;
    }

    private static function plain(string $html, bool $escaped = false): string
    {
        $s = trim((string) preg_replace('~\s+~u', ' ', strip_tags(str_replace('<br>', ' ', $html))));
        return $escaped ? $s : html_entity_decode($s, ENT_QUOTES, 'UTF-8');
    }

    private static function all_bold(string $html): bool
    {
        $rest = preg_replace('~<strong>.*?</strong>~us', '', $html);
        return str_contains($html, '<strong>') && !preg_match('~[\p{L}\p{N}]~u', strip_tags((string) $rest));
    }

    private static function unbold(string $html): string
    {
        return trim(str_replace(['<strong>', '</strong>'], '', $html));
    }

    /** После снятия маркера могла остаться непарная </strong>. */
    private static function balance(string $html): string
    {
        return substr_count($html, '<strong>') === substr_count($html, '</strong>') ? $html : self::unbold($html);
    }
}
