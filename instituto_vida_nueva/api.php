<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "instituto_vida_nueva");

if ($conn->connect_error) {
    echo json_encode(["error" => "No se pudo conectar a la base de datos."]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$tablas_permitidas = ['estudiantes', 'profesores', 'cursos', 'archivos'];

if ($method == 'GET') {
    $tabla = $_GET['tabla'] ?? '';

    if (!in_array($tabla, $tablas_permitidas)) {
        echo json_encode(["error" => "Tabla no válida o no permitida."]);
        exit;
    }

    $query = "SELECT * FROM `$tabla`";
    $res = $conn->query($query);
    
    if (!$res) {
        echo json_encode(["error" => "Error al consultar la tabla."]);
        exit;
    }

    $data = [];
    while($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
    echo json_encode($data);
}

if ($method == 'POST') {
    $action = $_POST['action'] ?? '';
    $tabla = $_POST['tabla'] ?? '';

    if (!in_array($tabla, $tablas_permitidas)) {
        echo json_encode(["error" => "Tabla no válida o no permitida."]);
        exit;
    }

    if ($action == 'eliminar') {
        $id = (int)$_POST['id'];
        
        if ($tabla == 'archivos') {
            $stmtFile = $conn->prepare("SELECT ruta FROM archivos WHERE id = ?");
            $stmtFile->bind_param("i", $id);
            $stmtFile->execute();
            $resFile = $stmtFile->get_result()->fetch_assoc();
            if ($resFile && file_exists($resFile['ruta'])) {
                @unlink($resFile['ruta']);
            }
            $stmtFile->close();
        }
        
        $stmt = $conn->prepare("DELETE FROM `$tabla` WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["error" => "Error al eliminar el registro."]);
        }
        $stmt->close();
        
    } else {
        if ($tabla == 'estudiantes') {
            $stmt = $conn->prepare("INSERT INTO estudiantes (nombre, email) VALUES (?, ?)");
            $stmt->bind_param("ss", $_POST['nombre'], $_POST['email']);
        } elseif ($tabla == 'profesores') {
            $stmt = $conn->prepare("INSERT INTO profesores (nombre, especialidad) VALUES (?, ?)");
            $stmt->bind_param("ss", $_POST['nombre'], $_POST['especialidad']);
        } elseif ($tabla == 'cursos') {
            $stmt = $conn->prepare("INSERT INTO cursos (nombre_curso, id_profesor) VALUES (?, ?)");
            $stmt->bind_param("si", $_POST['nombre_curso'], $_POST['id_profesor']);
        } elseif ($tabla == 'archivos') {
            if (!isset($_FILES['archivo']) || $_FILES['archivo']['error'] != 0) {
                echo json_encode(["error" => "Por favor, seleccione un archivo válido."]);
                exit;
            }

            $titulo = $_POST['titulo'] ?? 'Sin Título';
            $nombre_original = $_FILES['archivo']['name'];
            $temporal = $_FILES['archivo']['tmp_name'];
            
            $directorio_subida = 'uploads/';
            if (!is_dir($directorio_subida)) {
                mkdir($directorio_subida, 0777, true);
            }

            $nombre_limpio = time() . '_' . preg_replace("/[^A-Za-z0-9.\-_]/", "", $nombre_original);
            $ruta_final = $directorio_subida . $nombre_limpio;

            if (move_uploaded_file($temporal, $ruta_final)) {
                $stmt = $conn->prepare("INSERT INTO archivos (titulo, nombre_archivo, ruta) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $titulo, $nombre_original, $ruta_final);
            } else {
                echo json_encode(["error" => "No se pudo guardar el archivo en el servidor."]);
                exit;
            }
        }
        
        if (isset($stmt) && $stmt->execute()) {
            echo json_encode(["status" => "ok"]);
        } else {
            echo json_encode(["error" => "Error al guardar el registro."]);
        }
        if (isset($stmt)) {
            $stmt->close();
        }
    }
}
$conn->close();
?>