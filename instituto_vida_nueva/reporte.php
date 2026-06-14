<?php
require('fpdf.php');

$conn = new mysqli("localhost", "root", "", "instituto_vida_nueva");

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$tabla = $_GET['tabla'] ?? '';
$tablas_permitidas = ['estudiantes', 'profesores', 'cursos', 'archivos'];

if (!in_array($tabla, $tablas_permitidas)) {
    die("Tabla no válida para reporte.");
}

$query = "SELECT * FROM `$tabla`";
$res = $conn->query($query);

$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);

$titulo = 'Reporte de ' . strtoupper($tabla);
$pdf->Cell(190, 10, utf8_decode($titulo), 0, 1, 'C');
$pdf->Ln(5);

$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(0, 29, 61); 
$pdf->SetTextColor(255, 255, 255);

if ($res && $res->num_rows > 0) {
    $fields = $res->fetch_fields();
    $num_fields = count($fields);
    $w = 190 / $num_fields;

    foreach ($fields as $field) {
        $pdf->Cell($w, 10, utf8_decode(strreplace('_', ' ', strtoupper($field->name))), 1, 0, 'C', true);
    }
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 10);
    $pdf->SetTextColor(0, 0, 0);

    while ($row = $res->fetch_row()) {
        foreach ($row as $val) {
            $pdf->Cell($w, 8, utf8_decode($val), 1, 0, 'C');
        }
        $pdf->Ln();
    }
} else {
    $pdf->Cell(190, 10, utf8_decode('No hay registros en esta tabla'), 1, 1, 'C');
}

$pdf->Output('I', $tabla . '_reporte.pdf');
$conn->close();
?>