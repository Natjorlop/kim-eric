
<?php

$missatge = "";
$error = "";

$nom = "";
$email = "";
$telefon = "";
$assumpte = "";
$textMissatge = "";

// RECUPERAR LES DADES AMB POST
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $telefon = trim($_POST["telefon"] ?? "");
    $assumpte = trim($_POST["assumpte"] ?? "");
    $textMissatge = trim($_POST["missatge"] ?? "");

    // VALIDAR LES DADES
    if (
        $nom === "" ||
        $email === "" ||
        $assumpte === "" ||
        $textMissatge === ""
    ) {
        $error = "Has d'omplir tots els camps obligatoris.";
    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Introdueix un correu electrònic vàlid.";
    }

    elseif (
        strlen($nom) > 150 ||
        strlen($email) > 255 ||
        strlen($telefon) > 25 ||
        strlen($textMissatge) > 3000
    ) {
        $error = "Has superat la llargada màxima d'algun camp.";
    }

    else {

        // DESTINATARI
        $destinatari = "njordanl@educand.ad";

        // ASSUMPTE DEL CORREU
        $titol = "Nou missatge del formulari de contacte: " . $assumpte;

        // CONTINGUT DEL CORREU
        $contingut = "Has rebut un nou missatge des de la pàgina web.\n\n";
        $contingut .= "Nom: " . $nom . "\n";
        $contingut .= "Correu: " . $email . "\n";
        $contingut .= "Telèfon: " . $telefon . "\n";
        $contingut .= "Assumpte: " . $assumpte . "\n\n";
        $contingut .= "Missatge:\n" . $textMissatge . "\n";

        // CAPÇALERES
        $capcaleres = "From: njordanl@educand.ad\r\n";
        $capcaleres .= "Reply-To: " . $email . "\r\n";
        $capcaleres .= "Content-Type: text/plain; charset=UTF-8\r\n";

        // ENVIAR EL CORREU
        if (mail($destinatari, $titol, $contingut, $capcaleres)) {

            $missatge = "El teu missatge s'ha enviat correctament!";

        } else {

            $error = "No s'ha pogut enviar el missatge. Torna-ho a provar més tard.";

        }
    }
}

include 'plantilla/header.php';

?>

<style>

body {
    background-color: #f8f3f0;
    font-family: Arial, sans-serif;
    color: #5c4b50;
    margin: 0;
}

.contenidor {
    max-width: 900px;
    margin: 50px auto;
    padding: 20px;
}

h1, h2 {
    color: #a87978;
    font-family: Georgia, serif;
    text-align: center;
}

h1 {
    font-size: 38px;
}

.introduccio {
    text-align: center;
    color: #897b7e;
    font-size: 17px;
    margin-bottom: 35px;
}

.seccio {
    background-color: #fffaf8;
    padding: 30px;
    margin-bottom: 25px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.seccio p {
    line-height: 1.8;
}

.contacte {
    text-align: center;
}

.contacte a {
    color: #927383;
    text-decoration: none;
    font-weight: bold;
}

.boto {
    display: inline-block;
    background-color: #a47f91;
    color: white !important;
    padding: 13px 28px;
    border-radius: 8px;
    text-decoration: none;
    margin-top: 15px;
}

.boto:hover {
    background-color: #805e70;
}

.formulari {
    max-width: 650px;
    margin: auto;
}

.formulari label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
    color: #5c4b50;
}

.formulari input,
.formulari select,
.formulari textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #dfcdd3;
    border-radius: 8px;
    box-sizing: border-box;
    font-size: 15px;
    font-family: Arial, sans-serif;
}

.formulari input:focus,
.formulari select:focus,
.formulari textarea:focus {
    outline: none;
    border-color: #a47f91;
}

.formulari textarea {
    resize: vertical;
}

.formulari button {
    display: block;
    width: 100%;
    background-color: #a47f91;
    color: white;
    padding: 14px;
    border: none;
    border-radius: 8px;
    margin-top: 22px;
    font-size: 16px;
    cursor: pointer;
}

