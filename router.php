<?php
class Request {

    public $params = [];
    public $query = [];
    public $body = [];
    public $method;
    public $uri;

    public function __construct() {

        $this->method = $_SERVER['REQUEST_METHOD'];

        $this->uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // query string
        $this->query = $_GET;

        // body JSON
        $input = json_decode(file_get_contents("php://input"), true);

        if ($input) {
            $this->body = $input;
        } else {
            $this->body = $_POST;
        }
    }
}



class Response {

    public function json($data, $status = 200) {

        http_response_code($status);

        header('Content-Type: application/json');

        echo json_encode($data);
    }

    public function send($text, $status = 200) {

        http_response_code($status);

        echo $text;
    }
}




/**
 * Classe simples responsável por registrar e resolver rotas HTTP
 */
class Router {

    // Armazena todas as rotas registradas
    private $routes = [];

    /**
     * Registra uma rota GET
     * Exemplo: /users ou /users/{id}
     */
    public function get($path, $middlewaresOrCallback, $callback = null) {

        if ($callback === null) {
            $callback = $middlewaresOrCallback;
            $middlewares = [];
        } else {
            $middlewares = $middlewaresOrCallback;
        }

        $this->addRoute('GET', $path, $callback, $middlewares);
    }

    /**
     * Registra uma rota POST
     */
    public function post($path, $middlewaresOrCallback, $callback = null) {

        if ($callback === null) {
            $callback = $middlewaresOrCallback;
            $middlewares = [];
        } else {
            $middlewares = $middlewaresOrCallback;
        }

        $this->addRoute('POST', $path, $callback, $middlewares);
    }

    /**
     * Registra uma rota DELETE
     */
    public function delete($path, $callback) {
        $this->addRoute('DELETE', $path, $callback);
    }

    /**
     * Método interno responsável por adicionar uma rota
     * no array de rotas do router
     */
    private function addRoute($method, $path, $callback, $middlewares = []) {

        $this->routes[] = compact(
            'method',
            'path',
            'callback',
            'middlewares'
        );

    }

    /**
     * Executa o router
     * Aqui ocorre o "match" da URL atual com as rotas registradas
     */

    public function run() {

    $req = new Request();
    $res = new Response();

    $uri = $req->uri;
    $method = $req->method;

    foreach ($this->routes as $route) {

        // transforma /users/{id} em regex com grupo nomeado
        $pattern = preg_replace(
            '#\{([a-zA-Z]+)\}#',
            '(?P<$1>[a-zA-Z0-9]+)',
            $route['path']
        );

        $pattern = "#^$pattern$#";

        if ($method === $route['method'] && preg_match($pattern, $uri, $matches)) {

            $params = [];

            foreach ($matches as $key => $value) {
                if (!is_int($key)) {
                    $params[$key] = $value;
                }
            }

            $req->params = $params;

            // executar middlewares
            $middlewares = $route['middlewares'];
            $middlewares[] = $route['callback']; // controller no final

            $index = 0;

            $next = function () use (&$index, $middlewares, $req, $res, &$next) {

                if (!isset($middlewares[$index])) {
                    return;
                }

                $middleware = $middlewares[$index];
                $index++;

                $middleware($req, $res, $next);
            };

            $next();

            return ;
        }
    }

    http_response_code(404);
    echo "Rota não encontrada";
}
    
}



