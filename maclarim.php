<?php
include("baglanti.php");
// Eşleştirme motorunu buraya dahil edelim ki sayfa açılınca kontrol etsin
include_once("eslesme_kontrol.php"); 
session_start();

if(!isset($_SESSION["kullanici_id"])){
    header("location:giris.php");
    exit;
}

// Sistemi Tetikle
eslesmeleriCalistir($baglanti);

$kullanici_id = $_SESSION["kullanici_id"];

$tamirSQL = "UPDATE mac_istek i
    JOIN mac_eslesme me ON i.kullanici_id = me.kullanici_id
    JOIN maclar m ON me.mac_id = m.mac_id
    SET i.eslesme_durumu = 1
    WHERE i.kullanici_id = '$kullanici_id'
    AND i.istek_tarih = m.mac_tarih
    AND TIME_FORMAT(i.istek_saat, '%H:%i') = TIME_FORMAT(m.mac_saat, '%H:%i')
    AND i.eslesme_durumu = 0
";

mysqli_query($baglanti, $tamirSQL);

$suanTarihSaat = date('Y-m-d H:i:s'); // Şu anki zaman (Yıl-Ay-Gün Saat:Dakika:Saniye)

// --- SORGULAR ---

// 1. BEKLEYEN İSTEKLERİ ÇEK
// Kural: Tarihi geçmemiş (request time > now) VE Henüz eşleşmemiş
$istekSQL = "SELECT i.*, il.il_adi, ilce.ilce_name as ilce_adi 
    FROM mac_istek i
    JOIN iller il ON i.istek_il_id = il.il_id
    JOIN ilceler ilce ON i.istek_ilce_id = ilce.ilce_id
    WHERE i.kullanici_id = '$kullanici_id' 
    AND i.eslesme_durumu = 0 
    AND i.aktiflik = 1
    AND CONCAT(i.istek_tarih, ' ', i.istek_saat) > '$suanTarihSaat'
    ORDER BY i.istek_tarih ASC";
$istekSonuc = mysqli_query($baglanti, $istekSQL);



// 2. KESİNLEŞMİŞ MAÇLARI ÇEK
// Kural: Tarihi geçmemiş maçlar
// 2. KESİNLEŞMİŞ MAÇLARI ÇEK
// Kural: Tarihi geçmemiş maçlar
$macSQL = "SELECT m.* FROM mac_eslesme me
    JOIN maclar m ON me.mac_id = m.mac_id
    WHERE me.kullanici_id = '$kullanici_id'
    AND CONCAT(m.mac_tarih, ' ', m.mac_saat) > '$suanTarihSaat'
    GROUP BY m.mac_id
    ORDER BY m.mac_tarih ASC";
    $macSonuc = mysqli_query($baglanti, $macSQL);

?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Maçlarım</title>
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
                <a href="profile.php">Profil</a>
                <a href="cikis.php">Çıkış Yap</a>
            </div>
        </div>
    </div>

    <div class="globalMatchContainer">
        
        <div class="requestCon">
            <h3 style="color:white; margin-bottom:20px;">Maç İsteklerim</h3>
            
            <?php if(mysqli_num_rows($istekSonuc) > 0): ?>
                
                <?php while($istek = mysqli_fetch_assoc($istekSonuc)): ?>
                    <div class="requestRow">
                        <span style="font-size:16px;">
                            <?php 
                                // 1. Önce İngilizce formatı al (04 Dec)
                                $ingilizceTarih = date("d M", strtotime($istek['istek_tarih']));
                                
                                // 2. Türkçe Çeviri Tablosu
                                $aylarTR = array(
                                    'Jan' => 'Oca', 'Feb' => 'Şub', 'Mar' => 'Mar', 'Apr' => 'Nis',
                                    'May' => 'May', 'Jun' => 'Haz', 'Jul' => 'Tem', 'Aug' => 'Ağu',
                                    'Sep' => 'Eyl', 'Oct' => 'Eki', 'Nov' => 'Kas', 'Dec' => 'Ara'
                                );
                                
                                // 3. Değiştir ve Yazdır
                                $turkceTarih = strtr($ingilizceTarih, $aylarTR);
                                
                                echo $turkceTarih . " " . 
                                    $istek['il_adi'] . "/" . $istek['ilce_adi'] . " " . 
                                    substr($istek['istek_saat'], 0, 5); 
                            ?>
                        </span>
                        <a href="iptal_et.php?tur=istek&id=<?php echo $istek['mac_istek_id']; ?>">
                            İptal
                        </a>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color:#ccc;">Bekleyen isteğiniz yok.</p>
            <?php endif; ?>

        </div>

        <div class="rightColumn">
            
            <?php if(mysqli_num_rows($macSonuc) > 0): ?>
                <?php while($mac = mysqli_fetch_assoc($macSonuc)): 
                    
                    // MAÇIN OYUNCULARINI ÇEKME (Alt Sorgu)
                    $mID = $mac['mac_id'];
                    $oyuncularSQL = "SELECT k.nickname, k.instagram, me.takim 
                        FROM mac_eslesme me
                        JOIN kullanicilar k ON me.kullanici_id = k.kullanici_id
                        WHERE me.mac_id = '$mID'";
                    $oyuncuSonuc = mysqli_query($baglanti, $oyuncularSQL);
                    
                    $takimA = [];
                    $takimB = [];
                    while($oyuncu = mysqli_fetch_assoc($oyuncuSonuc)){
                        if($oyuncu['takim'] == 'A') $takimA[] = $oyuncu;
                        else $takimB[] = $oyuncu;
                    }

                    // 1 SAAT KURALI KONTROLÜ
                    $macZamani = strtotime($mac['mac_tarih'] . ' ' . $mac['mac_saat']);
                    $suanZaman = time();
                    $kalanSure = $macZamani - $suanZaman;
                    
                    // Eğer 1 saatten (3600 saniye) az kaldıysa iptal edilemez
                    $iptalEdilebilir = ($kalanSure > 3600); 
                ?>

                <div class="matchingCon">
                    

                    <div class="teamCon">
                        <div class="teamACon team">
                            <h4>Team A</h4>
                            <?php foreach($takimA as $p): ?>
                                <span><?php echo $p['nickname']; ?> (@<?php echo $p['instagram']; ?>)</span>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="teamBCon team">
                            <h4>Team B</h4>
                            <?php foreach($takimB as $p): ?>
                                <span><?php echo $p['nickname']; ?> (@<?php echo $p['instagram']; ?>)</span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class = "iptalCon">
                         <span>
                             Tarih: <?php echo date("d.m.Y", strtotime($mac['mac_tarih'])) . " " . substr($mac['mac_saat'], 0, 5); ?>
                             <?php if(!$iptalEdilebilir) echo " (KESİNLEŞTİ)"; ?>
                         </span>
                         
                         <?php if($iptalEdilebilir): ?>
                             <a href="iptal_et.php?tur=mac&id=<?php echo $mac['mac_id']; ?>">
                                <button style="background:red; color:white; border:none; border-radius:4px; cursor:pointer; padding:5px;">İptal</button>
                             </a>
                         <?php else: ?>
                             <button class="iptal-btn-disabled" disabled>İptal (Süre Doldu)</button>
                         <?php endif; ?>
                    </div>

                </div>
                
                <?php endwhile; ?>
            <?php else: ?>
                <div class="matchingCon" style="height:100px; color:white;">
                    Henüz eşleşmiş bir maçınız yok.
                </div>
            <?php endif; ?>

        </div>
    </div>
</body>
</html>