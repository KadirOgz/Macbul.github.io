<?php

include("baglanti.php");

$bildirimMsg = "";
$bildirimTuru = "";

if(isset($_POST["giris"])){

    $name = $_POST["kullaniciadi"];
    $rawPassword = $_POST["sifre"];


    if(empty($name) || empty($rawPassword)){
        $bildirimTuru = "error";
        $bildirimMsg = "Lütfen tüm alanları doldurun.";
    }


    else {
        
        $secim = "SELECT * FROM kullanicilar WHERE kullanici_adi = '$name'";
        $calistir = mysqli_query($baglanti, $secim);
        $kayitSayi = mysqli_num_rows($calistir);

        if($kayitSayi > 0){
            $ilgiliKayit = mysqli_fetch_assoc($calistir);
            $hashliPassword = $ilgiliKayit["parola"];

            if(password_verify($rawPassword,$hashliPassword)){
                $bildirimTuru = "success";
                $bildirimMsg = "Giriş Başarılı.";
                session_start();
                $_SESSION["kullanici_adi"] = $ilgiliKayit["kullanici_adi"];
                $_SESSION["instagram"] = $ilgiliKayit["instagram"];
                $_SESSION["myBoy"] = $ilgiliKayit["boy"];
                $_SESSION["nickname"] = $ilgiliKayit["nickname"];
                $_SESSION["kullanici_id"] = $ilgiliKayit["kullanici_id"];
                $_SESSION["rol"] = $ilgiliKayit["rol"];

                if($_SESSION["rol"] == 1){
                    header("Location: admin.php");
                } else {
                    header("Location: profile.php");
                }
                exit;            

                
            }
            else{
                $bildirimTuru = "error";
                $bildirimMsg = "Şifre Yanlış";
            }

        }
        else{
            $bildirimTuru = "error";
            $bildirimMsg = "Kullanıcı Adı veya Şifre yanlış";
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
    <title>Giriş Yap</title>
    <link rel="stylesheet" href="myStyle.css">
    

</head>
<body>
    
    <div class="formContainer">
        <div class="cards girisCard">
            <form class="myForms" action="giris.php" method="POST">
                
                <div class="myForm">
                    <label for="kullaniciAdi">Kullanıcı Adı</label>
                    <input type="text" name="kullaniciadi">
                </div>
                
                <div class="myForm">
                    <label>Şifre</label>
                    <input type="password" name="sifre">
                </div>
                
                
                <button class="myForm" name="giris">Giriş Yap</button>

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
                    window.location.href = "profile.php";
                }, 2000);

            <?php endif; ?>

        <?php endif; ?>
    </script>

</body>
</html>