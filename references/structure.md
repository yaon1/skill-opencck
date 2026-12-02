# Структура приложения

```
server.php            сборка: логгер, сервер, роутер, модули, запуск
src/
  Kernel.php          создаёт SocketHttpServer, Router, ErrorHandler
  Module.php          interface Module { public function register(Router $r): void; }
  Health/HealthModule.php
  Users/UsersModule.php
  Users/ListUsers.php     контроллер (RequestHandler)
  Users/UserRepository.php
public/               статика (fallback через DocumentRoot)
tests/
```

## Модуль
```php
final class UsersModule implements Module
{
    public function __construct(private readonly UserRepository $repo) {}

    public function register(Router $r): void
    {
        $r->addRoute('GET', '/users', new ListUsers($this->repo));
        $r->addRoute('GET', '/users/{id:\d+}', new ShowUser($this->repo));
    }
}
```

## Контроллер
```php
final class ShowUser implements RequestHandler
{
    public function __construct(private readonly UserRepository $repo) {}

    public function handleRequest(Request $request): Response
    {
        $id = (int) $request->getAttribute(Router::class)['id'];
        $user = $this->repo->find($id);
        return $user === null
            ? Json::response(['error' => 'not found'], HttpStatus::NOT_FOUND)
            : Json::response($user);
    }
}
```

## Правила
- Обработчики создаются один раз и живут всё время процесса: не храни в свойствах данные запроса.
- Общее состояние (счётчики, списки клиентов) — в сервисах, переданных через конструктор; гонок потоков нет, но между `await`-точками состояние может измениться.
- Middleware (логирование, CORS, авторизация) — `Amp\Http\Server\Middleware`, подключение `Middleware\stackMiddleware($handler, ...$mw)` или `$router->addMiddleware()`.
- Запросы к БД и внешним сервисам — только неблокирующими клиентами (см. скилл `amphp`).
