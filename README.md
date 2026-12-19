# adaptgo.ru — тема WordPress + WooCommerce

## Ветки и деплой
- `dev` → стейдж **adaptgo.artect.ru**
- `main` → прод **adaptgo.ru**

На каждый push GitHub Actions проверяет PHP, собирает ассеты (Vite) и выкладывает по SSH (rsync):
- `theme/adaptgo/` → `wp-content/themes/adaptgo/` (с `--delete`, только внутри темы)
- `mu-plugins/` → `wp-content/mu-plugins/` (без `--delete`)

Ядро WP, плагины, `uploads` и база деплоем **не трогаются**.

## Настройка GitHub (один раз)
Settings → Environments → создать `staging` и `production`, в каждом прописать секреты:

| Секрет | Что это |
|---|---|
| `SSH_HOST` | хост сервера |
| `SSH_USER` | пользователь SSH |
| `SSH_KEY` | приватный ключ деплоя (публичный положить в `~/.ssh/authorized_keys` на сервере) |
| `WP_DIR` | абсолютный путь к корню WP на сервере |

Если SSH не на 22 порту: Settings → Variables → `SSH_PORT`.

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
