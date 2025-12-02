<?php
// Importamos los modelos necesarios y la clase Response para enviar respuestas JSON
require_once __DIR__ . '/../models/Favorito.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';



class FavoritoController {
    
    private $favorito;
    private $user;

    public function __construct() {
        // Instanciamos los modelos que vamos a usar
        $this->favorito = new Favorito(); // Maneja lógica de favoritos
        $this->user = new User();         // Maneja usuarios y tokens
    }




    /** Valida el token enviado por el usuario.
     * 
     * - Revisa si el token existe.
     * - Busca en la base de datos un usuario con ese token.
     * - Si el token es inválido o inexistente, responde con error y corta la ejecución.
     * 
     * @param string|null $token Token enviado por headers o request
     * @return array|null Datos del usuario si es válido, null si no
     */
    private function validarToken(?string $token): ?array {
        // Si no enviaron token o no es un string -> error
        if (!$token || !is_string($token)) {
            Response::json(["error" => "Token no proporcionado"], 400);
            return null;
        }

        // Busca el usuario asociado al token
        $usuario = $this->user->findByToken($token);

        // Si no lo encuentra -> token inválido
        if (!$usuario) {
            Response::json(["error" => "Token inválido"], 401);
            return null;
        }

        // Todo OK → devuelve datos del usuario
        return $usuario;
    }




     /**
     * Agrega un producto a la lista de favoritos del usuario.
     * 
     * - Primero valida el token.
     * - Luego obtiene el ID del producto desde el cuerpo de la petición.
     * - Llama al modelo Favorito para guardar el registro.
     */
    public function agregar(?string $token, array $body): void {
        // Validamos token antes de continuar
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        // Validamos que el ID del producto exista y sea válido
        $idProducto = isset($body['id_producto']) ? (int)$body['id_producto'] : 0;
        if ($idProducto <= 0) {
            Response::json(["error" => "Producto inválido"], 400);
            return;
        }

        // Llama al modelo para agregar el favorito
        $ok = $this->favorito->agregar($usuario['id'], $idProducto);

        // Devuelve respuesta en formato JSON
        Response::json(["agregado" => $ok]);
    }



    /**
     * Elimina un producto de los favoritos del usuario.
     */
    public function eliminar(?string $token, int $idProducto): void {
        // Validamos token
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        // Llama al modelo para eliminar el favorito
        $ok = $this->favorito->eliminar($usuario['id'], $idProducto);

        // Respondemos si se eliminó correctamente
        Response::json(["eliminado" => $ok]);
    }



    /**
     * Obtiene todos los favoritos del usuario.
     */
    public function obtener(?string $token): void {
        // Validamos token
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        // Trae todos los favoritos del usuario por su ID
        $lista = $this->favorito->obtenerTodos($usuario['id']);

        // Devuelve la lista completa en JSON
        Response::json($lista);
    }



    /**
     * Verifica si un producto específico está marcado como favorito.
     */
    public function verificar(?string $token, int $idProducto): void {
        // Validamos token
        $usuario = $this->validarToken($token);
        if (!$usuario) return;

        // Llama al modelo y revisa si ese producto es favorito
        $esFavorito = $this->favorito->esFavorito($usuario['id'], $idProducto);

        // Devuelve true/false
        Response::json(["es_favorito" => $esFavorito]);
    }


}














?>
