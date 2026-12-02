---
name: opencck
description: opencck/server: модули, контроллеры, маршруты HTTP/WS/SSE, запуск — когда сервер строится на opencck (не amphp)
---

# opencck/server

## Перед началом
- `opencck/server` — не фреймворк, а метапакет: кода в нём нет, он фиксирует совместимый набор amphp v3 (http-server, router, static-content, form-parser, websocket-server, log). Весь API — классы `Amp\...`.
- Требования: `php -v` (8.1+), `php -m | grep sockets`. Для остановки по сигналу нужен `pcntl` (в песочнице есть).
- Версию пакета и зависимостей смотри командой: `composer show opencck/server`, `composer show | grep amphp`.
- Код асинхронный: любой блокирующий вызов (`sleep`, `file_get_contents` по сети, PDO) останавливает весь сервер. Приёмы async (Future, отмена, таймауты) — скилл `amphp`.
- Docker в песочнице нет; фоновые процессы умирают вместе с командой. Работай в папке проекта, не в `/tmp`.

## Порядок
1. `composer init -n --name app/server --autoload src/` → `composer require opencck/server`.
2. Точка входа `server.php` — с `templates/server.php`: логгер → `SocketHttpServer` → `Router` → маршруты → `expose` → `start` → ждать сигнал → `stop`.
3. Модули: каждая область — класс в `src/<Модуль>/`, у которого метод `register(Router $r)` добавляет свои маршруты. `server.php` только собирает модули. См. `references/structure.md`.
4. Контроллеры: класс, реализующий `Amp\Http\Server\RequestHandler` (метод `handleRequest(Request): Response`), или `ClosureRequestHandler` для мелочи. Параметры пути — `$request->getAttribute(Router::class)['name']`.
5. Маршруты HTTP, WebSocket, SSE, статика, формы — `references/routes.md`.
6. Настройки (порт, хост, разрешённые Origin) — из `getenv`; локальный файл настроек не читай и не выводи.
7. Общий код без async (модели, валидация, тесты, PHPStan) — по скиллу `php`.

## Проверка
- Синтаксис: `php -l server.php`.
- Поднять-опросить-остановить одной командой (опрос — `templates/probe.php`, без внешних утилит):
  `(PORT=8091 timeout -s INT 6 php server.php 2>srv.log & sleep 1.5; php probe.php 8091; wait); tail -3 srv.log`
  Успех: `HTTP/1.1 200 OK /health {"ok":true}`, в логе `Listening on ...` и `Stopping server`.
- `timeout -s INT` важен: так сработает `trapSignal` и сервер закроется штатно.
- Тесты — `amphp/phpunit-util` (`AsyncTestCase`) и `amphp/http-client`, см. `references/routes.md`, раздел «Тесты».

## Частые ошибки
| Ошибка | Причина | Что делать |
|---|---|---|
| Ищешь `OpenCCK\...` классы — их нет | пакет только тянет amphp | используй `Amp\Http\Server\...` |
| Сервер «зависает» на запросе | блокирующий вызов в обработчике | `Amp\delay`, amphp-клиенты; см. скилл `amphp` |
| WS: `403` при рукопожатии | Origin не в `AllowOriginAcceptor` | добавить адрес с портом, брать из окружения |
| `Address already in use` | порт занят прошлым запуском | другой порт или дождаться `wait` |
| Опрос пустой: `NO RESPONSE` | сервер не успел стартовать | увеличить `sleep`, смотреть `srv.log` |
| Ответ без `content-type` / не JSON | `Response` по умолчанию text/html | заголовок `application/json`, `json_encode(..., JSON_THROW_ON_ERROR)` |
| Процесс не завершился после `timeout` | убит не тем сигналом / нет pcntl | `timeout -s INT`, проверить `php -m` |
| SSE приходит одним куском | клиент буферизует до конца потока | это норма для `file_get_contents`; в браузере `EventSource` видит события по одному |
| 404 на `/hello/` при маршруте `/hello/{name}` | плейсхолдер обязателен | добавь отдельный маршрут `/hello/` |

## Соседние скиллы
- Async-приёмы, Future, отмена, HTTP-клиент amphp — `amphp`.
- Синхронный PHP, Composer, PHPUnit, PHPStan — `php`.
- Контейнер и docker-compose — `docker-compose`.

## Файлы
- `references/structure.md` — раскладка проекта на модули и контроллеры.
- `references/routes.md` — HTTP, WS, SSE, статика, формы, тесты.
- `templates/server.php` — рабочий минимальный сервер (/health, параметр пути, SSE, WS-эхо).
- `templates/probe.php` — опрос сервера средствами PHP.
