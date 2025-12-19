<?php

include("baglanti.php");

if(isset($_POST["il_id"])){

    $selectedILId = $_POST["il_id"];

    $sorgu = "SELECT * FROM ilceler WHERE il_id = '$selectedILId'";
    $sonuc = mysqli_query($baglanti,$sorgu);

    echo '<option value="" disabled selected>İlçe Seçiniz</option>';

    while($ilceSatir = mysqli_fetch_assoc($sonuc)){
        echo '<option value="' . $ilceSatir['ilce_id'] . '">' . $ilceSatir['ilce_name'] . '</option>';
    }


}

?>