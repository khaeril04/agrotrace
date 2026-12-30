<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Statistik Surat Masuk</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            font-family: 'Nunito', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #f8f9fc;
        }

        .wrapper {
            display: flex;
            width: 100%;
            align-items: stretch;
        }

        #sidebar {
            min-width: 250px;
            max-width: 250px;
            background: #343a40;
            color: #fff;
            transition: all 0.3s;
            min-height: 100vh;
        }

        #sidebar.active {
            margin-left: -250px;
        }

        #sidebar .sidebar-header {
            padding: 20px;
            background: #2c3e50;
        }

        #sidebar ul.components {
            padding: 20px 0;
        }

        #sidebar ul li a {
            padding: 10px 20px;
            display: block;
            color: rgba(255, 255, 255, 0.8);
        }

        #sidebar ul li a:hover {
            color: #fff;
            background: rgba(255, 255, 255, 0.1);
            text-decoration: none;
        }

        #sidebar ul li.active>a {
            color: #fff;
            background: rgba(255, 255, 255, 0.2);
        }

        #content {
            width: 100%;
            min-height: 100vh;
            transition: all 0.3s;
        }

        .navbar {
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .card {
            border: none;
            border-radius: 0.35rem;
            box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
        }

        .card-header {
            background-color: #f8f9fc;
            border-bottom: 1px solid #e3e6f0;
        }

        .chart-area,
        .chart-pie,
        .chart-bar {
            position: relative;
            height: 300px;
        }

        .border-left-primary {
            border-left: 0.25rem solid #4e73df !important;
        }

        .border-left-danger {
            border-left: 0.25rem solid #e74a3b !important;
        }

        .border-left-warning {
            border-left: 0.25rem solid #f6c23e !important;
        }

        .border-left-success {
            border-left: 0.25rem solid #1cc88a !important;
        }

        .text-xs {
            font-size: 0.7rem;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <!-- Sidebar -->
        <nav id="sidebar" class="active">
            <div class="sidebar-header">
                <h3>Sistem Surat</h3>
            </div>
            <ul class="list-unstyled components">
                <li class="active">
                    <a href="#"><i class="fas fa-home me-2"></i> Dashboard</a>
                </li>
                <li>
                    <a href="#"><i class="fas fa-envelope me-2"></i> Surat Masuk</a>
                </li>
                <li>
                    <a href="#"><i class="fas fa-paper-plane me-2"></i> Surat Keluar</a>
                </li>
                <li>
                    <a href="#"><i class="fas fa-cog me-2"></i> Pengaturan</a>
                </li>
            </ul>
        </nav>

        <!-- Page Content -->
        <div id="content">
            <!-- Top Navigation -->
            <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm mb-4">
                <div class="container-fluid">
                    <button type="button" id="sidebarCollapse" class="btn btn-light">
                        <i class="fas fa-bars"></i>
                    </button>
                    <div class="ms-auto d-flex align-items-center">
                        <span class="me-3">Admin</span>
                        <img src="https://via.placeholder.com/40" class="rounded-circle" alt="User">
                    </div>
                </div>
            </nav>

            <!-- Main Content -->
            <div class="container-fluid">
                <h2 class="mb-4">Statistik Surat Masuk</h2>

                <!-- Card Stats -->
                <div class="row">
                    <!-- Surat Biasa -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Surat Biasa</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">1,245</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-envelope fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                                <div class="mt-2 text-xs text-muted">
                                    <span class="text-success me-2"><i class="fas fa-arrow-up"></i> 12%</span>
                                    <span>dari bulan lalu</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Surat Rahasia -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-danger shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                            Surat Rahasia</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">324</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-lock fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                                <div class="mt-2 text-xs text-muted">
                                    <span class="text-success me-2"><i class="fas fa-arrow-up"></i> 5%</span>
                                    <span>dari bulan lalu</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Surat Penting -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Surat Penting</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">789</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-exclamation-circle fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                                <div class="mt-2 text-xs text-muted">
                                    <span class="text-danger me-2"><i class="fas fa-arrow-down"></i> 3%</span>
                                    <span>dari bulan lalu</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Surat Kilat -->
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col me-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Surat Kilat</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">567</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-bolt fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                                <div class="mt-2 text-xs text-muted">
                                    <span class="text-success me-2"><i class="fas fa-arrow-up"></i> 18%</span>
                                    <span>dari bulan lalu</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Row -->
                <div class="row">
                    <!-- Pie Chart -->
                    <div class="col-xl-6 col-lg-6">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Distribusi Jenis Surat Masuk</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-pie pt-4 pb-2">
                                    <canvas id="jenisSuratPieChart"></canvas>
                                </div>
                                <div class="mt-4 text-center small">
                                    <span class="me-2">
                                        <i class="fas fa-circle text-primary"></i> Surat Biasa
                                    </span>
                                    <span class="me-2">
                                        <i class="fas fa-circle text-danger"></i> Surat Rahasia
                                    </span>
                                    <span class="me-2">
                                        <i class="fas fa-circle text-warning"></i> Surat Penting
                                    </span>
                                    <span class="me-2">
                                        <i class="fas fa-circle text-success"></i> Surat Kilat
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bar Chart -->
                    <div class="col-xl-6 col-lg-6">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                                <h6 class="m-0 font-weight-bold text-primary">Trend Surat Masuk 6 Bulan Terakhir</h6>
                            </div>
                            <div class="card-body">
                                <div class="chart-bar">
                                    <canvas id="trendSuratBarChart"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Surat Masuk Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Surat Masuk Terbaru</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered" width="100%" cellspacing="0">
                                <thead>
                                    <tr>
                                        <th>No. Surat</th>
                                        <th>Jenis Surat</th>
                                        <th>Pengirim</th>
                                        <th>Perihal</th>
                                        <th>Tanggal</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>SM/2023/001</td>
                                        <td><span class="badge bg-primary">Biasa</span></td>
                                        <td>Dinas Pendidikan</td>
                                        <td>Undangan Rapat</td>
                                        <td>2023-05-15</td>
                                        <td><span class="badge bg-success">Diproses</span></td>
                                    </tr>
                                    <tr>
                                        <td>SM/2023/002</td>
                                        <td><span class="badge bg-danger">Rahasia</span></td>
                                        <td>Kejaksaan Negeri</td>
                                        <td>Permintaan Data</td>
                                        <td>2023-05-14</td>
                                        <td><span class="badge bg-warning">Menunggu</span></td>
                                    </tr>
                                    <tr>
                                        <td>SM/2023/003</td>
                                        <td><span class="badge bg-warning">Penting</span></td>
                                        <td>Badan Pusat Statistik</td>
                                        <td>Laporan Tahunan</td>
                                        <td>2023-05-13</td>
                                        <td><span class="badge bg-success">Diproses</span></td>
                                    </tr>
                                    <tr>
                                        <td>SM/2023/004</td>
                                        <td><span class="badge bg-success">Kilat</span></td>
                                        <td>Kantor Kecamatan</td>
                                        <td>Pemberitahuan Penting</td>
                                        <td>2023-05-12</td>
                                        <td><span class="badge bg-info">Selesai</span></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // Pie Chart
        var ctx = document.getElementById("jenisSuratPieChart");
        var jenisSuratPieChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ["Surat Biasa", "Surat Rahasia", "Surat Penting", "Surat Kilat"],
                datasets: [{
                    data: [1245, 324, 789, 567],
                    backgroundColor: ['#4e73df', '#e74a3b', '#f6c23e', '#1cc88a'],
                    hoverBackgroundColor: ['#2e59d9', '#be2617', '#dda20a', '#17a673'],
                    hoverBorderColor: "rgba(234, 236, 244, 1)",
                }],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        backgroundColor: "rgb(255,255,255)",
                        bodyColor: "#858796",
                        borderColor: '#dddfeb',
                        borderWidth: 1,
                        padding: 15,
                        displayColors: false,
                        caretPadding: 10,
                    },
                    legend: {
                        display: false
                    },
                },
                cutout: '80%',
            },
        });

        // Bar Chart
        var ctx = document.getElementById("trendSuratBarChart");
        var trendSuratBarChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ["Jan", "Feb", "Mar", "Apr", "Mei", "Jun"],
                datasets: [{
                        label: "Surat Biasa",
                        backgroundColor: "#4e73df",
                        hoverBackgroundColor: "#2e59d9",
                        borderColor: "#4e73df",
                        data: [200, 210, 190, 220, 230, 240],
                    },
                    {
                        label: "Surat Rahasia",
                        backgroundColor: "#e74a3b",
                        hoverBackgroundColor: "#be2617",
                        borderColor: "#e74a3b",
                        data: [50, 60, 45, 55, 65, 70],
                    },
                    {
                        label: "Surat Penting",
                        backgroundColor: "#f6c23e",
                        hoverBackgroundColor: "#dda20a",
                        borderColor: "#f6c23e",
                        data: [120, 130, 125, 140, 150, 145],
                    },
                    {
                        label: "Surat Kilat",
                        backgroundColor: "#1cc88a",
                        hoverBackgroundColor: "#17a673",
                        borderColor: "#1cc88a",
                        data: [80, 90, 85, 95, 100, 110],
                    }
                ],
            },
            options: {
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: true,
                        position: 'top'
                    },
                    tooltip: {
                        titleMarginBottom: 10,
                        titleColor: '#6e707e',
                        titleFontSize: 14,
                        backgroundColor: "rgb(255,255,255)",
                        bodyColor: "#858796",
                        borderColor: '#dddfeb',
                        borderWidth: 1,
                        padding: 15,
                        displayColors: true,
                        caretPadding: 10,
                    }
                },
                scales: {
                    x: {
                        grid: {
                            display: false,
                            drawBorder: false
                        },
                        maxBarThickness: 25,
                    },
                    y: {
                        beginAtZero: true,
                        max: 300,
                        ticks: {
                            padding: 10,
                        },
                        grid: {
                            color: "rgb(234, 236, 244)",
                            drawBorder: false,
                            borderDash: [2],
                            zeroLineBorderDash: [2]
                        }
                    }
                }
            }
        });

        // Sidebar Toggle
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('sidebarCollapse').addEventListener('click', function() {
                document.getElementById('sidebar').classList.toggle('active');
            });
        });
    </script>
</body>

</html>