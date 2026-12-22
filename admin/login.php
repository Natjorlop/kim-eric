<?php
session_start();
include("connexio.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $perfil   = trim($_POST["perfil"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($perfil === "" || $password === "") {
        $error = "Has d'omplir tots els camps.";
    } else {
        try {
            // 1. Buscar el compte (totes les columnes)
            $stmt = $cnx->prepare(
                "SELECT * FROM compte
                 WHERE perfil = ? AND actiu = 1
                 LIMIT 1"
            );
            $stmt->bind_param("s", $perfil);
            $stmt->execute();
            $compte = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            // 2. Comprovar la contrasenya
            if (!$compte || !password_verify($password, $compte["hash_contrasenya"])) {
                $error = "Usuari o contrasenya incorrectes.";
            } else {
                $id_compte = (int)$compte["id_compte"];

                // No guardem mai el hash a la sessió
                unset($compte["hash_contrasenya"]);

                // 3. Buscar el client enllaçat (compte.id_client -> client.id_client)
                $client = null;
                if (!empty($compte["id_client"])) {
                    $idCli = (int)$compte["id_client"];
                    $stmtC = $cnx->prepare(
                        "SELECT * FROM client WHERE id_client = ? LIMIT 1"
                    );
                    $stmtC->bind_param("i", $idCli);
                    $stmtC->execute();
                    $client = $stmtC->get_result()->fetch_assoc();
                    $stmtC->close();
                }

                // 4. Si no té client, se'n crea un de buit i s'enllaça al compte
                if (!$client) {
                    $nomClient    = $compte["perfil"];
                    $correuClient = $compte["correu_acces"];

                    $cnx->begin_transaction();

                    $stmtN = $cnx->prepare(
                        "INSERT INTO client (nom, cognoms, correu)
                         VALUES (?, '', ?)"
                    );
                    $stmtN->bind_param("ss", $nomClient, $correuClient);
                    $stmtN->execute();
                    $nouId = (int)$cnx->insert_id;
                    $stmtN->close();

                    $stmtU = $cnx->prepare(
                        "UPDATE compte SET id_client = ? WHERE id_compte = ?"
                    );
                    $stmtU->bind_param("ii", $nouId, $id_compte);
                    $stmtU->execute();
                    $stmtU->close();

                    $cnx->commit();

                    $stmtR = $cnx->prepare(
                        "SELECT * FROM client WHERE id_client = ? LIMIT 1"
                    );
                    $stmtR->bind_param("i", $nouId);
                    $stmtR->execute();
                    $client = $stmtR->get_result()->fetch_assoc();
                    $stmtR->close();

                    $compte["id_client"] = $nouId;
                }

                $id_client = (int)$client["id_client"];

                // 5. Guardar a la sessió QUI ha entrat i totes les seves dades
                session_regenerate_id(true);

                // Claus de sempre (per no trencar la resta de pàgines)
                $_SESSION["user"]      = $compte["perfil"];
                $_SESSION["id_compte"] = $id_compte;
                $_SESSION["id_client"] = $id_client;

                // Dades completes
                $_SESSION["compte"] = $compte;   // id_compte, perfil, correu_acces, actiu, ...
                $_SESSION["client"] = $client;   // id_client, nom, cognoms, correu, telefon, ...

                // Dreceres còmodes
                $_SESSION["nom"]     = $client["nom"]     ?? "";
                $_SESSION["cognoms"] = $client["cognoms"] ?? "";
                $_SESSION["correu"]  = $client["correu"]  ?? ($compte["correu_acces"] ?? "");
                $_SESSION["telefon"] = $client["telefon"] ?? "";
                $_SESSION["id_professional"] = $compte["id_professional"] ?? null;

                header("Location: ../admin/index.php");
                exit;
            }
        } catch (Throwable $e) {
            error_log("Error login: " . $e->getMessage());
            $error = "No s'ha pogut iniciar sessió. Torna-ho a provar.";
        }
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

        <?php if ($error !== ""): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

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
                required>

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

        <a href="../acces.php" class="enrere">
            ← Anar enrere
        </a>
    </div>

    <script>
        document.getElementById("mostrarPassword").addEventListener("change", function () {
            document.getElementById("password").type =
                this.checked ? "text" : "password";
        });
    </script>
</body>
</html>
