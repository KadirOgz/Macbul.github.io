<?php
date_default_timezone_set('Europe/Istanbul');
 $host = "localhost";
 $kullanici ="root";
 $parola = "";
 $vt = "uyelik";

 $baglanti = mysqli_connect($host, $kullanici, $parola, $vt);
 mysqli_set_charset($baglanti,"UTF8");




?>