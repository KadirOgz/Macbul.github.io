<?php
include("baglanti.php");
session_start();

// 1. AYARLAR
date_default_timezone_set('Europe/Istanbul'); // Saat kesinlikle Türkiye
setlocale(LC_TIME, 'tr_TR.UTF-8', 'tr_TR', 'turkish'); // Türkçe Tarihler için

// 2. GÜVENLİK
if(!isset($_SESSION["kullanici_adi"])){
    header("location:giris.php");
    exit;
}

// 3. MESAJ KONTROLÜ
$bildirimMsg = "";
$bildirimTuru = "";
if (isset($_SESSION['gecici_mesaj'])) {
    $bildirimMsg = $_SESSION['gecici_mesaj'];
    $bildirimTuru = $_SESSION['gecici_tur'];
    unset($_SESSION['gecici_mesaj']);
    unset($_SESSION['gecici_tur']);
}

// 4. KULLANICI BİLGİLERİ
$kullaniciAdi = $_SESSION["kullanici_adi"];
$kullanici_id = $_SESSION["kullanici_id"];
$nickname     = isset($_SESSION["nickname"]) ? $_SESSION["nickname"] : "Bilinmiyor";
$instagram    = isset($_SESSION["instagram"]) ? $_SESSION["instagram"] : "Bilinmiyor";
$myBoy        = isset($_SESSION["myBoy"]) ? $_SESSION["myBoy"] : "Bilinmiyor";

$suanSQL = date('Y-m-d H:i:s');
$birSaatSonra = date('Y-m-d H:i:s', strtotime('+1 hour'));

// 1. BAŞARILI EŞLEŞME (Kesinleşmiş Maçlar)
// Mantık: Eşleşme tablosunda var OLAN VE (Tarihi geçmiş VEYA Tarihine 1 saatten az kalmış) maçlar.
// Bu maçlar artık iptal edilemez, "Cepte" sayılır.
$sqlBasarili = "SELECT COUNT(*) as sayi FROM mac_eslesme me 
                JOIN maclar m ON me.mac_id = m.mac_id 
                WHERE me.kullanici_id = '$kullanici_id' 
                AND CONCAT(m.mac_tarih, ' ', m.mac_saat) <= '$birSaatSonra'";
$resBasarili = mysqli_query($baglanti, $sqlBasarili);
$countBasarili = mysqli_fetch_assoc($resBasarili)['sayi'];

// 2. MAÇ TALEPLERİ (Henüz Eşleşmemiş)
// Mantık: İstek tablosunda aktif, eşleşmemiş ve tarihi henüz geçmemiş istekler.
$sqlTalep = "SELECT COUNT(*) as sayi FROM mac_istek 
             WHERE kullanici_id = '$kullanici_id' 
             AND eslesme_durumu = 0 
             AND aktiflik = 1
             AND CONCAT(istek_tarih, ' ', istek_saat) > '$suanSQL'";
$resTalep = mysqli_query($baglanti, $sqlTalep);
$countTalep = mysqli_fetch_assoc($resTalep)['sayi'];

// 3. BEKLEYEN EŞLEŞME (İptal Edilebilir Maçlar)
// Mantık: Eşleşmiş AMA maça 1 saatten fazla var. Yani henüz "Başarılı/Kesinleşmiş" değil, kullanıcı vazgeçebilir.
$sqlBekleyen = "SELECT COUNT(*) as sayi FROM mac_eslesme me 
                JOIN maclar m ON me.mac_id = m.mac_id 
                WHERE me.kullanici_id = '$kullanici_id' 
                AND CONCAT(m.mac_tarih, ' ', m.mac_saat) > '$birSaatSonra'";
$resBekleyen = mysqli_query($baglanti, $sqlBekleyen);
$countBekleyen = mysqli_fetch_assoc($resBekleyen)['sayi'];




// =======================================================================
// 5. TARİH VE SAAT HESAPLAMA MOTORU (PHP TARAFINDA) - EN SAĞLAM YÖNTEM
// =======================================================================
$suan = new DateTime(); // Şu an
$bitis = clone $suan;
$bitis->modify('+48 hours'); // Bitiş zamanı

// Verileri toplayacağımız diziler
$tarihListesi = []; // Dropdown için tarihler
$saatVerileri = []; // JS'e göndereceğimiz saatler

