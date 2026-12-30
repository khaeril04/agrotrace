<?php
include 'layout/header.php';
include 'layout/navbar.php';
?>
<style>
    .search-container {
        max-width: 800px;
        margin: 50px auto;
    }

    .search-box {
        display: flex;
        width: 100%;
    }

    .search-input {
        flex: 1;
        padding: 18px 25px;
        font-size: 18px;
        border: 2px solid #ddd;
        border-radius: 50px 0 0 50px;
        outline: none;
        transition: all 0.3s;
    }

    .search-input:focus {
        border-color: #168645ff;
        box-shadow: 0 0 10px rgba(74, 144, 226, 0.2);
    }

    .search-btn {
        padding: 0 30px;
        background-color: #2bb342ff;
        color: white;
        border: none;
        border-radius: 0 50px 50px 0;
        font-size: 18px;
        cursor: pointer;
        transition: background-color 0.3s;
    }

    .search-btn:hover {
        background-color: #168645ff;
    }
</style>
<div class="main-content-inner">
    <!-- sales report area start -->
    <div class="sales-report-area mt-5 mb-5">
        <div class="row">
            <div class="col-md-4">
                <div class="single-report mb-xs-30">
                    <div class="s-report-inner pr--20 pt--30 mb-3">
                        <div class="icon">&nbsp;<i class="fa fa-car"></i></div>
                        <div class="s-report-title d-flex justify-content-between">
                            <h4 class="header-title mb-0">Perjalanan Dinas</h4>
                        </div>
                        <div class="d-flex justify-content-between pb-2">
                            <h2>14 <p><span class="nama-bulan"></span></p>
                            </h2>
                            <h2>89 <p><span class="tahun-sekarang"></span></p>
                            </h2>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="single-report mb-xs-30">
                    <div class="s-report-inner pr--20 pt--30 mb-3">
                        <div class="icon"><i class="fa fa-credit-card"></i></div>
                        <div class="s-report-title d-flex justify-content-between">
                            <h4 class="header-title mb-0">Pengajuan PUMK</h4>
                        </div>
                        <div class="d-flex justify-content-between pb-2">
                            <h2>7 <p><span class="nama-bulan"></span></p>
                            </h2>
                            <h2>56 <p><span class="tahun-sekarang"></span></p>
                            </h2>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="search-container">
            <form class="search-box">
                <input type="text" class="search-input" placeholder="Lacak di sini..." aria-label="Search">
                <button type="submit" class="search-btn">Cari &nbsp;</button>
            </form>
        </div>
        <!--<div class="main-content-inner">
            <div class="card mt-5">
                <div class="card-body">
                    <div class="progress_area">
                        <div class="progress">
                            <div class="progress-bar" role="progressbar" style="width: 100%" aria-valuenow="100" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>-->
    </div>
</div>
</div>


<script>
    // Daftar nama bulan
    const namaBulan = [
        "Januari", "Februari", "Maret", "April", "Mei", "Juni",
        "Juli", "Agustus", "September", "Oktober", "November", "Desember"
    ];

    // Dapatkan bulan sekarang
    const bulanSekarang = new Date().getMonth();

    // Update semua elemen dengan class 'nama-bulan'
    const elements = document.querySelectorAll('.nama-bulan');
    elements.forEach(el => {
        el.textContent = namaBulan[bulanSekarang];
    });

    // Ambil tahun sekarang
    const tahun = new Date().getFullYear();

    // Update semua elemen dengan class 'tahun-sekarang'
    document.querySelectorAll('.tahun-sekarang').forEach(el => {
        el.textContent = tahun;
    });
</script>
<?php
include 'layout/footer.php';
?>

</html>