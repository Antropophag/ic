# Демонстрационная подпись эксперта

`dev.expert.png` — полностью синтетическая подпись вымышленного dev-профиля
«Анна Кузнецова». Создана встроенным imagegen 09.12.2026 без использования
реальных факсимиле; содержит видимую пометку «ДЕМО».

Краткое описание запроса: «Вымышленная подпись А. Кузнецова синей ручкой,
пометка ДЕМО, горизонтальная композиция на чистом белом фоне, без теней,
текстуры и подражания подписи реального человека». После первой генерации
фон очищен отдельным проходом того же инструмента.

Каталог подключается read-only только через `compose.dev.yaml` и исключён
из Docker build context. При `make dev-up` dev-запуск устанавливает
PNG в закрытое хранилище, если `signatures/dev.expert.png` ещё отсутствует.
Существующие файлы не заменяются. Production и test overlay этот каталог
не подключают. Реальные факсимиле в этот каталог добавлять нельзя.

Финальный промпт встроенному imagegen (обработка только синтетического изображения):

> Clean this synthetic DEVELOPMENT signature asset. Preserve the blue invented handwritten text «А. Кузнецова» and small gray «ДЕМО» label. Replace the entire background with UNIFORM PURE WHITE #FFFFFF, fully opaque. Remove ALL gray haze, glow, gradients, shadows, paper texture, soft cloudy patch, transparency/checkerboard. Flat white everywhere except blue strokes and gray letters. Tight horizontal framing, width about 900 pixels and height about 300 pixels, all content inside frame. It must look like clean blue ink drawn directly on a pristine white PDF page. Output PNG.
