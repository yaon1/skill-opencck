<?php
declare(strict_types=1);

use Amp\ByteStream\ReadableIterableStream;
use Amp\ByteStream\WritableResourceStream;
use Amp\Http\HttpStatus;
use Amp\Http\Server\DefaultErrorHandler;
use Amp\Http\Server\Request;
use Amp\Http\Server\RequestHandler\ClosureRequestHandler;
use Amp\Http\Server\Response;
use Amp\Http\Server\Router;
use Amp\Http\Server\SocketHttpServer;
use Amp\Log\ConsoleFormatter;
use Amp\Log\StreamHandler;
use Amp\Websocket\Server\AllowOriginAcceptor;
use Amp\Websocket\Server\Websocket;
use Amp\Websocket\Server\WebsocketClientHandler;
use Amp\Websocket\WebsocketClient;
use Monolog\Logger;
use function Amp\delay;
use function Amp\trapSignal;

require __DIR__ . '/vendor/autoload.php';

$port = (int) (getenv('PORT') ?: 8080);
$handler = new StreamHandler(new WritableResourceStream(STDERR));
$handler->setFormatter(new ConsoleFormatter());
$logger = (new Logger('srv'))->pushHandler($handler);

$server = SocketHttpServer::createForDirectAccess($logger);
$errors = new DefaultErrorHandler();
$router = new Router($server, $logger, $errors);

$json = static fn (mixed $data, int $status = HttpStatus::OK): Response =>
    new Response($status, ['content-type' => 'application/json'], json_encode($data, JSON_THROW_ON_ERROR));

$router->addRoute('GET', '/health', new ClosureRequestHandler(fn () => $json(['ok' => true])));
$router->addRoute('GET', '/hello/{name}', new ClosureRequestHandler(
    fn (Request $r) => $json(['hello' => $r->getAttribute(Router::class)['name']])
));
$router->addRoute('GET', '/events', new ClosureRequestHandler(fn () => new Response(
    HttpStatus::OK,
    ['content-type' => 'text/event-stream'],
    new ReadableIterableStream((function () {
        for ($i = 0; $i < 3; $i++) {
            delay(0.1);
            yield "event: tick\ndata: {$i}\n\n";
        }
    })())
)));
$router->addRoute('GET', '/ws', new Websocket($server, $logger,
    new AllowOriginAcceptor(["http://127.0.0.1:$port"]),
    new class implements WebsocketClientHandler {
        public function handleClient(WebsocketClient $client, Request $request, Response $response): void
        {
            while ($m = $client->receive()) {
                $client->sendText('echo:' . $m->buffer());
            }
        }
    }
));

$server->expose("127.0.0.1:$port");
$server->start($router, $errors);
$signal = trapSignal([SIGINT, SIGTERM]);
$server->stop();
