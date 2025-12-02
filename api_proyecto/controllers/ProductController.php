<?php
require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../utils/Response.php';

class ProductController {

    private $productModel;
    private $userModel;

    public function __construct() {
        // Instancia el modelo de productos y el de usuarios
        $this->productModel = new Product();
        $this->userModel = new User();
    }

    /**
     * -----------------------------------------------------------
     * Obtiene el usuario autenticado a partir del token Bearer
     * -----------------------------------------------------------
     * - Busca el header Authorization
     * - Extrae el token
     * - Verifica si el token pertenece a un usuario
     */
    private function getAuthUser() {
        // Obtiene headers (Apache o NGINX)
        $headers = function_exists('apache_request_headers') ? apache_request_headers() : [];
        $token = null;

        // Busca el token en el header Authorization: Bearer XXXX
        if (!empty($headers['Authorization']) &&
            preg_match('/Bearer\s(\S+)/', $headers['Authorization'], $m)) {
            $token = $m[1];
        }

        // Alternativa por si PHP lo mueve a HTTP_AUTHORIZATION
        if (!$token && !empty($_SERVER['HTTP_AUTHORIZATION']) &&
            preg_match('/Bearer\s(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
            $token = $m[1];
        }

        // Si no envió token, retorna false
        if (!$token) return false;

        // Busca el usuario según el token
        return $this->userModel->findByToken($token);
    }

    /**
     * -----------------------------------------------------------
     * Requiere que el usuario sea ADMIN
     * -----------------------------------------------------------
     * - Valida el token
     * - Verifica que el rol del usuario sea admin
     * - Si no cumple, devuelve error y frena la ejecución
     */
    private function requireAdmin() {
        $user = $this->getAuthUser();

        if (!$user) {
            Response::json(['mensaje' => 'Token inválido o usuario no encontrado'], 403);
            exit;
        }

        if ($user['rol'] !== 'admin') {
            Response::json(['mensaje' => 'Acceso denegado: se requiere rol admin'], 403);
            exit;
        }

        return $user;
    }

    /**
     * -----------------------------------------------------------
     * GET /products
     * Devuelve todos los productos
     * -----------------------------------------------------------
     */
    public function getAll() {
        $products = $this->productModel->getAll();
        Response::json($products);
    }


    /**
     * -----------------------------------------------------------
     * GET /products/ofertas
     * Devuelve productos con descuento > 0
     * -----------------------------------------------------------
     */
    public function getOfertas(): void {
        $productos = $this->productModel->getOfertas();
        Response::json($productos);
    }

    /**
     * -----------------------------------------------------------
     * GET /products/{id}
     * Devuelve un producto por su ID
     * -----------------------------------------------------------
     */
    public function getById($id) {
        $product = $this->productModel->getById($id);

        if (!$product) {
            Response::json(['mensaje' => 'No encontrado'], 404);
            return;
        }
        Response::json($product);
    }

    /**
     * -----------------------------------------------------------
     * POST /products
     * Crear un nuevo producto (solo admin)
     * -----------------------------------------------------------
     */
    public function create() {
        // Verifica permisos
        $this->requireAdmin();

        // Recibe datos por POST o JSON
        $input = $_POST;
        if (empty($input)) {
            $json = json_decode(file_get_contents("php://input"), true);
            if (is_array($json)) $input = $json;
        }

        // Validación de campos obligatorios
        $camposObligatorios = ['nombre', 'precio', 'stock', 'descripcion'];
        foreach ($camposObligatorios as $campo) {
            if (empty($input[$campo])) {
                Response::json(["error" => "Falta el campo obligatorio: $campo"], 400);
                return;
            }
        }

        // Validación de valores numéricos
        if (!is_numeric($input['precio']) || $input['precio'] < 0) {
            Response::json(["error" => "Precio inválido"], 400);
            return;
        }

        if (!is_numeric($input['stock']) || $input['stock'] < 0) {
            Response::json(["error" => "Stock inválido"], 400);
            return;
        }

        /**
         * -----------------------------------------------------------
         * Manejo de imagen (imagen opcional)
         * -----------------------------------------------------------
         */
        $nombreArchivo = null;

        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {

            // Extensiones permitidas
            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png','webp'];

            if (!in_array($ext, $permitidos)) {
                Response::json(["error" => "Tipo de imagen no permitido"], 415);
                return;
            }

            // Límite de 2 MB
            if ($_FILES['imagen']['size'] > 2 * 1024 * 1024) {
                Response::json(["error" => "Imagen demasiado grande"], 413);
                return;
            }

            // Nombre único y guardado
            $nombreArchivo = uniqid() . '.' . $ext;
            $rutaDestino = __DIR__ . '/../public/uploads/' . $nombreArchivo;

            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
                Response::json(["error" => "Error al guardar imagen"], 500);
                return;
            }
        }

        /**
         * -----------------------------------------------------------
         * Preparación del cuerpo para el modelo
         * -----------------------------------------------------------
         */
        $body = [
            'nombre' => $input['nombre'],
            'descripcion' => $input['descripcion'],
            'precio' => $input['precio'],
            'stock' => $input['stock'],
            'imagen' => $nombreArchivo,
            'descuento' => $input['descuento'] ?? 0,
            'disponibilidad' => $input['disponibilidad'] ?? true,

        ];

        // Crear producto
        $id = $this->productModel->create($body);

        Response::json(["mensaje" => "Producto creado", "id" => $id], 201);
    }

