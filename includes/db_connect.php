<?php
$servername='localhost';$username='root';$password='1234';$dbname='bugbuddy__';
$conn=mysqli_connect($servername,$username,$password,$dbname); if(!$conn) die('DB error: '.mysqli_connect_error());
?>