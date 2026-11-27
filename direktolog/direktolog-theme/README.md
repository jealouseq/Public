# Директолог — тема

Лендинг, который ведёт к скачиванию приложения. Работает вместе с плагином `direktolog-core` (настройки, тексты, юридические страницы, счётчики).
Полное описание, установка и список проверок перед рекламой — в `README.md` в корне проекта.

- Тексты: `inc/copy.php` (русский; правятся в админке: Директолог → вкладки «Тексты»).
- «Экраны приложения» (12 карточек возможностей, лента в телефоне, сравнение): `inc/mockups.php`.
- Страницы: `front-page.php`, `template-download.php` (`/download/`), `template-support.php` (`/support/`), `template-ios.php` (`/ios/`), `page.php`/`index.php` (юридические страницы), `404.php`.
- Формы: `inc/support.php`, `inc/ios.php`. Карта сайта: `inc/sitemap.php`.
- Стили и скрипт: `style.css`, `assets/js/theme.js` (сжатые `style.min.css`, `theme.min.js` собираются `tools/build.mjs`).
- Шрифт Inter хранится в `assets/fonts` (ничего не грузится с чужих серверов).
