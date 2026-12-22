<?php
session_start();
include("connexio.php");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Valor de `estat` que se guarda al anular una cita (cámbialo si en tu BD usas otro)
const ESTAT_ACTIVA  = "confirmada";
const ESTAT_ANULADA = "anulada";

// --- Només entra qui ha iniciat sessió ---
if (empty($_SESSION["id_client"])) {
    header("Location: ../acces.php");
    exit;
}
$id_client = (int)$_SESSION["id_client"];
$nom       = $_SESSION["nom"] ?? $_SESSION["user"] ?? "";

// --- Token CSRF per als formularis ---
if (empty($_SESSION["csrf"])) {
    $_SESSION["csrf"] = bin2hex(random_bytes(16));
}

$missatge = $_SESSION["flash"] ?? "";
unset($_SESSION["flash"]);

// --- Accions (POST) ---
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf"] ?? "";
    if (!hash_equals($_SESSION["csrf"], $token)) {
        http_response_code(400);
        exit("Sol·licitud no vàlida.");
    }

    $accio = $_POST["accio"] ?? "";

    if ($accio === "tancar") {
        $_SESSION = [];
        session_destroy();
        header("Location: acces.php");
        exit;
    }

    if ($accio === "anullar") {
        $id_cita = (int)($_POST["id_cita"] ?? 0);
        try {
            // Només es pot anul·lar una cita PRÒPIA, activa i futura
            $stmt = $cnx->prepare(
                "UPDATE cita
                 SET estat = ?
                 WHERE id_cita = ? AND id_client = ?
                   AND estat = ? AND inici > NOW()"
            );
            $anulada = ESTAT_ANULADA;
            $activa  = ESTAT_ACTIVA;
            $stmt->bind_param("siis", $anulada, $id_cita, $id_client, $activa);
            $stmt->execute();
            $files = $stmt->affected_rows;
            $stmt->close();

            $_SESSION["flash"] = $files > 0
                ? "La cita s'ha anul·lat correctament."
                : "No s'ha pogut anul·lar la cita.";
        } catch (Throwable $e) {
            error_log("Error anul·lar cita: " . $e->getMessage());
            $_SESSION["flash"] = "Hi ha hagut un error. Torna-ho a provar.";
        }
        header("Location: index.php");
        exit;
    }
}

