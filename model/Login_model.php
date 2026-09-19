<?php

declare(strict_types=1);

require_once('Conexion.php');

class LoginModel extends Conexion
{
    public function Restaurar_Password(string $usuario, string $contrasena): void
    {
        $dbconec = self::Conectar();

        try {
            $query = "CALL sp_reset_password_usuario(:usuario,:contrasena)";
            $stmt = $dbconec->prepare($query);
            $stmt->bindParam(":usuario", $usuario);
            $stmt->bindParam(":contrasena", $contrasena);

            if ($stmt->execute()) {
                $data = "Validado";
                echo json_encode($data);
            } else {
                $data = "Error";
                echo json_encode($data);
            }

            $dbconec = null;
        } catch (Exception $e) {
            error_log('Password reset failed: ' . $e->getMessage());
            $data = "Error";
            echo json_encode($data);
        }
    }

    public function Login_Usuario(string $usuario, string $contrasena): void
    {
        $dbconec = self::Conectar();

        try {
            $query = "CALL sp_login_usuario(:usuario,:contrasena)";
            $stmt = $dbconec->prepare($query);
            $stmt->bindParam(":usuario", $usuario);
            $stmt->bindParam(":contrasena", $contrasena);

            if ($stmt->execute()) {
                $row = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($row !== false && hash_equals((string) $row['contrasena'], $contrasena)) {
                    $_SESSION['user_id'] = $row['idusuario'];
                    $_SESSION['user_name'] = $row['usuario'];
                    $_SESSION['user_tipo'] = $row['tipo_usuario'];
                    $_SESSION['user_empleado'] = $row['nombre_empleado'];
                    $_SESSION['apellido_empleado'] = $row['apellido_empleado'];

                    $data = "Validado";
                    echo json_encode($data);
                } else {
                    $data = "Bad Pass";
                    echo json_encode($data);
                }
            }
        } catch (Exception $e) {
            error_log('Login failed: ' . $e->getMessage());
            $data = "Error";
            echo json_encode($data);
        }
    }
}
