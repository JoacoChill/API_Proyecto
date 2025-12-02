<?php
require_once __DIR__ . '/../config/database.php';


class Favorito {

    private $db;

    public function __construct() {
        // Conecta a la base de datos utilizando la clase Database
        // $this->db será un objeto PDO listo para ejecutar consultas
        $this->db = (new Database())->connect();
    }



    /**Agregar un producto a favoritos
     * 
     * @param int $idUsuario  → ID del usuario (clave foránea en favoritos.id_usuario)
     * @param int $idProducto → ID del producto (viene de products.id y va a favoritos.id_producto)
     * @return bool           → TRUE si se insertó o ya existía (por IGNORE), FALSE si falló
     */
    public function agregar(int $idUsuario, int $idProducto): bool {
        // INSERT IGNORE evita duplicados: si el par (id_usuario, id_producto) ya existe,
        // NO tira error y simplemente ignora la inserción.
        $sql = "INSERT IGNORE INTO favoritos (id_usuario, id_producto) VALUES (?, ?)";
        $stmt = $this->db->prepare($sql);

        // Ejecuta la consulta con valores parametrizados
        return $stmt->execute([$idUsuario, $idProducto]);
    }



    /** Eliminar un producto de la lista de favoritos
     */
    public function eliminar(int $idUsuario, int $idProducto): bool {
        // Elimina el registro exacto que une usuario + producto
        $sql = "DELETE FROM favoritos WHERE id_usuario = ? AND id_producto = ?";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute([$idUsuario, $idProducto]);
    }



     /** Obtener todos los productos favoritos del usuario
     * Une la tabla favoritos con products para devolver información completa del producto
     */
    public function obtenerTodos(int $idUsuario): array {
        $sql = "SELECT p.* FROM products p
                JOIN favoritos f ON f.id_producto = p.id
                WHERE f.id_usuario = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idUsuario]);

        // fetchAll devuelve todos los registros; si no hay resultados, devuelve []
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }



    /** Verificar si un producto está en favoritos
     * Devuelve TRUE si existe ese producto para ese usuario, FALSE si no.
     */
    public function esFavorito(int $idUsuario, int $idProducto): bool {
        $sql = "SELECT 1 FROM favoritos WHERE id_usuario = ? AND id_producto = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$idUsuario, $idProducto]);

        // fetchColumn devuelve un valor si existe, FALSE si no → casteado a bool
        return (bool)$stmt->fetchColumn();
    }



}

?>