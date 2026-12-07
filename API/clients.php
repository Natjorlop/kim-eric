<?php
header("Content-Type: application/json; charset=UTF-8");
require_once("../admin/connexio.php");

if ($_SERVER["REQUEST_METHOD"] === "GET") {
    $sql = "SELECT id_compte, correu_acces, perfil, actiu
            FROM compte";
    $resultat = $cnx->query($sql);
    if ($resultat) {
        $clients = [];
        while ($fila = $resultat->fetch_assoc()) {
            $clients[] = $fila;
        }

        echo json_encode($clients);
    } else {
        http_response_code(500);
        echo json_encode([
            "error" => "No s'han pogut recuperar els clients"
        ]);
    }

} else {
    http_response_code(405);
    echo json_encode([
        "error" => "Mètode no permès"
    ]);
}
?>