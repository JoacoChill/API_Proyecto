<?php
require_once __DIR__ . '/../core/Model.php';

class Product extends Model {

    /** -----------------------------------------------------------
     * GET ALL PRODUCTS
     * Obtiene todos los productos de la base de datos.
     * Decodifica las etiquetas JSON si existen.
     * ------------------------------------------------------------ */
    public function getAll() {

        // Ejecuta la consulta para traer todos los productos ordenados por ID descendente
        $stmt = $this->db->query("
            SELECT *
            FROM products
            ORDER BY id DESC
        ");

        // Convierte los resultados en un array asociativo
        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $productos;
    }

    /** -----------------------------------------------------------
     * GET PRODUCT BY ID
     * Trae un producto específico por su ID.
     * También decodifica etiquetas si están en JSON.
     * ------------------------------------------------------------ */
    public function getById($id) {

        // Prepara consulta para evitar SQL Injection
        $stmt = $this->db->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);

        // Obtiene el producto
        $producto = $stmt->fetch(PDO::FETCH_ASSOC);

        return $producto;
    }

    /** -----------------------------------------------------------
     * GET PRODUCTS WITH OFFERS
     * Devuelve productos que tienen descuento
     * y están disponibles con stock.
     * ------------------------------------------------------------ */
    public function getOfertas() {

        // Busca productos con descuento mayor a 0 y en disponibilidad
        $stmt = $this->db->query("
            SELECT *
            FROM products
            WHERE descuento > 0
              AND disponibilidad = 1
              AND stock > 0
            ORDER BY id DESC
        ");

        $productos = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return $productos;
    }

    /** -----------------------------------------------------------
     * CREATE PRODUCT
     * Inserta un nuevo producto en la tabla.
     * Completa campos faltantes con null.
     * Convierte etiquetas de array a JSON.
     * ------------------------------------------------------------ */
    public function create($data) {

        // Lista de campos esperados
        $fields = [
            "nombre","descripcion","stock","precio","descuento","disponibilidad","imagen"
        ];

        // Si algún campo no viene en $data → poner null
        foreach ($fields as $f) {
            if (!isset($data[$f])) $data[$f] = null;
        }

        // Consulta SQL de inserción
        $sql = "
            INSERT INTO products (
                nombre, descripcion, stock, precio, descuento, disponibilidad,imagen
            )
            VALUES (
                :nombre, :descripcion, :stock, :precio, :descuento, :disponibilidad, :imagen
            )
        ";

        // Ejecuta el insert
        $stmt = $this->db->prepare($sql);
        $stmt->execute($data);

        // Devuelve el ID del producto creado
        return $this->db->lastInsertId();
    }

    /** -----------------------------------------------------------
     * UPDATE PRODUCT
     * Actualiza un producto existente.
     * Completa campos faltantes tomando el valor actual.
     * Convierte etiquetas en JSON si es array.
     * ------------------------------------------------------------ */
    public function update($id, $data) {

        // Campos válidos para actualizar
        $fields = [
            "nombre","descripcion", "stock","precio","descuento","disponibilidad", "imagen"
        ];

        // Trae el producto actual para rellenar valores faltantes
        $actual = $this->getById($id);

        foreach ($fields as $f) {
            // Si el campo no fue enviado → mantener el valor anterior
            if (!array_key_exists($f, $data)) {
                $data[$f] = $actual[$f] ?? null;
            }
        }

        // Agregar ID al array para el WHERE
        $data['id'] = $id;

        // Consulta SQL de actualización
        $sql = "
            UPDATE products SET
                nombre = :nombre,
                descripcion = :descripcion,
                stock = :stock,
                precio = :precio,
                descuento = :descuento,
                disponibilidad = :disponibilidad,
                imagen = :imagen
            WHERE id = :id
        ";

        $stmt = $this->db->prepare($sql);

        // Si falla, registrar errores en logs
        if (!$stmt->execute($data)) {
            error_log("❌ Error SQL al actualizar producto ID $id");
            error_log(print_r($stmt->errorInfo(), true));
            return false;
        }

        return true;
    }

    /** -----------------------------------------------------------
     * DELETE PRODUCT
     * Elimina un producto de la base de datos por su ID.
     * ------------------------------------------------------------ */
    public function delete($id) {

        // Prepara y ejecuta el delete
        $stmt = $this->db->prepare("DELETE FROM products WHERE id = ?");
        return $stmt->execute([$id]);
    }
}
