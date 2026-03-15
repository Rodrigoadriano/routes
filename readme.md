# Estudo: Construindo um Router HTTP em PHP (Inspirado em Express e Laravel)

## Objetivo

O objetivo deste estudo foi entender **como frameworks web funcionam
internamente**, implementando manualmente um router em **PHP nativo**
com conceitos usados em frameworks modernos.

Foram explorados conceitos comuns em frameworks como:

-   Express.js
-   Laravel
-   Symfony

A ideia foi construir passo a passo um mini framework com:

-   Rotas
-   Params
-   Query
-   Body
-   Response helpers
-   Middleware
-   Pipeline com `next()`

------------------------------------------------------------------------

# 1. Estrutura Inicial do Router

Primeiro criamos uma classe `Router` responsável por:

-   Registrar rotas
-   Identificar a rota correta
-   Executar o callback da rota

Estrutura básica:

``` php
class Router {

    private $routes = [];

    public function get($path, $callback) {
        $this->addRoute('GET', $path, $callback);
    }

    public function post($path, $callback) {
        $this->addRoute('POST', $path, $callback);
    }

    private function addRoute($method, $path, $callback) {
        $this->routes[] = compact('method', 'path', 'callback');
    }
}
```

------------------------------------------------------------------------

# 2. Método run()

O método `run()` analisa:

-   URI atual
-   Método HTTP
-   Rotas registradas

``` php
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];
```

Depois percorre as rotas:

``` php
foreach ($this->routes as $route) {
}
```

------------------------------------------------------------------------

# 3. Params na URL

Suporte para rotas como:

    /users/{id}

Transformamos isso em regex:

    /users/(?P<id>[a-zA-Z0-9]+)

Usando:

``` php
preg_replace('#\{([a-zA-Z]+)\}#','(?P<$1>[a-zA-Z0-9]+)',$route['path']);
```

Isso permite capturar parâmetros da URL.

Exemplo:

    /users/10

Resultado:

``` php
$params = [
"id" => 10
];
```

------------------------------------------------------------------------

# 4. Regex Nomeado

Regex nomeado permite capturar valores pelo **nome do grupo**.

Sintaxe:

    (?P<nome>regex)

Exemplo:

    /users/(?P<id>[0-9]+)

Retorno:

``` php
$matches = [
0 => "/users/10",
"id" => "10"
];
```

Isso evita depender de índices numéricos.

------------------------------------------------------------------------

# 5. Classe Request

Criamos uma classe `Request` para centralizar dados da requisição.

Ela fornece:

-   params
-   query
-   body
-   method
-   uri

``` php
class Request {

    public $params = [];
    public $query = [];
    public $body = [];
    public $method;
    public $uri;

}
```

Body pode vir de:

    php://input
    $_POST

------------------------------------------------------------------------

# 6. Classe Response

Criamos helpers para responder requisições.

``` php
class Response {

    public function json($data,$status=200){
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
    }

    public function send($text,$status=200){
        http_response_code($status);
        echo $text;
    }
}
```

Uso:

``` php
$res->json(["user"=>"Rodrigo"]);
```

------------------------------------------------------------------------

# 7. Query Parameters

Query vem automaticamente de:

``` php
$_GET
```

Exemplo:

    /users?page=2

Resultado:

``` php
$req->query['page']
```

------------------------------------------------------------------------

# 8. Body

Para requisições POST:

``` php
$data = json_decode(file_get_contents("php://input"), true);
```

Ou:

    $_POST

------------------------------------------------------------------------

# 9. Middleware

Middleware é uma função intermediária executada **antes da rota**.

Fluxo:

    Request
    ↓
    Middleware
    ↓
    Controller
    ↓
    Response

Exemplo:

``` php
function logger($req,$res,$next){
    echo "Request: ".$req->uri;
    $next();
}
```

------------------------------------------------------------------------

# 10. Implementação do Pipeline

Criamos um pipeline que executa:

    middleware → middleware → controller

Implementação:

``` php
$middlewares = $route['middlewares'];
$middlewares[] = $route['callback'];

$index = 0;

$next = function() use (&$index,$middlewares,$req,$res,&$next){

    if(!isset($middlewares[$index])) return;

    $middleware = $middlewares[$index];
    $index++;

    $middleware($req,$res,$next);
};

$next();
```

------------------------------------------------------------------------

# 11. next()

O `next()` controla o fluxo do pipeline.

Exemplo:

``` php
function logger($req,$res,$next){

    echo "log";

    $next();
}
```

Se `next()` não for chamado:

    o pipeline para

------------------------------------------------------------------------

# 12. Middleware de Autenticação Bearer

Exemplo de validação de token.

``` php
function auth($req,$res,$next){

$headers = getallheaders();

if(!isset($headers['Authorization'])){
return $res->json(["error"=>"Token ausente"],401);
}

if(!preg_match('/Bearer\s(\S+)/',$headers['Authorization'],$matches)){
return $res->json(["error"=>"Token inválido"],401);
}

$token = $matches[1];

if($token !== "123456"){
return $res->json(["error"=>"Não autorizado"],401);
}

$req->token = $token;

$next();
}
```

------------------------------------------------------------------------

# 13. Uso do Middleware

``` php
$router->get('/users',['logger','auth'],function($req,$res,$next){

$res->json([
"users"=>["Rodrigo","Maria"]
]);

});
```

Fluxo:

    request
    ↓
    logger
    ↓
    auth
    ↓
    controller

------------------------------------------------------------------------

# 14. Conceitos Aprendidos

Este estudo mostrou como frameworks funcionam internamente:

### Router

Mapeia URLs para controllers.

### Regex Routing

Transforma rotas em expressões regulares.

### Request Object

Centraliza dados da requisição.

### Response Object

Padroniza respostas.

### Middleware

Executa lógica antes da rota.

### Pipeline

Permite encadeamento com `next()`.

------------------------------------------------------------------------

# 15. Possíveis Evoluções

Este router ainda pode evoluir para incluir:

### Middleware global

    $router->use(logger);

### Regex customizado na rota

    /users/{id:\d+}

### Route groups

    /api/users
    /api/products

### Controllers separados

    UserController@index

### Dependency Injection

Semelhante a containers usados em frameworks.

------------------------------------------------------------------------

# Conclusão

Este exercício mostra que:

Frameworks web são essencialmente compostos por:

-   Parser de rota
-   Regex
-   Pipeline de middleware
-   Objetos de request/response

Construir manualmente esses componentes ajuda a compreender
profundamente o funcionamento interno de frameworks modernos.