// --- Cites pendents d'aquest client ---
$cites = [];
try {
    $stmt = $cnx->prepare(
        "SELECT c.id_cita, c.codi_public, c.inici, c.final,
                c.preu_acordat, c.observacio_operativa,
                s.nom AS servei
         FROM cita c
         JOIN servei s ON s.id_servei = c.id_servei
         WHERE c.id_client = ? AND c.estat = ? AND c.inici >= NOW()
         ORDER BY c.inici ASC"
    );
    $activa = ESTAT_ACTIVA;
    $stmt->bind_param("is", $id_client, $activa);
    $stmt->execute();
    $cites = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (Throwable $e) {
    error_log("Error cites: " . $e->getMessage());
    $missatge = "No s'han pogut carregar les cites.";
}

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="ca">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Les meves cites | El meu espai de bellesa</title>
    <link rel="stylesheet" href="index.css">
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600&display=swap" rel="stylesheet">
</head>
<body>
  <style>
  * { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: "DM Sans", sans-serif;
    background: #f8f3f0;
    color: #6f5d66;
    min-height: 100vh;
}

.barra { padding: 16px 20px; }

.enllac {
    background: none;
    border: none;
    color: #a07e90;
    font: 500 12px "DM Sans", sans-serif;
    cursor: pointer;
}
.enllac:hover { text-decoration: underline; }

.pagina {
    max-width: 720px;
    margin: 0 auto;
    padding: 0 20px 60px;
    text-align: center;
}

.subtitol {
    font-size: 11px;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: #a07e90;
    margin-bottom: 10px;
}

h1 {
    font-family: "Playfair Display", serif;
    font-weight: 600;
    font-size: 34px;
    color: #8b6577;
    margin-bottom: 8px;
}

.benvinguda { font-size: 14px; margin-bottom: 24px; }

.avis {
    background: #fff;
    border: 1px solid #e8d5dd;
    color: #8b6577;
    padding: 10px 14px;
    border-radius: 10px;
    font-size: 13px;
    margin-bottom: 18px;
}

.accions { margin-bottom: 24px; }

.boto {
    display: inline-block;
    background: #a07e90;
    color: #fff;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    padding: 12px 26px;
    border-radius: 8px;
}
.boto:hover { background: #8b6577; }

.llista { list-style: none; display: grid; gap: 14px; text-align: left; }

.cita {
    display: flex;
    align-items: center;
    gap: 18px;
    background: #fffaf8;
    border: 1px solid #efe1e6;
    border-radius: 14px;
    padding: 18px 20px;
}

.data {
    display: flex;
    flex-direction: column;
    align-items: center;
    min-width: 96px;
    padding-right: 18px;
    border-right: 1px solid #efe1e6;
}
.dia  { font-weight: 700; color: #8b6577; font-size: 15px; }
.hora { font-size: 12px; margin-top: 4px; }

.detall { flex: 1; }
.detall h2 {
    font-family: "Playfair Display", serif;
    font-size: 18px;
    color: #8b6577;
    margin-bottom: 4px;
}
.preu  { font-weight: 600; font-size: 14px; }
.nota  { font-size: 12px; margin-top: 6px; }
.codi  { font-size: 11px; color: #b09ba5; margin-top: 6px; }

.anullar button {
    background: #fff;
    border: 1px solid #c9a0b0;
    color: #a0546f;
    font: 600 13px "DM Sans", sans-serif;
    padding: 9px 16px;
    border-radius: 8px;
    cursor: pointer;
}
.anullar button:hover { background: #a0546f; color: #fff; }

.buit {
    background: #fffaf8;
    border: 1px dashed #d9c3cc;
    border-radius: 14px;
    padding: 36px 20px;
}
.buit p { margin-bottom: 10px; }
.buit a { color: #a07e90; font-weight: 600; }

@media (max-width: 560px) {
    .cita { flex-direction: column; align-items: stretch; text-align: center; }
    .data { border-right: none; border-bottom: 1px solid #efe1e6; padding: 0 0 12px; }
}  
  </style>
    <header class="barra">
        <form method="POST" class="tancar">
            <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
            <input type="hidden" name="accio" value="tancar">
            <button type="submit" class="enllac">← Tancar sessió</button>
        </form>
    </header>

    <main class="pagina">
        <p class="subtitol">✿ El meu espai de bellesa</p>
        <h1>Les meves cites</h1>
        <p class="benvinguda">Benvinguda, <strong><?= h($nom) ?></strong>! Aquestes són les teves cites pendents.</p>

        <?php if ($missatge !== ""): ?>
            <p class="avis"><?= h($missatge) ?></p>
        <?php endif; ?>

        <div class="accions">
            <a href="../reserva.php" class="boto">+ Nova reserva</a>
        </div>

        <?php if (!$cites): ?>
            <div class="buit">
                <p>Ara mateix no tens cap cita pendent.</p>
                <a href="../reserva.php">Reserva la teva primera cita</a>
            </div>
        <?php else: ?>
            <ul class="llista">
                <?php foreach ($cites as $c):
                    $ini = new DateTime($c["inici"]);
                    $fin = new DateTime($c["final"]);
                ?>
                    <li class="cita">
                        <div class="data">
                            <span class="dia"><?= $ini->format("d/m/Y") ?></span>
                            <span class="hora"><?= $ini->format("H:i") ?> – <?= $fin->format("H:i") ?></span>
                        </div>
                        <div class="detall">
                            <h2><?= h($c["servei"]) ?></h2>
                            <p class="preu"><?= number_format((float)$c["preu_acordat"], 2, ",", ".") ?> €</p>
                            <?php if (!empty($c["observacio_operativa"])): ?>
                                <p class="nota"><?= h($c["observacio_operativa"]) ?></p>
                            <?php endif; ?>
                            <p class="codi">Codi: <?= h($c["codi_public"]) ?></p>
                        </div>
                        <form method="POST" class="anullar"
                              onsubmit="return confirm('Segur que vols anul·lar aquesta cita?');">
                            <input type="hidden" name="csrf" value="<?= h($_SESSION["csrf"]) ?>">
                            <input type="hidden" name="accio" value="anullar">
                            <input type="hidden" name="id_cita" value="<?= (int)$c["id_cita"] ?>">
                            <button type="submit">Anul·lar</button>
                        </form>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </main>
</body>
</html>
