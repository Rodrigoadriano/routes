<?php

require __DIR__ . '/router.php';

$router = new Router();


function auth($req, $res,  $next) {

    // pegar header Authorization
    $headers = getallheaders();

    if (!isset($headers['Authorization'])) {

        $res->json([
            "error" => "Token não enviado"
        ], 401);

        exit;
    }

    $authHeader = $headers['Authorization'];

    // verificar formato Bearer
    if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {

        $res->json([
            "error" => "Formato de token inválido"
        ], 401);

        exit;
    }

    $token = $matches[1];

    // validação simples (exemplo)
    $validToken = "123456";

    if ($token !== $validToken) {

        $res->json([
            "error" => "Token inválido"
        ], 401);
         exit;

       

         }
       $next();

    // se chegou aqui, token válido
}

$router->get('/users',['auth'], function ($req, $res) {
        $res->send("Foi");


});

$router->get('/users/{id}',['auth'], function ($req, $res) {

    $res->json([
        "params" => $req->params,
        "querys" => $req->query
    ]);

});



$router->get('/users/{userId}/posts/{postId}',['auth'], function ($req, $res) {

    $res->json([
        "params" => $req->params

    ]);

});

$router->post('/users',['auth'], function ($req, $res) {

    if (empty($req->body)) {
        return $res->json([
            "error" => "Body é obrigatório"
        ], 400);
    }

    $nome = $req->body['nome'] ?? null;

    if (!$nome) {
        return $res->json([
            "error" => "Campo 'nome' é obrigatório"
        ], 400);
    }

    $res->json([
        "message" => "Usuário criado",
        "nome" => $nome
    ], 201);

});

$router->run();