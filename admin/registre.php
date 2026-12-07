<?php
session_start();
include("connexio.php");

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
    <title>Crear compte | El meu espai de bellesa</title>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="registre.css">
</head>
<body>

<div class="contenidor">
    <div class="logo">✿ El meu espai de bellesa ✿</div>

    <h1>Crear un compte</h1>
    <p class="subtitol">
        Registra't i comença a gestionar les teves cites.
    </p>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($correcte !== ""): ?>
        <div class="correcte">
            <?php echo htmlspecialchars($correcte); ?>
            <br><br>
            <a href="login.php">Iniciar sessió</a>
        </div>
    <?php endif; ?>
    
    <form action="registre.php" method="POST">
    <label for="correu_acces">Correu electrònic</label>
        
        <input
            type="email"
            id="correu_acces"
            name="correu_acces"
            placeholder="exemple@gmail.com"
            value="<?php echo htmlspecialchars($_POST["correu_acces"] ?? ""); ?>"
            required>

        <label for="perfil">Nom d'usuari</label>

        <input
            type="text"
            id="perfil"
            name="perfil"
            placeholder="El teu nom d'usuari"
            value="<?php echo htmlspecialchars($_POST["perfil"] ?? ""); ?>"
            required>

            <label for="telefon">Telèfon</label>
            <input type="tel" id="telefon" name="telefon" placeholder="El teu número de telèfon" required>

        <label for="password">Contrasenya</label>

        <input
            type="password"
            id="password"
            name="password"
            placeholder="Mínim 8 caràcters"
            minlength="8"
            required>

        <label for="confirmar_password">Confirmar contrasenya</label>

        <input
            type="password"
            id="confirmar_password"
            name="confirmar_password"
            placeholder="Repeteix la contrasenya"
            minlength="8"
            required>
            
        <button type="submit">Crear el meu compte</button>
    </form>

    <div class="enllac">Ja tens un compte?<a href="login.php">Inicia sessió</a> </div>
</div>
</body>
</html>