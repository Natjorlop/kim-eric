<?php
session_start();
require_once("admin/connexio.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Comprovar que l'usuari ha iniciat sessió
if (
    !isset($_SESSION["user"]) ||
    empty($_SESSION["id_client"]) ||
    empty($_SESSION["id_compte"])
) {
    header("Location: index.php");
    exit();
}

$id_client = (int) $_SESSION["id_client"];
$id_compte = (int) $_SESSION["id_compte"];

$error = "";
$missatge = "";

// Funció per protegir les dades que es mostren en HTML
function h($valor) {
    return htmlspecialchars(
        (string)$valor,
        ENT_QUOTES | ENT_SUBSTITUTE,
        "UTF-8"
    );
}

// Crear token de seguretat CSRF
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

// Missatge de reserva correcta
if (isset($_GET["reservada"]) && $_GET["reservada"] === "1") {
    $missatge = "La teva reserva s'ha creat correctament!";
}

// Recuperar les dades del formulari
$nom = "";
$cognoms = "";
$correo = "";
$telefon = "";
$serveiSeleccionat = "";
$data = "";
$hora = "";
$notes = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Recuperar les dades
    $nom = trim($_POST["nom"] ?? "");
    $cognoms = trim($_POST["cognoms"] ?? "");
    $correo = trim($_POST["correo"] ?? "");
    $telefon = trim($_POST["telefon"] ?? "");
    $serveiSeleccionat = $_POST["servei"] ?? "";
    $data = $_POST["data"] ?? "";
    $hora = $_POST["hora"] ?? "";
    $notes = trim($_POST["notes"] ?? "");

    // Comprovar el token CSRF
    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "El formulari ha caducat. Torna-ho a provar.";
    }

    // Validar els camps obligatoris
    elseif (
        $nom === "" ||
        $cognoms === "" ||
        !filter_var($correo, FILTER_VALIDATE_EMAIL) ||
        $telefon === "" ||
        !ctype_digit((string)$serveiSeleccionat) ||
        (int)$serveiSeleccionat <= 0 ||
        $data === "" ||
        $hora === ""
    ) {
        $error = "Comprova que tots els camps obligatoris estiguin ben omplerts.";
    }

    // Validar el telèfon
    elseif (
        !preg_match('/^[0-9+\s().-]{6,25}$/', $telefon)
    ) {
        $error = "Introdueix un número de telèfon vàlid.";
    }

    // Validar la llargada de les dades
    elseif (
        strlen($nom) > 100 ||
        strlen($cognoms) > 150 ||
        strlen($correo) > 255 ||
        strlen($notes) > 2000
    ) {
        $error = "Alguns camps superen la llargada màxima permesa.";
    }

    else {

        // Validar data i hora
        $iniciData = DateTime::createFromFormat(
            '!Y-m-d H:i',
            $data . ' ' . $hora
        );

        $errorsData = DateTime::getLastErrors();

        if (
            !$iniciData ||
            ($errorsData !== false &&
                ($errorsData["warning_count"] > 0 ||
                 $errorsData["error_count"] > 0)) ||
            $iniciData->format("Y-m-d H:i") !== $data . " " . $hora
        ) {
            $error = "La data o l'hora no són vàlides.";
        }

        elseif ($iniciData <= new DateTime()) {
            $error = "Has de seleccionar una data i hora futures.";
        }

        else {

            $transaccioIniciada = false;

            try {

                $id_servei = (int)$serveiSeleccionat;

                // 1. Comprovar que el servei existeix i està actiu
                $stmtServei = $cnx->prepare(
                    "SELECT id_servei, durada_minuts, preu
                     FROM servei
                     WHERE id_servei = ?
                     AND actiu = 1
                     LIMIT 1"
                );

                $stmtServei->bind_param("i", $id_servei);
                $stmtServei->execute();

                $servei = $stmtServei->get_result()->fetch_assoc();

                $stmtServei->close();

                if (!$servei) {
                    throw new Exception("El servei seleccionat no existeix o no està actiu.");
                }

                // 2. Recuperar la durada i el preu del servei
                $durada = (int)$servei["durada_minuts"];
                $preu = (float)$servei["preu"];

                if ($durada <= 0 || $preu < 0) {
                    throw new Exception("Les dades del servei no són vàlides.");
                }

                // 3. Calcular l'hora final de la cita
                $finalData = clone $iniciData;
                $finalData->modify("+{$durada} minutes");

                $inici = $iniciData->format("Y-m-d H:i:s");
                $final = $finalData->format("Y-m-d H:i:s");

                // 4. Iniciar transacció
                $cnx->begin_transaction();
                $transaccioIniciada = true;

                // 5. Actualitzar les dades personals del client
                $stmtClient = $cnx->prepare(
                    "UPDATE client
                     SET nom = ?,
                         cognoms = ?,
                         correu = ?,
                         telefon = ?
                     WHERE id_client = ?"
                );

                $stmtClient->bind_param(
                    "ssssi",
                    $nom,
                    $cognoms,
                    $correo,
                    $telefon,
                    $id_client
                );

                $stmtClient->execute();

                $stmtClient->close();

                // 6. Generar un codi públic per a la reserva
                $codiPublic = bin2hex(random_bytes(8));

                $estat = "Pendent";
                $canal = "web";

                // 7. Inserir la nova cita
                $stmtCita = $cnx->prepare(
                    "INSERT INTO cita
                    (
                        codi_public,
                        id_client,
                        id_servei,
                        inici,
                        final,
                        durada_aplicada_minuts,
                        preu_acordat,
                        estat,
                        canal_reserva,
                        data_creacio,
                        id_compte_creador,
                        observacio_operativa
                    )
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?)"
                );

                $stmtCita->bind_param(
                    "siissidssis",
                    $codiPublic,
                    $id_client,
                    $id_servei,
                    $inici,
                    $final,
                    $durada,
                    $preu,
                    $estat,
                    $canal,
                    $id_compte,
                    $notes
                );

                $stmtCita->execute();

                $stmtCita->close();

                // 8. Confirmar els canvis a la base de dades
                $cnx->commit();

                $transaccioIniciada = false;

                // Renovar el token de seguretat
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                // 9. Redirigir després de guardar la reserva
                header("Location: reserva.php?reservada=1");
                exit();

            } catch (Throwable $e) {

                // Desfer els canvis si hi ha algun error
                if ($transaccioIniciada) {
                    $cnx->rollback();
                }

                // Guardar l'error real al registre del servidor
                error_log("Error reserva: " . $e->getMessage());

                $error = "No s'ha pogut guardar la reserva. Torna-ho a provar.";
            }
        }
    }
}

