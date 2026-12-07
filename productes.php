<?php
include 'plantilla/header.php'; ?>
<!-- Contingut de productes -->

<?php include 'plantilla/footer.php'; ?>

<!DOCTYPE html>
<html lang="en">
<head>
	<meta charset="UTF-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	
</head>

<style>
h1{
text-align: center;
font-size: 30px;


}
body{
	margin:0;
	padding:0;
	font-family: sans-serif;
	text-align: center;
}	

table{
	
	border-collapse:collapse;
	border: 1px solid black;
	background-color: #f3f3f3;
	font-size: 15px;
}

td {
	padding:0px 10px;
	border: 1px solid black;
	text-align: center;
	background: #f3f3f3;
	font-weight: bold; }

th
{
	padding:1px;
	border: 1px solid black;	 
	}

.center {
  margin-left: auto;
  margin-right: auto;
}

</style>

<meta charset="utf-8">
</head>

<body>
<?php include('./admin/connexio.php');?>

 <center> <br>
        <h1>Llista de Productes</h1> <br></center>
<!--  

      <button id="Geeks4">Left
        <i class="fa fa-arrow-left" ></i>
    </button>
	<button id="Geeks2">Right
        <i class="fa fa-arrow-right" a href="productes2.php"></i>
    </button>
-->
<table class="center">

<tr>

<th>Imatge</th>
<th>Nom</th>
<th>Categoria</th>
<th>ID</th>
<th>Descripcio</th>

</tr>
<?php

$sql="SELECT * FROM productes";
$resultado=mysqli_query($conn,$sql);

while($mostrar=mysqli_fetch_array($resultado))
{
?>
<tr>
	<td><?php echo "<img width='80' height='80' src='./admin/imatges/".$mostrar['imatge']."'>" ?></td>
	<td><?php echo $mostrar['nom'] ?></td>
	<td><?php echo $mostrar['categoria'] ?></td>
	<td><?php echo $mostrar['id'] ?></td>
	<td><?php echo $mostrar['descripcio'] ?></td>
	<td><?php echo "<a href='#".$mostrar['id']."&nom=".$mostrar['nom']."'>Compra ara</a>"?></td>
</tr>

<?php
}
?>

</table>
</body>

</html>