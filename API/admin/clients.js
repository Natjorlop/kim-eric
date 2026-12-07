fetch('../api/clients.php')
  .then(resposta => resposta.json())
  .then(dades => {
    console.log(dades);
  });

const formulari = document.getElementById('formulari');

formulari.addEventListener('submit', function (event) {
  event.preventDefault();

  const nom = document.getElementById('nom').value;
  const ubicacio = document.getElementById('ubicacio').value; // valor del usuari !
  const aforament_operatiu =
    document.getElementById('aforament_operatiu').value;
  const id_sala = document.getElementById('id_sala').value;

  console.log(nom, ubicacio, aforament_operatiu, id_sala);
});