// 48 Saatlik döngü kuruyoruz (Saat saat ilerle)
$donguZamani = clone $suan;
$donguZamani->modify('+1 hour'); // Bir sonraki saatten başla (Örn: 14:20 ise 15:00'dan başla)
$donguZamani->setTime($donguZamani->format('H'), 0, 0); // Dakikayı sıfırla

while($donguZamani <= $bitis){
    
    // Veritabanı formatı (2025-12-04)
    $dbTarih = $donguZamani->format('Y-m-d');
    
    // Görünen Format (04 Ara 2025) - Manuel Türkçe Çeviri (Garanti olsun diye)
    $gun = $donguZamani->format('d');
    $yil = $donguZamani->format('Y');
    $ayIng = $donguZamani->format('M');
    $aylarTR = ['Jan'=>'Oca','Feb'=>'Şub','Mar'=>'Mar','Apr'=>'Nis','May'=>'May','Jun'=>'Haz','Jul'=>'Tem','Aug'=>'Ağu','Sep'=>'Eyl','Oct'=>'Eki','Nov'=>'Kas','Dec'=>'Ara'];
    $gorunenTarih = $gun . ' ' . $aylarTR[$ayIng] . ' ' . $yil;

    // Tarih Listesine Ekle (Tekrarsız)
    if(!isset($tarihListesi[$dbTarih])){
        $tarihListesi[$dbTarih] = $gorunenTarih;
        $saatVerileri[$dbTarih] = []; // Bu tarih için boş saat dizisi aç
    }

    // O tarihin altına saati ekle (19:00)
    $saatFormat = $donguZamani->format('H:i');
    $saatVerileri[$dbTarih][] = $saatFormat;

    $donguZamani->modify('+1 hour'); // 1 saat ileri git
}

// PHP Dizisini JavaScript JSON formatına çevir (JS bunu okuyacak)
$jsonSaatler = json_encode($saatVerileri);
// =======================================================================


