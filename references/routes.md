# Маршруты: HTTP, WebSocket, SSE

Рабочий пример всего ниже — `../templates/server.php`.

## HTTP
- `$router->addRoute('GET', '/path/{name}', $handler)`; методы — строкой. Регулярка в плейсхолдере: `{id:\d+}`.
- Параметры: `$request->getAttribute(Router::class)['name']`; query — `$request->getQueryParameter('q')`; тело — `$request->getBody()->buffer()`.
- Формы: `Amp\Http\Server\FormParser\Form::fromRequest($request)` → `getValue('field')`.
- Ответ: `new Response(HttpStatus::OK, ['content-type' => 'application/json'], $body)`.
- Статика и fallback: `$router->setFallback(new DocumentRoot($server, $errorHandler, __DIR__ . '/public'))`.
- Ошибки 404/405 рисует `DefaultErrorHandler`; для JSON-API сделай свой `ErrorHandler`.

## WebSocket
```php
$router->addRoute('GET', '/ws', new Websocket($server, $logger,
    new AllowOriginAcceptor([getenv('APP_ORIGIN') ?: 'http://127.0.0.1:8080']),
    new ChatHandler($gateway)));
```
- `WebsocketClientHandler::handleClient($client, $request, $response)`: цикл `while ($m = $client->receive()) { ... $m->buffer() ... }`.
- Рассылка всем — `WebsocketClientGateway`: `addClient($client)`, `broadcastText($text)`.
- Периодическая рассылка — `Revolt\EventLoop::repeat(1, fn () => $gateway->broadcastText(...))`.
- Без подходящего Origin клиент получит 403 — порт входит в Origin.

## SSE
```php
new Response(HttpStatus::OK, ['content-type' => 'text/event-stream'],
    new ReadableIterableStream((function () {
        while (true) { Amp\delay(1); yield "event: tick\ndata: ...\n\n"; }
    })()));
```
- Каждое событие кончается пустой строкой (`\n\n`). Бесконечный поток закрывается, когда клиент отключился.

## Запуск и остановка
- `$server->expose('0.0.0.0:8080')` (в контейнере) или `127.0.0.1` (локально); `start($router, $errorHandler)`; `trapSignal([SIGINT, SIGTERM])`; `stop()`.
- Ограничения соединений — `ConnectionLimitingServerSocketFactory` и `ConnectionLimitingClientFactory` (как в README пакета) или `SocketHttpServer::createForDirectAccess($logger)` с лимитами по умолчанию.
- Ошибки цикла событий — `EventLoop::setErrorHandler(fn ($e) => $logger->error($e->getMessage()))`.

## Тесты
- `composer require --dev phpunit/phpunit amphp/phpunit-util amphp/http-client amphp/websocket-client`.
- Класс теста наследует `Amp\PHPUnit\AsyncTestCase`; в `setUp` поднять сервер на свободном порту, в `tearDown` — `stop()`.
- Запрос: `HttpClientBuilder::buildDefault()->request(new Client\Request($url))`, затем `getStatus()`, `getBody()->buffer()`.
