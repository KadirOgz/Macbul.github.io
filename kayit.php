<?php

include("baglanti.php");

$bildirimMsg = "";
$bildirimTuru = "";

if(isset($_POST["kaydet"])){

    $name = $_POST["kullaniciadi"];
    $email = $_POST["eposta"];
    $nickname = $_POST["takmaAd"];
    $insta = $_POST["instagramAdres"];
    $myBoy = $_POST["myBoy"];
    $rawPassword = $_POST["sifre"];      
    $rawPasswordAgain = $_POST["sifreAgain"]; 


    $kullaniciKontrolSQL = "SELECT kullanici_adi FROM kullanicilar WHERE kullanici_adi = '$name'";
    $kullaniciKontrolSonuc = mysqli_query($baglanti, $kullaniciKontrolSQL);



    if(empty($name) || empty($nickname) || empty($email) || empty($insta) || empty($rawPassword) || empty($rawPasswordAgain) || empty($myBoy)){
        $bildirimTuru = "error";
        $bildirimMsg = "Lütfen tüm alanları doldurun.";
    }

    elseif(mysqli_num_rows($kullaniciKontrolSonuc) > 0){
        $bildirimTuru = "error";
        $bildirimMsg = "Bu kullanıcı adı zaten alınmış. Başka bir tane deneyin.";
    }

    elseif(strlen($name)<5){
        $bildirimTuru = "error";
        $bildirimMsg = "Kullanıcı adınız 5 karakterden uzun olmalıdır.";
    }

    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $bildirimTuru = "error";
        $bildirimMsg = "Böyle bir E-Posta adresi bulunamadı.";
    }

    elseif($rawPassword != $rawPasswordAgain){
        $bildirimTuru = "error";
        $bildirimMsg = "Girdiğiniz şifreler birbiriyle uyuşmuyor.";
    }

  
    else {
        
        $password = password_hash($rawPassword, PASSWORD_DEFAULT);

        $ekle = "INSERT INTO kullanicilar(kullanici_adi, email, nickname, instagram, parola, boy) VALUES ('$name','$email','$nickname','$insta','$password','$myBoy')";
        $calistirEkle = mysqli_query($baglanti, $ekle);

        if ($calistirEkle) {
            $bildirimTuru = "success";
            $bildirimMsg = "Aramıza hoşgeldin, kayıt başarılı!";
            
        } else {
            $bildirimTuru = "error";
            $bildirimMsg = "Veritabanı hatası oluştu.";
        }
    }
    
    
    mysqli_close($baglanti);
    }
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kayıt Ol</title>
    <link rel="stylesheet" href="myStyle.css">
    

</head>
<body>
    
    <div class="formContainer">
        <div class="cards">
            <form class="myForms" action="kayit.php" method="POST">
                
                <div class="myForm">
                    <label for="kullaniciAdi">Kullanıcı Adı</label>
                    <input type="text" name="kullaniciadi">
                </div>
                <div class="myForm">
                    <label>E-Posta</label>
                    <input type="text" name="eposta">
                </div>
                <div class="myForm">
                    <label>Takma Ad</label>
                    <input type="text" name="takmaAd">
                </div>
                <div class="myForm">
                    <label>Instagram Adresi</label>
                    <input type="text" name="instagramAdres">
                </div>
                
                <div class="myForm">
                    <label>Şifre</label>
                    <input type="password" name="sifre">
                </div>
                <div class="myForm">
                    <label>Şifre Tekrar</label>
                    <input type="password" name="sifreAgain">
                </div>
                <div class="myForm">
                    <label>Boyunuz(cm)</label>
                    <input type="number" name="myBoy">
                </div>
                
                <button class="myForm" name="kaydet">Kayıt Ol</button>

            </form>     
        </div>
    </div>

    <div id="toast" class="notification <?php echo $bildirimTuru; ?>">
        <?php echo $bildirimMsg; ?>
    </div>

    <script>
        
        <?php if (!empty($bildirimMsg)): ?>
            
            
            var toastElement = document.getElementById("toast");
            
            
            toastElement.classList.add("show");

            
            setTimeout(function(){ 
                toastElement.classList.remove("show"); 
            }, 8000);

             <?php if ($bildirimTuru == "success"): ?>
                
                setTimeout(function(){
                    window.location.href = "giris.php";
                }, 2000);

            <?php endif; ?>

        <?php endif; ?>
    </script>

</body>
</html>