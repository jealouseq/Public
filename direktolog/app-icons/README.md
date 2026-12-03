# Значки Android-приложения «Директолог»

Знак тот же, что на сайте: тёмная плашка `#1f1f1f`, буква «Д» `#ffb340`. Как выглядит — в `preview.png`.

## Как подключить

1. В проекте приложения удалите старые файлы `ic_launcher*` из всех папок `app/src/main/res/` (`mipmap-*`, `drawable`, `drawable-v24`, `values`). Иначе сборка упадёт на дублях или покажет прежнюю картинку.
2. Скопируйте содержимое папки `res/` в `app/src/main/res/`.
3. В `AndroidManifest.xml` у `<application>` должно быть:
   `android:icon="@mipmap/ic_launcher"` и `android:roundIcon="@mipmap/ic_launcher_round"`.
4. Для уведомлений: `.setSmallIcon(R.drawable.ic_stat_direktolog)` и `.setColor(0xFFFFB340)` (или `0xFF1F1F1F`).

## Что внутри

- `res/mipmap-anydpi-v26/` — адаптивный значок (Android 8+): фон-цвет, буква вектором, одноцветный слой для тематических значков Android 13+.
- `res/drawable/ic_launcher_foreground.xml`, `ic_launcher_monochrome.xml` — слои адаптивного значка.
- `res/values/ic_launcher_background.xml` — цвет фона.
- `res/mipmap-mdpi … xxxhdpi/` — PNG 48, 72, 96, 144, 192 px для Android 7 и старше (обычный и круглый).
- `res/drawable/ic_stat_direktolog.xml` — белый значок уведомления для строки состояния.
- `store/icon-512.png` — значок для RuStore и Google Play.
- `telegram/avatar-1024.png` — картинка профиля для Telegram (канал, бот или чат): квадрат 1024×1024, Telegram сам обрезает его в круг. Как значок приложения: тёмный фон, оранжевая буква.
- `telegram/avatar-orange-1024.png` — то же наоборот (оранжевый фон, тёмная буква): заметнее в тёмной теме Telegram.

Пересборка: `node tools/make-app-icons.mjs`.
