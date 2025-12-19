<?php
include_once("baglanti.php");

function eslesmeleriCalistir($baglanti) {
    
    $suan = date('Y-m-d H:i:s');
    
    // 1. Grupları Bul
    // (Burada limiti kaldırdık, sadece sayıya bakıyoruz)
    $gruplamaSQL = "SELECT istek_il_id, istek_ilce_id, istek_tarih, istek_saat 
        FROM mac_istek 
        WHERE eslesme_durumu = 0 AND aktiflik = 1
        AND CONCAT(istek_tarih, ' ', istek_saat) > '$suan'
        GROUP BY istek_il_id, istek_ilce_id, istek_tarih, istek_saat 
        HAVING COUNT(*) >= 6";

    $grupSonuc = mysqli_query($baglanti, $gruplamaSQL);

    while($grup = mysqli_fetch_assoc($grupSonuc)){
        
        $il = $grup['istek_il_id'];
        $ilce = $grup['istek_ilce_id'];
        $tarih = $grup['istek_tarih'];
        $saat = $grup['istek_saat'];

        // 2. Havuzdaki TÜM Oyuncuları Çek (Limit 6 DEĞİL, Limit 50 yaptık)
        // Böylece yedekleri de hafızaya alıyoruz.
        $oyuncuSQL = "SELECT m.mac_istek_id, m.kullanici_id, k.boy 
            FROM mac_istek m
            JOIN kullanicilar k ON m.kullanici_id = k.kullanici_id
            WHERE m.istek_il_id = '$il' AND m.istek_ilce_id = '$ilce' 
            AND m.istek_tarih = '$tarih' AND m.istek_saat = '$saat'
            AND m.eslesme_durumu = 0
            AND m.aktiflik = 1
            LIMIT 50"; 
            
        $oyuncuSonuc = mysqli_query($baglanti, $oyuncuSQL);
        
        $havuz = [];
        while($row = mysqli_fetch_assoc($oyuncuSonuc)){
            $havuz[] = $row;
        }

        // --- AKILLI EŞLEŞTİRME DÖNGÜSÜ ---
        // Havuzda en az 6 kişi olduğu sürece denemeye devam et
        $denemeSayisi = 0;
        $maxDeneme = 100; // Sonsuz döngü koruması

        while(count($havuz) >= 6 && $denemeSayisi < $maxDeneme) {
            $denemeSayisi++;

            // İlk 6 kişiyi aday kadro olarak al
            $adayKadro = array_slice($havuz, 0, 6);

            // Aday kadroyu boya göre sırala (Takım kurmak için)
            // $adayKadro'yu bozmamak için geçici bir değişkende sıralayalım
            $siraliKadro = $adayKadro;
            usort($siraliKadro, function($a, $b) {
                return $b['boy'] - $a['boy'];
            });

            // Takımları Kur (Yılan Dağıtımı)
            $takimA = [$siraliKadro[0], $siraliKadro[3], $siraliKadro[4]];
            $takimB = [$siraliKadro[1], $siraliKadro[2], $siraliKadro[5]];

            $boyToplamiA = $takimA[0]['boy'] + $takimA[1]['boy'] + $takimA[2]['boy'];
            $boyToplamiB = $takimB[0]['boy'] + $takimB[1]['boy'] + $takimB[2]['boy'];
            
            $ortA = $boyToplamiA / 3;
            $ortB = $boyToplamiB / 3;
            $fark = abs($ortA - $ortB);

            // --- KARAR ANI ---
            if($fark <= 5) { 
                // EŞLEŞME BAŞARILI!
                
                // 1. Veritabanına Yaz
                $macOlustur = "INSERT INTO maclar (il_id, ilce_id, mac_tarih, mac_saat) VALUES ('$il', '$ilce', '$tarih', '$saat')";
                mysqli_query($baglanti, $macOlustur);
                $yeniMacID = mysqli_insert_id($baglanti);

                // Oyuncuları kaydet
                $tumOyuncular = array_merge($takimA, $takimB);
                foreach($tumOyuncular as $index => $oyuncu){
                    $kID = $oyuncu['kullanici_id'];
                    $istekID = $oyuncu['mac_istek_id'];
                    // İlk 3 kişi A, son 3 kişi B
                    $takimAdi = ($index < 3) ? 'A' : 'B';
                    
                    mysqli_query($baglanti, "INSERT INTO mac_eslesme (mac_id, kullanici_id, takim) VALUES ('$yeniMacID', '$kID', '$takimAdi')");
                    mysqli_query($baglanti, "UPDATE mac_istek SET eslesme_durumu = 1 WHERE mac_istek_id = '$istekID'");
                }

                // 2. Bu 6 kişiyi havuzdan sil (Artık maçları var)
                array_splice($havuz, 0, 6);
                
                // Döngü başa dönsün, belki kalanlardan bir maç daha çıkar?
                continue; 

            } else {
                // EŞLEŞME BAŞARISIZ (BOY FARKI ÇOK)
                
                // Soru: Arkada bekleyen (yedek) var mı?
                if(count($havuz) > 6) {
                    
                    // ALGORTİMA: Ortalamayı bozan kişiyi bul ve sona at.
                    // 1. Grubun boy ortalamasını bul
                    $toplamBoy = 0;
                    foreach($adayKadro as $p) $toplamBoy += $p['boy'];
                    $grupOrtalama = $toplamBoy / 6;

                    // 2. Ortalamadan en uzak olanı bul (Aykırı Değer)
                    $enUzakFark = -1;
                    $enUzakIndex = -1;

                    foreach($adayKadro as $idx => $p){
                        $sapma = abs($p['boy'] - $grupOrtalama);
                        if($sapma > $enUzakFark){
                            $enUzakFark = $sapma;
                            $enUzakIndex = $idx;
                        }
                    }

                    // 3. O kişiyi havuzdan çıkar ve EN SONA ekle
                    $atilanOyuncu = $havuz[$enUzakIndex];
                    unset($havuz[$enUzakIndex]); // Sil
                    $havuz = array_values($havuz); // İndexleri düzelt
                    array_push($havuz, $atilanOyuncu); // Sona ekle

                    // Döngü tekrar çalışacak, bu sefer yeni bir 6'lı denenecek.
                } else {
                    // Arkada yedek yoksa yapacak bir şey yok, döngüyü kır.
                    // Bu grup maalesef eşleşemedi.
                    break;
                }
            }
        } 
    }
}
?>