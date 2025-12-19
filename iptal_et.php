<?php
ob_start();
session_start();
include("baglanti.php");

date_default_timezone_set('Europe/Istanbul');

if(!isset($_SESSION["kullanici_id"])){
    header("location:giris.php");
    exit;
}

$kullanici_id = $_SESSION["kullanici_id"];
$id = isset($_GET['id']) ? $_GET['id'] : null; 
$tur = isset($_GET['tur']) ? $_GET['tur'] : null;

if(!$id || !$tur) {
    header("Location: maclarim.php");
    exit;
}

// --- SOL TARAFI İPTAL ETME ---
if($tur == "istek") {
    $sql = "UPDATE mac_istek SET aktiflik = 0 WHERE mac_istek_id = '$id' AND kullanici_id = '$kullanici_id'";
    mysqli_query($baglanti, $sql);
} 

// --- SAĞ TARAFI (MAÇI) İPTAL ETME ---
elseif ($tur == "mac") {
    
    // 1. Maç Bilgilerini Çek
    $macSorgu = mysqli_query($baglanti, "SELECT * FROM maclar WHERE mac_id = '$id'");
    
    if(mysqli_num_rows($macSorgu) > 0){
        
        $macBilgi = mysqli_fetch_assoc($macSorgu);
        $hedefTarih = $macBilgi['mac_tarih']; 
        // SAATİ ALMIYORUZ! Saat formatı yüzünden hata çıkıyor. Sadece tarih yeterli.

        // 2. Süre Kontrolü (Yine de saati hesaplama için kullanıyoruz)
        $tamZaman = $macBilgi['mac_tarih'] . ' ' . $macBilgi['mac_saat'];
        $macZamani = strtotime($tamZaman);
        
        if(($macZamani - time()) < 3600) {
            echo "<script>alert('Maça 1 saatten az kaldığı için iptal edilemez!'); window.location.href='maclarim.php';</script>";
            exit;
        }

        // 3. OYUNCULARI BUL VE DURUMLARINI GÜNCELLE
        $oyuncularSQL = "SELECT kullanici_id FROM mac_eslesme WHERE mac_id = '$id'";
        $oyuncularSonuc = mysqli_query($baglanti, $oyuncularSQL);

        while($oyuncu = mysqli_fetch_assoc($oyuncularSonuc)){
            $oID = $oyuncu['kullanici_id'];
            
            // --- KRİTİK DEĞİŞİKLİK BURADA ---
            // Saat kontrolünü (istek_saat = ...) kaldırdık!
            // Sadece Kullanıcı ID, Tarih ve "Eşleşmiş Olması (eslesme_durumu=1)" yeterli.
            
            if($oID == $kullanici_id){
                // SEN (İPTAL EDEN): İsteği öldür (Aktiflik=0)
                $sqlSen = "UPDATE mac_istek 
                           SET aktiflik = 0, eslesme_durumu = 0 
                           WHERE kullanici_id = '$oID' 
                           AND istek_tarih = '$hedefTarih' 
                           AND eslesme_durumu = 1"; // Sadece eşleşmiş olanı bul
                mysqli_query($baglanti, $sqlSen);
            } else {
                // DİĞERLERİ: Havuza at (Durum=0)
                $sqlDiger = "UPDATE mac_istek 
                             SET eslesme_durumu = 0 
                             WHERE kullanici_id = '$oID' 
                             AND istek_tarih = '$hedefTarih' 
                             AND eslesme_durumu = 1"; // Sadece eşleşmiş olanı bul
                mysqli_query($baglanti, $sqlDiger);
            }
        }

        // 4. Maçı Sil
        mysqli_query($baglanti, "DELETE FROM mac_eslesme WHERE mac_id = '$id'");
        mysqli_query($baglanti, "DELETE FROM maclar WHERE mac_id = '$id'");
    }
}

ob_end_flush();
header("Location: maclarim.php");
exit;
?>