// Сжимает стили и скрипт темы: node tools/build.mjs   (нужен esbuild: npm i -D esbuild)
// Тема сама использует сжатые файлы, пока они не старше исходников больше чем на 10 минут,
// поэтому после правок style.css / assets/js/theme.js запустите сборку или просто удалите *.min.* файлы.
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
const esbuild = createRequire(import.meta.url)('esbuild');
const theme = resolve(dirname(fileURLToPath(import.meta.url)), '../direktolog-theme');
esbuild.buildSync({ entryPoints: [resolve(theme, 'style.css')], outfile: resolve(theme, 'style.min.css'), minify: true, bundle: false, legalComments: 'none' });
esbuild.buildSync({ entryPoints: [resolve(theme, 'assets/js/theme.js')], outfile: resolve(theme, 'assets/js/theme.min.js'), minify: true, bundle: false, target: 'es2018', legalComments: 'none' });
// QR-генератор: оставляем в сжатом файле строку с лицензией (комментарий вида /*! ... */)
esbuild.buildSync({ entryPoints: [resolve(theme, 'assets/js/qr.js')], outfile: resolve(theme, 'assets/js/qr.min.js'), minify: true, bundle: false, target: 'es2018', legalComments: 'inline' });
console.log('Готово: style.min.css, assets/js/theme.min.js, assets/js/qr.min.js');
