// Сжимает стили и скрипт темы: node tools/build.mjs   (нужен esbuild: npm i -D esbuild)
// В начало каждого сжатого файла пишется отпечаток исходника (/*src:md5*/): тема подключает сжатый файл, только пока
// отпечаток совпадает с исходником рядом, иначе — сам исходник. Поэтому правка style.css / theme.js в редакторе тем или по FTP
// видна сразу, а после правок нужно запустить сборку, чтобы сайт снова получал сжатые файлы.
import { createRequire } from 'node:module';
import { fileURLToPath } from 'node:url';
import { dirname, resolve } from 'node:path';
import { readFileSync } from 'node:fs';
import { createHash } from 'node:crypto';
const esbuild = createRequire(import.meta.url)('esbuild');
const theme = resolve(dirname(fileURLToPath(import.meta.url)), '../direktolog-theme');
const tag = (file, kind) => ({ [kind]: '/*src:' + createHash('md5').update(readFileSync(resolve(theme, file))).digest('hex') + '*/' });
esbuild.buildSync({ entryPoints: [resolve(theme, 'style.css')], outfile: resolve(theme, 'style.min.css'), banner: tag('style.css', 'css'), minify: true, bundle: false, target: ['chrome80', 'safari15', 'firefox78'], legalComments: 'none' }); // inset → top/right/bottom/left для Chrome/WebView до 87
esbuild.buildSync({ entryPoints: [resolve(theme, 'assets/js/theme.js')], outfile: resolve(theme, 'assets/js/theme.min.js'), banner: tag('assets/js/theme.js', 'js'), minify: true, bundle: false, target: 'es2018', legalComments: 'none' });
// QR-генератор: оставляем в сжатом файле строку с лицензией (комментарий вида /*! ... */)
esbuild.buildSync({ entryPoints: [resolve(theme, 'assets/js/qr.js')], outfile: resolve(theme, 'assets/js/qr.min.js'), banner: tag('assets/js/qr.js', 'js'), minify: true, bundle: false, target: 'es2018', legalComments: 'inline' });
console.log('Готово: style.min.css, assets/js/theme.min.js, assets/js/qr.min.js');