// 6. FORM GÖNDERME İŞLEMİ
if(isset($_POST["randevuBtn"])){
    $il = $_POST["il"];
    $ilce = $_POST["ilce"];
    $macTarihi = $_POST["macTarihi"];
    $macSaati = $_POST["macSaati"];
    
    if(empty($il)||empty($ilce)||empty($macTarihi)||empty($macSaati)){
        $bildirimMsg = "Lütfen Tüm Alanları Doldurun";
        $bildirimTuru = "error";
    }
    else{
        // Aynı Saat Kontrolü
        $check = mysqli_query($baglanti, "SELECT * FROM mac_istek WHERE kullanici_id='$kullanici_id' AND istek_tarih='$macTarihi' AND istek_saat='$macSaati' AND aktiflik=1");
        if(mysqli_num_rows($check) > 0){
            $bildirimTuru = "error"; $bildirimMsg = "Bu saatte zaten randevunuz var.";
        } else {
            // Limit Kontrolü
            $limitCheck = mysqli_query($baglanti, "SELECT COUNT(*) as sayi FROM mac_istek WHERE kullanici_id='$kullanici_id' AND istek_tarih='$macTarihi' AND aktiflik=1");
            $limitData = mysqli_fetch_assoc($limitCheck);
            
            if($limitData['sayi'] >= 2){
                $bildirimTuru = "error"; $bildirimMsg = "Günlük maç limitine (2) ulaştınız.";
            } else {
                // Kayıt
                $ekle = "INSERT INTO mac_istek(kullanici_id, istek_il_id, istek_ilce_id, istek_tarih, istek_saat) VALUES ('$kullanici_id','$il','$ilce','$macTarihi','$macSaati')";
                if(mysqli_query($baglanti, $ekle)){
                    $_SESSION['gecici_mesaj'] = "Maç isteğiniz oluşturuldu.";
                    $_SESSION['gecici_tur'] = "success";
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit;
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Profil</title>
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
                <a href="maclarim.php">Maçlarım</a>
                <a href="cikis.php">Çıkış Yap</a>
            </div>
        </div>
    </div>

    <div class = "fixGlbCon">
        <div class = "statsCon">
            <p class="basarili">Başarılı Eşleşme : <?php echo $countBasarili; ?></p>
            
            <p class="talep">Maç Talepleri : <?php echo $countTalep; ?></p>
            
            <p class="bekleyen">Bekleyen Eşleşme : <?php echo $countBekleyen; ?></p>
        </div>
        <div class = "fixRanCon">
            <div class="profileCardCon">
                <div class="profileCard">
                    <p>Adınız : <?php echo $nickname; ?></p>
                    <p>Instagram : <?php echo $instagram; ?></p>
                    <p>Boyunuz : <?php echo $myBoy; ?></p>
                </div>
            </div>

            <div class="globalRanCon">
                <div class="ranForm">
                    <form action="" method="POST" class="ranForm">
                        <h2 style="color: white; margin-bottom: 10px;">Maç Ayarla</h2>

                        <select name="il" class="ranInput" id="ilSec" onchange="getMyIlce()">
                            <option value="" disabled selected>İl Seçiniz</option>
                            <?php
                                $ilSorgu = mysqli_query($baglanti, "SELECT * FROM iller ORDER BY il_adi ASC");
                                while($row = mysqli_fetch_assoc($ilSorgu)){
                                    echo '<option value="'.$row['il_id'].'">'.$row['il_adi'].'</option>';
                                }
                            ?>
                        </select>

                        <select name="ilce" class="ranInput" id="ilceSec">
                            <option value="" disabled selected>Önce İl Seçiniz</option>
                        </select>

                        <select name="macTarihi" id="tarihSelect" class="ranInput" onchange="saatleriGuncelle()">
                            <?php 
                                foreach($tarihListesi as $value => $gorunen){
                                    echo '<option value="'.$value.'">'.$gorunen.'</option>';
                                }
                            ?>
                        </select>

                        <select name="macSaati" id="saatSelect" class="ranInput">
                            </select>

                        <button type="submit" name="randevuBtn" class="ranBtn">Randevu Oluştur</button>
                    </form>
                </div>
            </div>
        </div>
        
    </div>

    <div id="toast" class="notification <?php echo $bildirimTuru; ?>">
        <?php echo $bildirimMsg; ?>
    </div>

    <script>
        // 1. PHP'den Gelen Hazır Saat Verisi (JSON)
        var uygunSaatler = <?php echo $jsonSaatler; ?>;

        // 2. Sayfa Yüklenince ve Tarih Değişince Çalışan Fonksiyon
        function saatleriGuncelle() {
            var tarihKutusu = document.getElementById("tarihSelect");
            var saatKutusu = document.getElementById("saatSelect");
            
            // Seçilen tarihi al (Örn: 2025-12-04)
            var secilenTarih = tarihKutusu.value;
            
            // O tarihe ait saatleri JSON listesinden bul
            var saatListesi = uygunSaatler[secilenTarih];
            

            // Saat kutusunu temizle
            saatKutusu.innerHTML = "";

            if(saatListesi && saatListesi.length > 0){
                // Saatleri döngüyle ekle
                for(var i = 0; i < saatListesi.length; i++){
                    var option = document.createElement("option");
                    option.value = saatListesi[i];
                    option.text = saatListesi[i];
                    saatKutusu.appendChild(option);
                    
                }
            } else {
                // Eğer o gün için saat kalmadıysa (Günün sonuysa)
                var option = document.createElement("option");
                option.text = "Uygun saat kalmadı";
                saatKutusu.appendChild(option);
            }
    
        }

        // 3. İl/İlçe Fonksiyonu (Eski kodun aynısı)
        function getMyIlce(){
            var ilSelect = document.getElementById("ilSec");
            var formData = new FormData();
            formData.append('il_id', ilSelect.value);
            fetch('get_ilce.php',{method:'POST', body:formData})
            .then(r => r.text())
            .then(d => { document.getElementById("ilceSec").innerHTML = d; });
        }

        // 4. Bildirim Göster/Gizle
        <?php if(!empty($bildirimMsg)): ?>
            var t = document.getElementById("toast");
            t.classList.add("show");
            setTimeout(function(){ t.classList.remove("show"); }, 8000);
        <?php endif; ?>

        // Sayfa açılınca saatleri bir kere çalıştır (İlk günün saatleri gelsin)
        document.addEventListener('DOMContentLoaded', function() {
            saatleriGuncelle();
        });
    </script>

</body>
</html>