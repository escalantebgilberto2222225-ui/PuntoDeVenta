<?php
declare(strict_types=1);

class Usuario
{
    public function __construct(private PDO $db)
    {
    }

    public function buscarPorCorreo(string $correo): ?array
    {
        $sql = '
            SELECT
                u.id_usuario,
                u.nombre,
                u.correo,
                u.contrasena,
                r.nombre AS rol
            FROM usuarios u
            JOIN roles r ON r.id_rol = u.id_rol
            WHERE u.correo = :correo
              AND u.activo = 1
            LIMIT 1
        ';

        $consulta = $this->db->prepare($sql);
        $consulta->execute(['correo' => $correo]);

        $usuario = $consulta->fetch();

        return $usuario === false ? null : $usuario;
    }

    public function correoDisponible(string $correo): bool
    {
        $consulta = $this->db->prepare(
            'SELECT 1
             FROM usuarios
             WHERE correo = :correo
             LIMIT 1'
        );
        $consulta->execute(['correo' => $correo]);

        return $consulta->fetch() === false;
    }

    public function crearCliente(array $datos): int
    {
        return $this->crearConRol($datos, 'cliente');
    }

    public function crearAdministrador(array $datos): int
    {
        return $this->crearConRol($datos, 'administrador');
    }

    private function crearConRol(array $datos, string $nombreRol): int
    {
        $consultaRol = $this->db->prepare(
            'SELECT id_rol
             FROM roles
             WHERE nombre = :rol
             LIMIT 1'
        );
        $consultaRol->execute(['rol' => $nombreRol]);
        $rol = $consultaRol->fetch();

        if ($rol === false) {
            throw new RuntimeException("No existe el rol {$nombreRol} en la base de datos.");
        }

        $consulta = $this->db->prepare(
            'INSERT INTO usuarios (
                nombre,
                apellido,
                correo,
                contrasena,
                telefono,
                id_rol,
                activo
             ) VALUES (
                :nombre,
                :apellido,
                :correo,
                :contrasena,
                :telefono,
                :id_rol,
                1
             )'
        );
        $consulta->execute([
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'correo' => $datos['correo'],
            'contrasena' => $datos['contrasena'],
            'telefono' => $datos['telefono'],
            'id_rol' => (int) $rol['id_rol'],
        ]);

        return (int) $this->db->lastInsertId();
    }
}