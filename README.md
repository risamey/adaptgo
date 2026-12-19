# adaptgo.ru — тема WordPress + WooCommerce

## Деплой (как на lpno)
Любой push в `main` → GitHub Actions проверяет PHP, собирает ассеты (Vite) и выкладывает по FTP:
- `theme/adaptgo/` → `wp-content/themes/adaptgo/`
- `mu-plugins/` → `wp-content/mu-plugins/`

Ядро WP, плагины, `uploads` и база деплоем **не трогаются**.

## Настройка GitHub (один раз)
Settings → Secrets and variables → Actions → **Secrets**:

| Секрет | Что это |
|---|---|
| `FTP_HOST` | FTP-сервер хостинга |
| `FTP_USER` | логин FTP |
| `FTP_PASSWORD` | пароль FTP |
| `FTP_DIR` | путь к корню WP **как его видит FTP** (папка с `wp-config.php`), со слэшем в конце, например `/adaptgo.artect.ru/public_html/` |

Если хостинг не умеет FTPS: **Variables** → `FTP_PROTOCOL` = `ftp`.

## Локально
```bash
npm ci
npm run dev    # пересборка при изменениях
npm run build  # продакшн-сборка
```
`dist/` в Git не коммитится, его собирает CI.

## Правила
- Шаблоны Woo переопределяем в `theme/adaptgo/woocommerce/` только когда этого требует дизайн, в остальных случаях правим через хуки в `inc/woocommerce.php`.
- Плагины в репо не кладём: ставим их на сервере. Минимальный набор.