// Recuperar els serveis actius per mostrar-los al formulari
$consultaServeis = $cnx->query(
    "SELECT id_servei, nom
     FROM servei
     WHERE actiu = 1
     ORDER BY nom"
);

?>

<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reserva la teva cita | Perruqueria</title>
    <link href="reserva.css" rel="stylesheet">
</head>
<body>
<header>
    <div class="logo">✿ EL MEU ESPAI DE BELLESA</div>
    <h1>Reserva la teva cita</h1>
    <p>
        Benvinguda,
        <?php echo h($_SESSION["user"]); ?>!
        Estem encantats de rebre't.
    </p>

</header>
<main class="contenidor">
    <h2>La teva reserva</h2>
    <p class="introduccio">
        Omple el formulari i escull el servei,
        la data i l'hora que prefereixis.
    </p>

    <?php if ($missatge !== ""): ?>
        <div class="correcte" role="status">
            <?php echo h($missatge); ?>
        </div>

    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error" role="alert">
            <?php echo h($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="reserva.php">
        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo h($_SESSION["csrf_token"]); ?>"
        >

        <label for="nom">Nom</label>
        <input
            type="text"
            id="nom"
            name="nom"
            placeholder="El teu nom"
            value="<?php echo h($nom); ?>"
            maxlength="100"
            autocomplete="given-name"
            required
        >

        <label for="cognoms">Cognoms</label>
        <input
            type="text"
            id="cognoms"
            name="cognoms"
            placeholder="Els teus cognoms"
            value="<?php echo h($cognoms); ?>"
            maxlength="150"
            autocomplete="family-name"
            required
        >

        <label for="correo">Correu electrònic</label>
        <input
            type="email"
            id="correo"
            name="correo"
            placeholder="El teu correu electrònic"
            value="<?php echo h($correo); ?>"
            maxlength="255"
            autocomplete="email"
            required
        >

        <label for="telefon">Telèfon</label>
        <input
            type="tel"
            id="telefon"
            name="telefon"
            placeholder="El teu número de telèfon"
            value="<?php echo h($telefon); ?>"
            maxlength="25"
            autocomplete="tel"
            required
        >

        <label for="servei">Servei</label>
        <select name="servei" id="servei" required>
            <option value="">Selecciona un servei</option>
            <?php while ($filaServei = $consultaServeis->fetch_assoc()): ?>

                <option
                    value="<?php echo (int)$filaServei["id_servei"]; ?>"
                    <?php
                    echo (
                        (string)$serveiSeleccionat ===
                        (string)$filaServei["id_servei"]
                    ) ? "selected" : "";
                    ?>
                >
                    <?php echo h($filaServei["nom"]); ?>
                </option>
            <?php endwhile; ?>
        </select>

        <label for="data">Data de la cita</label>
        <input
            type="date"
            id="data"
            name="data"
            min="<?php echo date('Y-m-d'); ?>"
            value="<?php echo h($data); ?>"
            required
        >

        <label for="hora">Hora de la cita</label>
        <input
            type="time"
            id="hora"
            name="hora"
            step="60"
            value="<?php echo h($hora); ?>"
            required
        >

        <label for="notes">Notes addicionals (opcional)</label>
        <textarea
            id="notes"
            name="notes"
            rows="4"
            maxlength="2000"
            placeholder="Escriu aquí les teves preferències..."
        ><?php echo h($notes); ?></textarea>

        <button type="submit">
            Crear reserva
        </button>
    </form>

    <a href="inici.php" class="tornar">
        ← Anar enrere
    </a>
    
    <a href="index.php" class="enrere">
        ← Tancar sessió
    </a>

</main>
    <?php include("plantilla/footer.php"); ?>
</body>
</html>