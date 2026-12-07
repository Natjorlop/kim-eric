<?php
session_start();
include("connexio.php");
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    echo "Formulari enviat correctament.";


$error = "";
$correcte = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $correu = trim($_POST["correu_acces"] ?? "");
    $perfil = trim($_POST["perfil"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmarPassword = $_POST["confirmar_password"] ?? "";

    // Comprovar camps buits
    if (
        $correu === "" ||
        $perfil === "" ||
        $password === "" ||
        $confirmarPassword === ""
    ) {
        $error = "Has d'omplir tots els camps.";
    } elseif (!filter_var($correu, FILTER_VALIDATE_EMAIL)) {
        $error = "Introdueix un correu electrònic vàlid.";
    } elseif (strlen($password) < 8) {
        $error = "La contrasenya ha de tenir almenys 8 caràcters.";
    } elseif ($password !== $confirmarPassword) {
        $error = "Les contrasenyes no coincideixen.";
    } else {
        // Comprovar si el correu o el perfil ja existeixen
        $stmt = $cnx->prepare(
            "SELECT id_compte FROM compte
             WHERE correu_acces = ? OR perfil = ?"
        );

        $stmt->bind_param("ss", $correu, $perfil);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Aquest correu o nom d'usuari ja està registrat.";
        } else {
            // Encriptar la contrasenya
            $hash = password_hash($password, PASSWORD_DEFAULT);
            // Crear el compte
            $stmtInsert = $cnx->prepare(
                "INSERT INTO compte
                (correu_acces, hash_contrasenya, perfil, actiu)
                VALUES (?, ?, ?, 1)"
            );

            $stmtInsert->bind_param(
                "sss",
                $correu,
                $hash,
                $perfil
            );

            if ($stmtInsert->execute()) {
                $correcte = "Compte creat correctament! Ja pots iniciar sessió.";
            } else {
                $error = "No s'ha pogut crear el compte. Torna-ho a provar.";
            }
            $stmtInsert->close();
        }
        $stmt->close();
    }
}
?>


<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inici de sessió | El meu espai de bellesa</title>
    <link rel="stylesheet" href="login.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
</head>
<body>
    <div class="login-container">
        <div class="logo">✿</div>
        <p class="subtitol">El meu espai de bellesa</p>
        <div class="separador"></div>
        <h1>Benvinguda!</h1>
        <p class="descripcio">
            Accedeix al teu espai personal i gestiona
            les teves cites de bellesa.
        </p>

            <form action="login.php" method="POST">            
                <label for="perfil">Nom d'usuari</label>
            <input
                type="text"
                id="perfil"
                name="perfil"
                placeholder="El teu nom d'usuari"
                required>

            <label for="password">Contrasenya</label>
            <input
                type="password"
                id="password"
                name="password"
                placeholder="La teva contrasenya"
                required
            >

            <label class="mostrar">
                <input type="checkbox" id="mostrarPassword">
                Mostrar contrasenya
            </label>
            <button type="submit">Iniciar sessió</button>
        </form>

        <p class="registre">
            Encara no tens compte?
            <a href="registre.php">Registra't aquí</a>
        </p>

    <?php
}
    ?>
        <a href="../acces.php" class="enrere">
         ← Anar enrere
        </a>
    </div>


    <script>
        document.getElementById("mostrarPassword").addEventListener("change", function() {
            document.getElementById("password").type =
                this.checked ? "text" : "password";
        });
    </script>

</body>
</html>