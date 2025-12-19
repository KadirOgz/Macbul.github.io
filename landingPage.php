<?php

$yonlendir = "";
session_start();

if(isset($_SESSION["kullanici_adi"])){
    $yonlendir = "profile.php";
}
else{
    $yonlendir = "kayit.php";
}

?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maç BUl</title>

    <link rel="stylesheet" href="myLanding.css">
</head>
<body>
    <div class="globalNav">
        <div class="navCon">
            <div class="navLogo">
                <img src="images/macBulLogo.png" alt="">
                <p class="navLogoTxt">Maç Bul</p>
            </div>
            <div class="navLink">
                <a href="#">Kurallar</a>
                <a href="kayit.php">Kayıt Ol</a>
                <a href="giris.php">Giriş Yap</a>
            </div>
        </div>
    </div>

    <div class="landingDescCon">
        <div class="landingDesc">
            <p>Şehrinizde Yeni Rakipler Bulun!</p>
            <a href="<?php echo $yonlendir?>">Başla</a>
        </div>
    </div>

</body>
</html>