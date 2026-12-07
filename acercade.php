
<?php
include 'plantilla/header.php';
?>

<style>
    body {
        background-color: #f8f3f0;
        font-family: Arial, sans-serif;
        color: #5c4b50;
    }

    .contenidor {
        max-width: 900px;
        margin: 50px auto;
        padding: 20px;
    }

    h1, h2 {
        color: #8c6878;
        font-family: Georgia, serif;
        text-align: center;
    }

    h1 {
        font-size: 40px;
        margin-bottom: 15px;
    }

    h2 {
        font-size: 27px;
        margin-bottom: 20px;
    }

    .subtitol {
        text-align: center;
        color: #927383;
        font-size: 17px;
        margin-bottom: 40px;
    }

    .seccio {
        background-color: #fffaf8;
        padding: 30px;
        border-radius: 12px;
        margin-bottom: 25px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
    }

    .seccio p {
        font-size: 15px;
        line-height: 1.8;
        text-align: justify;
    }

    .seccio ul {
        line-height: 2;
        font-size: 15px;
    }

    .boto {
        display: block;
        width: fit-content;
        margin: 25px auto 0;
        padding: 13px 30px;
        background-color: #a47f91;
        color: white;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
    }

    .boto:hover {
        background-color: #805e70;
        color: white;
    }

    @media (max-width: 600px) {
        .contenidor {
            margin: 25px auto;
        }

        h1 {
            font-size: 32px;
        }

        .seccio {
            padding: 20px;
        }
    }
</style>

<div class="contenidor">

    <h1>Sobre nosaltres</h1>

    <p class="subtitol">
        Descobreix la nostra història i la nostra passió per la bellesa.
    </p>

    <div class="seccio">

        <h2>Qui som?</h2>

        <p>
            Som una perruqueria situada a Aixovall, amb més de cinc
            anys d'experiència en el món de la bellesa i la cura
            personal.
        </p>

        <p>
            Ens dediquem a oferir serveis de perruqueria de qualitat,
            adaptant-nos als gustos i necessitats de cada client.
            El nostre objectiu és crear un ambient còmode,
            agradable i professional.
        </p>

    </div>

    <div class="seccio">

        <h2>Els nostres professionals</h2>

        <p>
            Comptem amb professionals preparats i amb experiència,
            que treballen cada dia per oferir els millors resultats.
            Ens agrada cuidar cada detall i assessorar els nostres
            clients perquè trobin l'estil que més els agrada.
        </p>

    </div>

    <div class="seccio">

        <h2>Els nostres valors</h2>

        <ul>
            <li>Professionalitat i experiència.</li>
            <li>Tracte proper i personalitzat.</li>
            <li>Qualitat en tots els nostres serveis.</li>
            <li>Atenció a les necessitats de cada client.</li>
            <li>Un ambient còmode i acollidor.</li>
        </ul>

    </div>

    <div class="seccio">

        <h2>Vine a conèixer-nos!</h2>

        <p style="text-align:center;">
            Ens encantaria rebre't i ajudar-te a trobar el teu nou estil.
        </p>

        <a href="reserva.php" class="boto">
            Reserva Ara
        </a>

    </div>

</div>

<?php
include 'plantilla/footer.php';
?>

