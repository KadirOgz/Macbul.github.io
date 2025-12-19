<?php
include("baglanti.php");
session_start();
date_default_timezone_set('Europe/Istanbul');

// GÜVENLİK KONTROLÜ
// Sadece rol = 1 (Admin) olanlar girebilir.
if(!isset($_SESSION["kullanici_id"]) || !isset($_SESSION["rol"]) || $_SESSION["rol"] != 1){
    header("Location: profile.php");
    exit;
}

$sayfa = isset($_GET['sayfa']) ? $_GET['sayfa'] : 'iller';
$suan = date('Y-m-d H:i:s');
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Admin Paneli</title>
    <link rel="stylesheet" href="admin.css">
    <script>
        // İlçe Getirme (AJAX) - Filtreler ve Ekleme için
        function getIlce(ilSelectId, ilceSelectId){
            var ilID = document.getElementById(ilSelectId).value;
            var formData = new FormData();
            formData.append('il_id', ilID);
            fetch('get_ilce.php', {method:'POST', body:formData})
            .then(r => r.text())
            .then(d => { document.getElementById(ilceSelectId).innerHTML = d; });
        }
        
        // Detay Aç/Kapa (Maçlardaki Oyuncuları Görmek İçin)
        function toggleDetay(id) {
            var el = document.getElementById('detay-'+id);
            el.style.display = (el.style.display === 'table-row') ? 'none' : 'table-row';
        }

        // Anlık Liste Arama (İl/İlçe Yönetimi İçin JS Arama)
        function listeAra(inputID, listClass) {
            var input = document.getElementById(inputID);
            var filter = input.value.toUpperCase();
            var listItems = document.getElementsByClassName(listClass);

            for (var i = 0; i < listItems.length; i++) {
                var span = listItems[i].getElementsByTagName("span")[0];
                var txtValue = span.textContent || span.innerText;
                if (txtValue.toUpperCase().indexOf(filter) > -1) {
                    listItems[i].style.display = "";
                } else {
                    listItems[i].style.display = "none";
                }
            }
        }
    </script>
    <style>
        /* EKSTRA CSS: Listeler ve Arama Kutuları İçin */
        .list-container { display: flex; gap: 20px; margin-top: 30px; }
        .list-box { flex: 1; background: #2c3e50; padding: 15px; border-radius: 8px; max-height: 400px; overflow-y: auto; }
        .list-item { display: flex; justify-content: space-between; padding: 8px; border-bottom: 1px solid #34495e; }
        .btn-mini-sil { background: #e74c3c; color: white; padding: 2px 8px; border-radius: 4px; text-decoration: none; font-size: 12px; }
        h3 { color: #ff7316; border-bottom: 2px solid #ff7316; padding-bottom: 5px; }
        
        .search-input { width: 95%; padding: 8px; margin-bottom: 10px; border-radius: 4px; border: 1px solid #ccc; background: #ecf0f1; color: #333;}
        .filter-row { display: flex; gap: 10px; background: #22303f; padding: 15px; border-radius: 8px; align-items: center; margin-bottom: 20px; flex-wrap: wrap;}
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>YÖNETİM</h2>
        <a href="?sayfa=iller" class="<?php echo $sayfa=='iller'?'active':''; ?>">İl / İlçe Yönetimi</a>
        <a href="?sayfa=istekler" class="<?php echo $sayfa=='istekler'?'active':''; ?>">Maç İstekleri</a>
        <a href="?sayfa=maclar" class="<?php echo $sayfa=='maclar'?'active':''; ?>">Eşleşmiş Maçlar</a>
        <a href="?sayfa=kullanicilar" class="<?php echo $sayfa=='kullanicilar'?'active':''; ?>">Kullanıcılar</a>
        <a href="cikis.php" class="cikis">Çıkış Yap</a>
    </div>

    <div class="content">
        
        <?php 
        // =================================================================
        // 1. İL VE İLÇE YÖNETİMİ (Ekleme, Silme ve Arama)
        // =================================================================
        if($sayfa == 'iller'): ?>
            <h1>İl ve İlçe Yönetimi</h1>
            
            <div style="display:flex; gap:20px;">
                <form action="admin_islem.php" method="POST" class="admin-form" style="flex:1;">
                    <h3>Yeni İl Ekle</h3>
                    <input type="text" name="il_adi" placeholder="İl Adı" required style="width:60%">
                    <button type="submit" name="il_ekle" class="btn-ekle">Ekle</button>
                </form>

                <form action="admin_islem.php" method="POST" class="admin-form" style="flex:1;">
                    <h3>Yeni İlçe Ekle</h3>
                    <select name="il_id" required>
                        <option value="">İl Seçiniz</option>
                        <?php 
                            $iller = mysqli_query($baglanti, "SELECT * FROM iller ORDER BY il_adi ASC");
                            while($il = mysqli_fetch_assoc($iller)){
                                echo '<option value="'.$il['il_id'].'">'.$il['il_adi'].'</option>';
                            }
                        ?>
                    </select>
                    <input type="text" name="ilce_adi" placeholder="İlçe Adı" required>
                    <button type="submit" name="ilce_ekle" class="btn-ekle">Ekle</button>
                </form>
            </div>

            <div class="list-container">
                <div class="list-box">
                    <h3>Mevcut İller</h3>
                    <input type="text" id="ilAra" class="search-input" onkeyup="listeAra('ilAra', 'il-item')" placeholder="İl Ara...">
                    
                    <div id="ilListesi">
                        <?php 
                            mysqli_data_seek($iller, 0); // Pointer başa
                            while($il = mysqli_fetch_assoc($iller)): 
                        ?>
                        <div class="list-item il-item">
                            <span><?php echo $il['il_adi']; ?></span>
                            <a href="admin_islem.php?islem=il_sil&id=<?php echo $il['il_id']; ?>" class="btn-mini-sil" onclick="return confirm('Bu ili silmek istediğine emin misin?')">Sil</a>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>

                <div class="list-box">
                    <h3>Mevcut İlçeler</h3>
                    <input type="text" id="ilceAra" class="search-input" onkeyup="listeAra('ilceAra', 'ilce-item')" placeholder="İlçe veya Şehir Ara...">
                    
                    <div id="ilceListesi">
                        <?php 
                            $ilceler = mysqli_query($baglanti, "SELECT ilce.*, il.il_adi FROM ilceler ilce JOIN iller il ON ilce.il_id = il.il_id ORDER BY il.il_adi, ilce.ilce_name ASC");
                            while($ilce = mysqli_fetch_assoc($ilceler)): 
                        ?>
                        <div class="list-item ilce-item">
                            <span><?php echo $ilce['il_adi'] . " - " . $ilce['ilce_name']; ?></span>
                            <a href="admin_islem.php?islem=ilce_sil&id=<?php echo $ilce['ilce_id']; ?>" class="btn-mini-sil" onclick="return confirm('Silinsin mi?')">Sil</a>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>


        <?php 
        // =================================================================
        // 2. MAÇ İSTEKLERİ (Aktif/Geçmiş ve Filtreleme)
        // =================================================================
        elseif($sayfa == 'istekler'): 
            
            // Filtre Değerlerini Al
            $f_il = isset($_GET['il']) ? $_GET['il'] : '';
            $f_ilce = isset($_GET['ilce']) ? $_GET['ilce'] : '';
            $f_saat = isset($_GET['saat']) ? $_GET['saat'] : '';

            // SQL Oluşturma
            $whereClause = " WHERE i.eslesme_durumu = 0 AND i.aktiflik = 1 ";
            
            if(!empty($f_il)) $whereClause .= " AND i.istek_il_id = '$f_il'";
            if(!empty($f_ilce)) $whereClause .= " AND i.istek_ilce_id = '$f_ilce'";
            if(!empty($f_saat)) $whereClause .= " AND i.istek_saat LIKE '$f_saat%'";

            $baseSQL = "SELECT i.*, k.nickname, il.il_adi, ilce.ilce_name 
                        FROM mac_istek i
                        JOIN kullanicilar k ON i.kullanici_id = k.kullanici_id
                        JOIN iller il ON i.istek_il_id = il.il_id
                        JOIN ilceler ilce ON i.istek_ilce_id = ilce.ilce_id
                        $whereClause";

            // Aktifler
            $aktifSQL = $baseSQL . " AND CONCAT(i.istek_tarih, ' ', i.istek_saat) > '$suan' ORDER BY i.istek_tarih ASC";
            $aktifSonuc = mysqli_query($baglanti, $aktifSQL);

            // Geçmişler
            $gecmisSQL = $baseSQL . " AND CONCAT(i.istek_tarih, ' ', i.istek_saat) <= '$suan' ORDER BY i.istek_tarih DESC LIMIT 50";
            $gecmisSonuc = mysqli_query($baglanti, $gecmisSQL);
        ?>
            <h1>Maç İstekleri</h1>

            <form method="GET" class="filter-row">
                <input type="hidden" name="sayfa" value="istekler">
                <strong style="color:#ff7316;">Filtrele: </strong>
                
                <select name="il" id="ilFilter" onchange="getIlce('ilFilter', 'ilceFilter')">
                    <option value="">Tüm İller</option>
                    <?php 
                        $iller = mysqli_query($baglanti, "SELECT * FROM iller ORDER BY il_adi ASC");
                        while($il = mysqli_fetch_assoc($iller)){
                            $sel = ($f_il == $il['il_id']) ? 'selected' : '';
                            echo '<option value="'.$il['il_id'].'" '.$sel.'>'.$il['il_adi'].'</option>';
                        }
                    ?>
                </select>
                <select name="ilce" id="ilceFilter">
                    <option value="">Tüm İlçeler</option>
                </select>
                <input type="time" name="saat" value="<?php echo $f_saat; ?>" title="Saat Filtresi">
                
                <button type="submit" class="btn-detay">Uygula</button>
                <a href="?sayfa=istekler" class="btn-iptal" style="background:#7f8c8d;">Temizle</a>
            </form>
            
            <h2 style="color:#2ecc71; border-bottom:1px solid #2ecc71; display:inline-block;">Aktif İstekler (Bekleyenler)</h2>
            <table>
                <tr>
                    <th>Kullanıcı</th>
                    <th>Konum</th>
                    <th>Tarih / Saat</th>
                    <th>İşlem</th>
                </tr>
                <?php if(mysqli_num_rows($aktifSonuc) == 0) echo "<tr><td colspan='4'>Kriterlere uygun aktif istek yok.</td></tr>"; ?>
                <?php while($row = mysqli_fetch_assoc($aktifSonuc)): ?>
                <tr>
                    <td><?php echo $row['nickname']; ?></td>
                    <td><?php echo $row['il_adi'] . " / " . $row['ilce_name']; ?></td>
                    <td><?php echo $row['istek_tarih'] . " " . substr($row['istek_saat'],0,5); ?></td>
                    <td><a href="admin_islem.php?islem=istek_iptal&id=<?php echo $row['mac_istek_id']; ?>" class="btn-iptal" onclick="return confirm('İstek iptal edilsin mi?')">İptal</a></td>
                </tr>
                <?php endwhile; ?>
            </table>

            <br><br>

            <h2 style="color:#95a5a6; border-bottom:1px solid #95a5a6; display:inline-block;">Geçmiş İstekler (Arşiv)</h2>
            <table style="opacity: 0.8;">
                <tr>
                    <th>Kullanıcı</th>
                    <th>Konum</th>
                    <th>Tarih / Saat</th>
                    <th>Durum</th>
                </tr>
                <?php if(mysqli_num_rows($gecmisSonuc) == 0) echo "<tr><td colspan='4'>Geçmiş istek yok.</td></tr>"; ?>
                <?php while($row = mysqli_fetch_assoc($gecmisSonuc)): ?>
                <tr>
                    <td><?php echo $row['nickname']; ?></td>
                    <td><?php echo $row['il_adi'] . " / " . $row['ilce_name']; ?></td>
                    <td><?php echo $row['istek_tarih'] . " " . substr($row['istek_saat'],0,5); ?></td>
                    <td>Süresi Doldu</td>
                </tr>
                <?php endwhile; ?>
            </table>


        <?php 
        // =================================================================
        // 3. EŞLEŞMİŞ MAÇLAR (Aktif/Geçmiş, Detaylar ve HATA DÜZELTİLDİ)
        // =================================================================
        elseif($sayfa == 'maclar'): 
             
             // --- DÜZELTME: İller değişkenini burada tekrar çağırıyoruz ---
             $iller = mysqli_query($baglanti, "SELECT * FROM iller ORDER BY il_adi ASC");

             // Filtreler
             $f_il = isset($_GET['il']) ? $_GET['il'] : '';
             $f_ilce = isset($_GET['ilce']) ? $_GET['ilce'] : '';
             $f_saat = isset($_GET['saat']) ? $_GET['saat'] : '';

             $whereClause = " WHERE 1=1 "; 
             if(!empty($f_il)) $whereClause .= " AND m.il_id = '$f_il'";
             if(!empty($f_ilce)) $whereClause .= " AND m.ilce_id = '$f_ilce'";
             if(!empty($f_saat)) $whereClause .= " AND m.mac_saat LIKE '$f_saat%'";

             // LEFT JOIN Kullanımı (Silinen illerde hata vermesin diye)
             $baseSQL = "SELECT m.*, il.il_adi, ilce.ilce_name 
                     FROM maclar m
                     LEFT JOIN iller il ON m.il_id = il.il_id
                     LEFT JOIN ilceler ilce ON m.ilce_id = ilce.ilce_id
                     $whereClause";

            // Aktif Maçlar
            $aktifSQL = $baseSQL . " AND CONCAT(m.mac_tarih, ' ', m.mac_saat) > '$suan' ORDER BY m.mac_tarih ASC";
            $aktifSonuc = mysqli_query($baglanti, $aktifSQL);

            // Geçmiş Maçlar
            $gecmisSQL = $baseSQL . " AND CONCAT(m.mac_tarih, ' ', m.mac_saat) <= '$suan' ORDER BY m.mac_tarih DESC LIMIT 50";
            $gecmisSonuc = mysqli_query($baglanti, $gecmisSQL);

        ?>
            <h1>Eşleşmiş Maçlar</h1>
            
            <form method="GET" class="filter-row">
                <input type="hidden" name="sayfa" value="maclar">
                <strong style="color:#ff7316;">Filtrele: </strong>

                <select name="il" id="ilFilterM" onchange="getIlce('ilFilterM', 'ilceFilterM')">
                    <option value="">Tüm İller</option>
                    <?php 
                        // Burada $iller artık tanımlı, hata vermeyecek
                        mysqli_data_seek($iller, 0); 
                        while($il = mysqli_fetch_assoc($iller)){
                            $sel = ($f_il == $il['il_id']) ? 'selected' : '';
                            echo '<option value="'.$il['il_id'].'" '.$sel.'>'.$il['il_adi'].'</option>';
                        }
                    ?>
                </select>
                <select name="ilce" id="ilceFilterM">
                    <option value="">Tüm İlçeler</option>
                </select>
                <input type="time" name="saat" value="<?php echo $f_saat; ?>" title="Saat Filtresi">

                <button type="submit" class="btn-detay">Uygula</button>
                <a href="?sayfa=maclar" class="btn-iptal" style="background:#7f8c8d;">Temizle</a>
            </form>

            <h2 style="color:#2ecc71; border-bottom:1px solid #2ecc71; display:inline-block;">Aktif Maçlar</h2>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Konum</th>
                    <th>Tarih / Saat</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
                <?php if(mysqli_num_rows($aktifSonuc) == 0) echo "<tr><td colspan='5'>Kriterlere uygun aktif maç yok.</td></tr>"; ?>
                <?php while($row = mysqli_fetch_assoc($aktifSonuc)): ?>
                <tr>
                    <td>#<?php echo $row['mac_id']; ?></td>
                    <td><?php echo $row['il_adi'] . " / " . $row['ilce_name']; ?></td>
                    <td><?php echo $row['mac_tarih'] . " " . substr($row['mac_saat'],0,5); ?></td>
                    <td><span style="color:#2ecc71">Aktif</span></td>
                    <td>
                        <a href="admin_islem.php?islem=mac_iptal&id=<?php echo $row['mac_id']; ?>" class="btn-iptal" onclick="return confirm('Maç iptal edilecek ve kullanıcılar atılacak. Onaylıyor musun?')">İptal</a>
                        <button class="btn-detay" onclick="toggleDetay(<?php echo $row['mac_id']; ?>)">Ayrıntılar</button>
                    </td>
                </tr>
                <tr id="detay-<?php echo $row['mac_id']; ?>" class="detay-row">
                    <td colspan="5">
                        <div class="detay-box">
                            <?php
                                $mid = $row['mac_id'];
                                $pQuery = mysqli_query($baglanti, "SELECT k.nickname, me.takim FROM mac_eslesme me JOIN kullanicilar k ON me.kullanici_id = k.kullanici_id WHERE me.mac_id = '$mid'");
                                $takimA = []; $takimB = [];
                                while($p = mysqli_fetch_assoc($pQuery)){
                                    if($p['takim'] == 'A') $takimA[] = $p['nickname']; else $takimB[] = $p['nickname'];
                                }
                            ?>
                            <div class="takim-box"><h4>TAKIM A</h4><?php if(empty($takimA)) echo "Veri Yok"; else foreach($takimA as $u) echo "<div>$u</div>"; ?></div>
                            <div class="takim-box"><h4>TAKIM B</h4><?php if(empty($takimB)) echo "Veri Yok"; else foreach($takimB as $u) echo "<div>$u</div>"; ?></div>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>

            <br><br>

            <h2 style="color:#95a5a6; border-bottom:1px solid #95a5a6; display:inline-block;">Geçmiş Maçlar</h2>
            <table style="opacity: 0.8;">
                <tr>
                    <th>ID</th>
                    <th>Konum</th>
                    <th>Tarih / Saat</th>
                    <th>Durum</th>
                    <th>İşlem</th>
                </tr>
                <?php if(mysqli_num_rows($gecmisSonuc) == 0) echo "<tr><td colspan='5'>Geçmiş maç yok.</td></tr>"; ?>
                <?php while($row = mysqli_fetch_assoc($gecmisSonuc)): ?>
                <tr>
                    <td>#<?php echo $row['mac_id']; ?></td>
                    <td><?php echo $row['il_adi'] . " / " . $row['ilce_name']; ?></td>
                    <td><?php echo $row['mac_tarih'] . " " . substr($row['mac_saat'],0,5); ?></td>
                    <td><span style="color:#e74c3c">Tamamlandı</span></td>
                    <td>
                        <button class="btn-detay" onclick="toggleDetay(<?php echo $row['mac_id']; ?>)">Ayrıntılar</button>
                    </td>
                </tr>
                <tr id="detay-<?php echo $row['mac_id']; ?>" class="detay-row">
                    <td colspan="5">
                        <div class="detay-box">
                            <?php
                                $mid = $row['mac_id'];
                                $pQuery = mysqli_query($baglanti, "SELECT k.nickname, me.takim FROM mac_eslesme me JOIN kullanicilar k ON me.kullanici_id = k.kullanici_id WHERE me.mac_id = '$mid'");
                                $takimA = []; $takimB = [];
                                while($p = mysqli_fetch_assoc($pQuery)){
                                    if($p['takim'] == 'A') $takimA[] = $p['nickname']; else $takimB[] = $p['nickname'];
                                }
                            ?>
                            <div class="takim-box"><h4>TAKIM A</h4><?php if(empty($takimA)) echo "Veri Yok"; else foreach($takimA as $u) echo "<div>$u</div>"; ?></div>
                            <div class="takim-box"><h4>TAKIM B</h4><?php if(empty($takimB)) echo "Veri Yok"; else foreach($takimB as $u) echo "<div>$u</div>"; ?></div>
                        </div>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>


        <?php 
        // =================================================================
        // 4. KULLANICI YÖNETİMİ (Nickname Arama ve Yetkilendirme)
        // =================================================================
        elseif($sayfa == 'kullanicilar'): 
            
            // Arama Sorgusu
            $searchUser = isset($_GET['search']) ? $_GET['search'] : '';
            $sqlUser = "SELECT * FROM kullanicilar WHERE nickname LIKE '%$searchUser%' ORDER BY kullanici_id DESC";
            $users = mysqli_query($baglanti, $sqlUser);
        ?>
            <h1>Kullanıcı Listesi</h1>

            <form method="GET" class="filter-row">
                <input type="hidden" name="sayfa" value="kullanicilar">
                <strong style="color:#ff7316;">Ara: </strong>
                <input type="text" name="search" value="<?php echo $searchUser; ?>" placeholder="Nickname giriniz..." style="padding:8px;">
                <button type="submit" class="btn-detay">Ara</button>
                <?php if($searchUser): ?>
                    <a href="?sayfa=kullanicilar" class="btn-iptal" style="background:#7f8c8d;">Temizle</a>
                <?php endif; ?>
            </form>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Nickname</th>
                    <th>Email</th>
                    <th>Yetki</th>
                    <th>İşlem</th>
                </tr>
                <?php if(mysqli_num_rows($users) == 0) echo "<tr><td colspan='5'>Kullanıcı bulunamadı.</td></tr>"; ?>
                <?php while($user = mysqli_fetch_assoc($users)): ?>
                <tr>
                    <td><?php echo $user['kullanici_id']; ?></td>
                    <td><?php echo $user['nickname']; ?></td>
                    <td><?php echo $user['email']; ?></td>
                    <td>
                        <?php 
                            if($user['rol'] == 1) echo '<strong style="color:#f39c12">Yönetici</strong>'; 
                            else echo 'Üye';
                        ?>
                    </td>
                    <td>
                        <?php if($user['kullanici_id'] != $_SESSION['kullanici_id']): ?>
                            
                            <?php if($user['rol'] == 0): ?>
                                <a href="admin_islem.php?islem=admin_yap&id=<?php echo $user['kullanici_id']; ?>" class="btn-detay" style="background-color:#27ae60;" onclick="return confirm('Bu kullanıcıya YÖNETİCİ yetkisi verilecek. Emin misin?')">Admin Yap</a>
                            <?php else: ?>
                                <a href="admin_islem.php?islem=admin_al&id=<?php echo $user['kullanici_id']; ?>" class="btn-detay" style="background-color:#e67e22;" onclick="return confirm('Yöneticilik yetkisi alınacak. Emin misin?')">Yönetici Al</a>
                            <?php endif; ?>

                            <a href="admin_islem.php?islem=kullanici_sil&id=<?php echo $user['kullanici_id']; ?>" class="btn-iptal" onclick="return confirm('Kullanıcı tamamen silinecek/banlanacak. Emin misiniz?')">Sil</a>
                        
                        <?php else: ?>
                            <span style="color:#7f8c8d;">(Kendiniz)</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </table>

        <?php endif; ?>

    </div>
</body>
</html>