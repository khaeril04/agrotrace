<?php
include 'layout/header.php';
?>
<style>
    .submit-btn-area {
        text-align: center;
    }

    .submit-btn-area button {
        width: 100%;
        height: 50px;
        border: none;
        background: #fff;
        color: #585b5f;
        border-radius: 40px;
        text-transform: uppercase;
        letter-spacing: 0;
        font-weight: 600;
        font-size: 12px;
        box-shadow: 0 0 22px rgba(0, 0, 0, 0.07);
        -webkit-transition: all 0.3s ease 0s;
        transition: all 0.3s ease 0s;
    }

    .submit-btn-area button:hover {
        background: #0e922aff;
        color: #ffffff;
    }

    .submit-btn-area button i {
        margin-left: 15px;
        -webkit-transition: margin-left 0.3s ease 0s;
        transition: margin-left 0.3s ease 0s;
    }

    .submit-btn-area button:hover i {
        margin-left: 20px;
    }
</style>
<div class="container">
    <div class="login-box ptb--80">
        <div class="container">
            <div class="row">
                <div class="col-md-12">
                    <img src="assets/images/logo/logo-tracking.png" width="100%">
                </div>
            </div>
        </div>
        <form>
            <h4 class="text-success">AgroTrace</h4>
            <p>Sistem Informasi Tracking Pengajuan</p>
            <p>BRMP Gorontalo</p>
            <div class=" login-form-body">
                <div class="form-gp">
                    <label for="exampleInputEmail1">Username</label>
                    <input type="email" id="exampleInputEmail1">
                    <i class="fa fa-user"></i>
                    <div class="text-danger"></div>
                </div>
                <div class="form-gp">
                    <label for="exampleInputPassword1">Password</label>
                    <input type="password" id="exampleInputPassword1">
                    <i class="ti-lock"></i>
                    <div class="text-danger"></div>
                </div>
                <div class="submit-btn-area">
                    <button id="form_submit" type="submit">Login <i class="ti-arrow-right"></i></button>
                </div>
            </div>
        </form>
    </div>
</div>

<?php
include 'layout/footer.php';
?>