.formulari button:hover {
    background-color: #805e70;
}

.missatge-correcte {
    background-color: #edf7ef;
    color: #387a50;
    border: 1px solid #cce8d2;
    padding: 15px;
    border-radius: 8px;
    text-align: center;
    margin: 20px 0;
    font-weight: bold;
}

.missatge-error {
    background-color: #fdf0ee;
    color: #c0392b;
    border: 1px solid #f2d0ca;
    padding: 15px;
    border-radius: 8px;
    text-align: center;
    margin: 20px 0;
    font-weight: bold;
}

@media (max-width: 600px) {
    h1 {
        font-size: 30px;
    }

    .seccio {
        padding: 20px;
    }
}

</style>

<div class="contenidor">

    <h1>Contacta amb nosaltres</h1>

    <p class="introduccio">
        Tens algun dubte? Estem aquí per ajudar-te.
        Escriu-nos i t'atendrem encantats!
    </p>

    <!-- DADES DE CONTACTE -->

    <div class="seccio contacte">

        <h2>Les nostres dades</h2>

        <p>
            <strong>Telèfon:</strong>
            <a href="tel:+376685953">
                +376 685 953
            </a>
        </p>

        <p>
            <strong>Correu:</strong>
            <a href="mailto:njordanl@educand.ad">
                njordanl@educand.ad
            </a>
        </p>

        <p>
            T'esperem! Reserva la teva pròxima cita.
        </p>

        <a href="reserva.php" class="boto">
            Reserva Ara
        </a>

    </div>

    <!-- FORMULARI DE CONTACTE -->

    <div class="seccio">

        <h2>Envia'ns un missatge</h2>

        <?php if ($missatge !== ""): ?>

            <div class="missatge-correcte" role="status">
                <?php echo htmlspecialchars($missatge); ?>
            </div>

        <?php endif; ?>

        <?php if ($error !== ""): ?>

            <div class="missatge-error" role="alert">
                <?php echo htmlspecialchars($error); ?>
            </div>

        <?php endif; ?>

        <p class="introduccio">
            Omple el formulari i posa't en contacte amb nosaltres.
        </p>

        <form action="contacta.php" method="POST" class="formulari">

            <label for="nom">Nom i cognoms</label>

            <input
                type="text"
                id="nom"
                name="nom"
                placeholder="El teu nom complet"
                value="<?php echo htmlspecialchars($nom); ?>"
                maxlength="150"
                required
            >

            <label for="email">Correu electrònic</label>

            <input
                type="email"
                id="email"
                name="email"
                placeholder="El teu correu electrònic"
                value="<?php echo htmlspecialchars($email); ?>"
                maxlength="255"
                required
            >

            <label for="telefon">Telèfon</label>

            <input
                type="tel"
                id="telefon"
                name="telefon"
                placeholder="El teu número de telèfon"
                value="<?php echo htmlspecialchars($telefon); ?>"
                maxlength="25"
            >

            <label for="assumpte">Assumpte</label>

            <select name="assumpte" id="assumpte" required>

                <option value="">Selecciona un assumpte</option>

                <?php
                $opcions = [
                    "Informació",
                    "Perruqueria",
                    "Estètica",
                    "Reserves",
                    "Altres"
                ];

                foreach ($opcions as $opcio):
                ?>

                    <option
                        value="<?php echo htmlspecialchars($opcio); ?>"
                        <?php echo ($assumpte === $opcio) ? "selected" : ""; ?>
                    >
                        <?php echo htmlspecialchars($opcio); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="missatge">Missatge</label>

            <textarea
                id="missatge"
                name="missatge"
                rows="6"
                maxlength="3000"
                placeholder="Escriu aquí el teu missatge..."
                required
            ><?php echo htmlspecialchars($textMissatge); ?></textarea>

            <button type="submit">
                Enviar missatge
            </button>

        </form>

    </div>

</div>

<?php
include 'plantilla/footer.php';
?>
