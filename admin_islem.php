<?php
ob_start();
session_start();
include("baglanti.php");
date_default_timezone_set('Europe/Istanbul');

// Güvenlik
if(!isset($_SESSION["kullanici_id"]) || $_SESSION["rol"] != 1){
    header("Location: giris.php");
    exit;
}

$islem = isset($_GET['islem']) ? $_GET['islem'] : '';

// --- İL YÖNETİMİ ---
if(isset($_POST['il_ekle'])){
    $il_adi = mb_strtoupper($_POST['il_adi'], 'UTF-8');
    mysqli_query($baglanti, "INSERT INTO iller (il_adi) VALUES ('$il_adi')");
    header("Location: admin.php?sayfa=iller");
}

if($islem == 'il_sil'){
    $id = $_GET['id'];
    // DİKKAT: İli silersen, ona bağlı ilçeler ve maçlar da silinmeli veya hata verir.
    // Veritabanı ayarına göre (CASCADE) otomatik silinebilir veya burada hata alırsın.
    mysqli_query($baglanti, "DELETE FROM iller WHERE il_id = '$id'");
    header("Location: admin.php?sayfa=iller");
}

// --- İLÇE YÖNETİMİ ---
if(isset($_POST['ilce_ekle'])){
    $il_id = $_POST['il_id'];
    $ilce_adi = mb_strtoupper($_POST['ilce_adi'], 'UTF-8');
    mysqli_query($baglanti, "INSERT INTO ilceler (il_id, ilce_name) VALUES ('$il_id', '$ilce_adi')");
    header("Location: admin.php?sayfa=iller");
}

if($islem == 'ilce_sil'){
    $id = $_GET['id'];
    mysqli_query($baglanti, "DELETE FROM ilceler WHERE ilce_id = '$id'");
    header("Location: admin.php?sayfa=iller");
}

// --- İSTEK YÖNETİMİ ---
if($islem == 'istek_iptal'){
    $id = $_GET['id'];
    mysqli_query($baglanti, "UPDATE mac_istek SET aktiflik = 0 WHERE mac_istek_id = '$id'");
    header("Location: admin.php?sayfa=istekler");
}

// --- MAÇ YÖNETİMİ ---
if($islem == 'mac_iptal'){
    $mac_id = $_GET['id'];
    
    // Maç Bilgileri
    $macBilgi = mysqli_fetch_assoc(mysqli_query($baglanti, "SELECT * FROM maclar WHERE mac_id = '$mac_id'"));
    $tarih = $macBilgi['mac_tarih'];
    
    // Oyuncuları Bul ve İsteklerini Kapat
    $oyuncular = mysqli_query($baglanti, "SELECT kullanici_id FROM mac_eslesme WHERE mac_id = '$mac_id'");
    while($oy = mysqli_fetch_assoc($oyuncular)){
        $uid = $oy['kullanici_id'];
        // Admin iptal ettiği için direkt pasife çekiyoruz
        $sql = "UPDATE mac_istek SET eslesme_durumu=0, aktiflik=0 
                WHERE kullanici_id='$uid' AND istek_tarih='$tarih' AND eslesme_durumu=1";
        mysqli_query($baglanti, $sql);
    }

    if($islem == 'admin_yap'){
    $uid = $_GET['id'];
    mysqli_query($baglanti, "UPDATE kullanicilar SET rol = 1 WHERE kullanici_id = '$uid'");
    header("Location: admin.php?sayfa=kullanicilar");
    }

    // --- YENİ EKLENEN: YÖNETİCİLİĞİ GERİ AL (ÜYE YAP) ---
    // (Bunu da ekleyelim ki yanlışlıkla admin yaparsan geri alabilesin)
    if($islem == 'admin_al'){
        $uid = $_GET['id'];
        mysqli_query($baglanti, "UPDATE kullanicilar SET rol = 0 WHERE kullanici_id = '$uid'");
        header("Location: admin.php?sayfa=kullanicilar");
    }

    // Silme
    mysqli_query($baglanti, "DELETE FROM mac_eslesme WHERE mac_id = '$mac_id'");
    mysqli_query($baglanti, "DELETE FROM maclar WHERE mac_id = '$mac_id'");
    
    header("Location: admin.php?sayfa=maclar");
}

// --- KULLANICI YÖNETİMİ ---
if($islem == 'kullanici_sil'){
    $uid = $_GET['id'];
    mysqli_query($baglanti, "DELETE FROM kullanicilar WHERE kullanici_id = '$uid'");
    header("Location: admin.php?sayfa=kullanicilar");
}
?>