    /**
     * -----------------------------------------------------------
     * PUT /products/{id}
     * Actualiza un producto existente (solo admin)
     * -----------------------------------------------------------
     */
    public function update($id) {
        $this->requireAdmin();

        // Verifica si existe el producto
        $productoActual = $this->productModel->getById($id);
        if (!$productoActual) {
            Response::json(['error' => 'Producto no encontrado'], 404);
            return;
        }

        // Recibe datos por POST o JSON
        $input = $_POST;
        if (empty($input)) {
            $json = json_decode(file_get_contents("php://input"), true);
            if (is_array($json)) $input = $json;
        }

        // Logs para debugging
        error_log("🛠️ UPDATE → Producto ID $id");
        error_log("📦 Datos recibidos para actualizar:");
        error_log(print_r($input, true));

        /**
         * -----------------------------------------------------------
         * Manejo de imagen nueva (opcional)
         * -----------------------------------------------------------
         */
        $nombreArchivo = $productoActual['imagen'];

        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {

            $ext = strtolower(pathinfo($_FILES['imagen']['name'], PATHINFO_EXTENSION));
            $permitidos = ['jpg','jpeg','png'];
            if (!in_array($ext, $permitidos)) {
                Response::json(["error" => "Tipo de imagen no permitido"], 415);
                return;
            }

            $nombreArchivo = uniqid() . '.' . $ext;
            $rutaDestino = __DIR__ . '/../public/uploads/' . $nombreArchivo;

            if (!move_uploaded_file($_FILES['imagen']['tmp_name'], $rutaDestino)) {
                Response::json(["error" => "Error al guardar imagen"], 500);
                return;
            }
        }


        /**
         * -----------------------------------------------------------
         * Construcción del cuerpo con valores nuevos o actuales
         * -----------------------------------------------------------
         */
        $body = [
            'nombre' => $input['nombre'] ?? $productoActual['nombre'],
            'descripcion' => $input['descripcion'] ?? $productoActual['descripcion'],
            'precio' => $input['precio'] ?? $productoActual['precio'],
            'stock' => $input['stock'] ?? $productoActual['stock'],
            'imagen' => $nombreArchivo,
            'descuento' => $input['descuento'] ?? $productoActual['descuento'],
            'disponibilidad' => $input['disponibilidad'] ?? $productoActual['disponibilidad'],
 
        ];

        // Ejecuta actualización
        $resultado = $this->productModel->update($id, $body);

        if ($resultado === false) {
            Response::json(["error" => "Error al actualizar producto"], 500);
        } elseif ($resultado === 'sin_cambios') {
            Response::json(["mensaje" => "Producto sin cambios"], 200);
        } else {
            Response::json(["mensaje" => "Producto actualizado"], 200);
        }
    }

    /**
     * -----------------------------------------------------------
     * DELETE /products/{id}
     * Elimina un producto (solo admin)
     * -----------------------------------------------------------
     */
    public function delete($id) {
        $this->requireAdmin();

        error_log("🗑️ DELETE → Producto ID $id");

        $ok = $this->productModel->delete($id);

        if ($ok) {
            Response::json(["mensaje" => "Producto eliminado"], 200);
        } else {
            Response::json(["error" => "Error al eliminar producto"], 500);
        }
    }
}

