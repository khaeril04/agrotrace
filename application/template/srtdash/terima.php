<?php
include 'layout/header.php';
include 'layout/navbar.php';
?>

<!-- page title area end -->
<div class="main-content-inner">
    <div class="row">
        <div class="col-lg-6 col-ml-12">
            <div class="row">
                <!-- Textual inputs start -->
                <div class="col-12 mt-5">
                    <div class="card">
                        <div class="card-body">
                            <h4 class="header-title">Data Penerimaan</h4>
                            <!--<p class="text-muted font-14 mb-4">Here are examples of <code>.form-control</code> applied to each textual HTML5 <code>&lt;input&gt;</code> <code>type</code>.</p>
                            -->
                            <fieldset disabled>
                                <div class="form-group">
                                    <label for="disabledTextInput">Tanggal Terima</label>
                                    <input type="text" id="disabledTextInput" class="form-control" value="<?php echo date("Y/m/d") ?>">
                                </div>
                            </fieldset>
                            <div class="form-group">
                                <label for="example-text-input" class="col-form-label">Pengantar</label>
                                <input class="form-control" type="text" id="example-text-input">
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Jenis Surat</label>
                                <select class="form-control">
                                    <option>Pilih</option>
                                    <option>Pengajuan Dinas</option>
                                    <option>Pengajuan PUMK</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="col-form-label">Nomor Surat</label>
                                <select class="form-control">
                                    <option>Pilih</option>
                                    <option>blablabla</option>
                                    <option>blebleble</option>
                                </select>
                            </div>
                            <label for="example-text-input" class="col-form-label">Lampiran Surat Pengajuan</label>
                            <div class="custom-file">
                                <label class="custom-file-label" for="inputGroupFile01">Pilih file</label>
                                <input type="file" class="custom-file-input" id="inputGroupFile01">
                            </div>
                        </div>
                        <div class="card-body">
                            <button type="button" class="btn btn-success mb-3">Submit</button>
                        </div>
                    </div>
                </div>
                <!-- Textual inputs end -->
            </div>
        </div>
        <!-- data table start -->
        <div class="col-12 mt-5">
            <div class="card">
                <div class="card-body">
                    <h4 class="header-title">Data Surat Masuk</h4>
                    <div class="data-tables">
                        <table id="dataTable" class="text-center">
                            <thead class="bg-light text-capitalize">
                                <tr>
                                    <th>No</th>
                                    <th>Nama Kegiatan</th>
                                    <th>PJ PUMK</th>
                                    <th>Pengatar Surat</th>
                                    <th>Tanggal</th>
                                    <th>lampiran file</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>1</td>
                                    <td>Pengajuan GU</td>
                                    <td>Gafhar</td>
                                    <td>Ijal</td>
                                    <td>2025/05/29</td>
                                    <td>-</td>
                                    <td>
                                        <div class="card-body">
                                            <button type="button" class="btn btn-warning btn-xs mb-3"><i
                                                    class="fa fa-external-link"></i> Edit</button>
                                            <button type="button" class="btn btn-danger btn-xs mb-3"><i
                                                    class="fa fa-trash-o"></i> Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>2</td>
                                    <td>Pengajuan Dana Perjalanan Dinas</td>
                                    <td>Hairul Dumbi</td>
                                    <td>Resha</td>
                                    <td>2025/06/04</td>
                                    <td>-</td>
                                    <td>
                                        <div class="card-body">
                                            <button type="button" class="btn btn-warning btn-xs mb-3"><i
                                                    class="fa fa-external-link"></i> Edit</button>
                                            <button type="button" class="btn btn-danger btn-xs mb-3"><i
                                                    class="fa fa-trash-o"></i> Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>3</td>
                                    <td>Pengajuan LS</td>
                                    <td>Zul</td>
                                    <td>Upik</td>
                                    <td>2025/06/19</td>
                                    <td>-</td>
                                    <td>
                                        <div class="card-body">
                                            <button type="button" class="btn btn-warning btn-xs mb-3"><i
                                                    class="fa fa-external-link"></i> Edit</button>
                                            <button type="button" class="btn btn-danger btn-xs mb-3"><i
                                                    class="fa fa-trash-o"></i> Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                                <tr>
                                    <td>4</td>
                                    <td>Pengajuan LS Kontraktual</td>
                                    <td>Jeremy</td>
                                    <td>Uwii</td>
                                    <td>2025/07/07</td>
                                    <td>-</td>
                                    <td>
                                        <div class="card-body">
                                            <button type="button" class="btn btn-warning btn-xs mb-3"><i
                                                    class="fa fa-external-link"></i> Edit</button>
                                            <button type="button" class="btn btn-danger btn-xs mb-3"><i
                                                    class="fa fa-trash-o"></i> Hapus</button>
                                        </div>
                                    </td>
                                </tr>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php
include 'layout/footer.php';
?>

</html>