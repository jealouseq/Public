#!/usr/bin/env python3
"""Пересобирает preview/ (статичный просмотр сайта без WordPress) из работающего сайта.
Запуск: BASE=http://127.0.0.1:8081 python3 tools/make-preview.py  (BASE — адрес сайта с темой и плагином)."""
import os, re, shutil, urllib.request

ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))
PREV = ROOT + '/preview'
BASE = os.environ.get('BASE', 'http://127.0.0.1:8081').rstrip('/')
pages = {'index.html': '/ru/', 'download.html': '/download/', 'support.html': '/support/', 'ios.html': '/ru/ios/'}

# тема для просмотра: сжатые стили и скрипты, шрифты, фотографии, значки
T = ROOT + '/direktolog-theme'
dst = PREV + '/theme'
if os.path.isdir(dst):
    shutil.rmtree(dst)
os.makedirs(dst + '/assets/js')
shutil.copy(T + '/style.min.css', dst + '/style.min.css')
shutil.copy(T + '/assets/js/theme.min.js', dst + '/assets/js/theme.min.js')
shutil.copy(T + '/assets/js/qr.min.js', dst + '/assets/js/qr.min.js')
for d in ('fonts', 'brand', 'people'):
    shutil.copytree(T + '/assets/' + d, dst + '/assets/' + d)

for name, path in pages.items():
    html = urllib.request.urlopen(BASE + path).read().decode('utf-8')
    html = re.sub(re.escape(BASE) + r'/wp-content/themes/direktolog-theme/([^"\'\s?)]+)(\?v(?:er)?=[^"\'\s,)]*)?', r'theme/\1', html)
    # предзагрузка шрифта с диска запрещена браузером (CORS) и только пишет ошибку в консоль: сам шрифт грузится из стилей
    html = re.sub(r'<link rel="preload"[^>]*as="font"[^>]*>\n?', '', html)
    html = html.replace(BASE + '/ru/ios/', 'ios.html').replace(BASE + '/ru/', 'index.html').replace(BASE + '/download/', 'download.html').replace(BASE + '/support/', 'support.html')
    html = re.sub(r'href="' + re.escape(BASE) + r'/(terms|privacy-policy|cookies|personal-data-consent)/[^"]*"', 'href="#"', html)
    html = html.replace(BASE + '/', '')
    # кнопки скачивания на просмотре ведут на страницу установки
    html = re.sub(r'<a\b[^>]*\bdata-download\b[^>]*>', lambda m: re.sub(r'href="[^"]*"', 'href="download.html"', m.group(0), count=1), html)
    open(PREV + '/' + name, 'w', encoding='utf-8').write(html)
    left = re.findall(re.escape(BASE.split('//')[1]) + r'[^"\'\s]*', html)
    print(name, len(html), 'осталось ссылок на рабочий сайт:', left[:3])
