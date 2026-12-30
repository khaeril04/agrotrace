<?php
include 'layout/header.php';
include 'layout/navbar.php';
?>
<style>
    .step-icon {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-bottom: 10px;
        font-size: 1.2rem;
        position: relative;
        z-index: 2;
        border: 3px solid white;
        transition: all 0.3s ease;
    }

    .step-icon.clickable {
        cursor: pointer;
    }

    .step-icon.clickable:hover {
        transform: scale(1.1);
    }

    .step-icon.non-clickable {
        cursor: default;
        opacity: 0.7;
    }

    .progress-container {
        padding: 30px;
        width: 90%;
        max-width: 1000px;
        margin: 0 auto;
    }

    .steps-container {
        position: relative;
        padding: 40px 0 20px 0;
    }

    .progress-line {
        position: absolute;
        top: 60px;
        left: 0;
        right: 0;
        height: 20px;
        background-color: #e9ecef;
        z-index: 1;
    }

    .progress-bar-active {
        position: absolute;
        top: 60px;
        left: 0;
        height: 20px;
        background-color: #0d6efd;
        z-index: 1;
        transition: all 0.3s ease;
    }

    .popup-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 1000;
        opacity: 0;
        visibility: hidden;
        transition: all 0.3s ease;
    }

    .popup-overlay.show {
        opacity: 1;
        visibility: visible;
    }

    .popup-content {
        background-color: white;
        padding: 25px;
        border-radius: 10px;
        width: 400px;
        max-width: 90%;
        box-shadow: 0 5px 15px rgba(0, 0, 0, 0.3);
        position: absolute;
        top: 100px;
        left: 50%;
        transform: translateX(-50%);
    }

    .close-popup {
        position: absolute;
        top: 10px;
        right: 15px;
        font-size: 1.5rem;
        cursor: pointer;
        background: none;
        border: none;
    }

    .status-badge {
        font-size: 0.8rem;
        padding: 3px 8px;
        border-radius: 10px;
    }

    .completed-detail {
        color: #198754;
        font-weight: bold;
    }

    @media (min-width: 768px) {
        .popup-content {
            width: 500px;
        }
    }
</style>
</head>

<body class="bg-light">
    <div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
        <div class="progress-container bg-white p-5 rounded-3 shadow">
            <h3 class="text-center mb-4">Progress Pengajuan PUMK</h3>
            <p class="text-center text-muted mb-4">No. Pengajuan: 001</p>

            <div class="steps-container d-flex justify-content-between">
                <div class="progress-line"></div>
                <div id="progressBar" class="progress-bar-active" style="width: 0%"></div>

                <div class="step text-center" data-step="1">
                    <div id="stepIcon1" class="step-icon bg-primary text-white mx-auto clickable" onclick="showPopup(event, 1)">
                        <i class="fa fa-file-text"></i>
                    </div>
                    <div class="step-text fw-bold text-primary">Verifikasi</div>
                </div>

                <div class="step text-center" data-step="2">
                    <div id="stepIcon2" class="step-icon bg-secondary text-white mx-auto non-clickable" onclick="showPopup(event, 2)">
                        <i class="fa fa-gear"></i>
                    </div>
                    <div class="step-text">Proses Keuangan</div>
                </div>

                <div class="step text-center" data-step="3">
                    <div id="stepIcon3" class="step-icon bg-secondary text-white mx-auto non-clickable" onclick="showPopup(event, 3)">
                        <i class="fa fa-dollar"></i>
                    </div>
                    <div class="step-text">Pencairan</div>
                </div>

                <div class="step text-center" data-step="4">
                    <div id="stepIcon4" class="step-icon bg-secondary text-white mx-auto non-clickable" onclick="showPopup(event, 4)">
                        <i class="fa fa-check-square-o"></i>
                    </div>
                    <div class="step-text">Selesai</div>
                </div>
            </div>
            <!--
            <div class="d-flex justify-content-between mt-5 pt-3">
                <button id="prevBtn" class="btn btn-outline-secondary px-4" disabled>
                    <i class="bi bi-arrow-left me-2"></i>Sebelumnya
                </button>
                <button id="nextBtn" class="btn btn-primary px-4">
                    Lanjut<i class="bi bi-arrow-right ms-2"></i>
                </button>
            </div>
            -->
        </div>
    </div>

    <div class="popup-overlay" id="popupOverlay">
        <div class="popup-content">
            <button class="close-popup" onclick="hidePopup()">&times;</button>
            <h4 id="popupTitle" class="mb-3">Detail Progress Pengajuan</h4>
            <div id="popupContent">
                <!-- Content will be inserted here -->
            </div>
            <div class="mt-3 text-end">
                <button class="btn btn-sm btn-outline-secondary" onclick="hidePopup()">Tutup</button>
            </div>
        </div>
    </div>

    <script>
        const stepDetails = {
            1: {
                title: "Pengajuan Dana",
                content: `
                    <div class="mb-3">
                        <h6>Detail Pengajuan</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Tanggal Pengajuan</span>
                                <span>15 Agustus 2023</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Jumlah Dana</span>
                                <span>Rp 5.000.000</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Departemen</span>
                                <span>Marketing</span>
                            </li>
                        </ul>
                    </div>
                    <div class="alert alert-info">
                        <i class="bi bi-info-circle me-2"></i>
                        Pengajuan telah dibuat dan menunggu verifikasi dari bagian keuangan.
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-primary">Dalam Proses</span>
                    </p>
                `,
                completedContent: `
                    <div class="mb-3">
                        <h6>Detail Pengajuan</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Tanggal Pengajuan</span>
                                <span class="completed-detail">15 Agustus 2023</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Jumlah Dana</span>
                                <span class="completed-detail">Rp 5.000.000</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Departemen</span>
                                <span class="completed-detail">Marketing</span>
                            </li>
                        </ul>
                    </div>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Pengajuan telah diverifikasi dan disetujui.
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-success">Selesai</span>
                    </p>
                `
            },
            2: {
                title: "Verifikasi Keuangan",
                content: `
                    <div class="mb-3">
                        <h6>Proses Verifikasi</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Dokumen Lengkap</span>
                                    <span class="text-secondary">Belum dicek</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Kesesuaian Anggaran</span>
                                    <span class="text-secondary">Belum dicek</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Persetujuan Manager</span>
                                    <span class="text-secondary">Belum dicek</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-secondary">Belum Dimulai</span>
                    </p>
                `,
                inProgressContent: `
                    <div class="mb-3">
                        <h6>Proses Verifikasi</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Dokumen Lengkap</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Kesesuaian Anggaran</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Persetujuan Manager</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-primary">Dalam Proses</span>
                    </p>
                `,
                completedContent: `
                    <div class="mb-3">
                        <h6>Proses Verifikasi</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Dokumen Lengkap</span>
                                <span class="completed-detail"><i class="bi bi-check-circle-fill"></i> Sudah dicek</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Kesesuaian Anggaran</span>
                                <span class="completed-detail"><i class="bi bi-check-circle-fill"></i> Sudah dicek</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Persetujuan Manager</span>
                                <span class="completed-detail"><i class="bi bi-check-circle-fill"></i> Disetujui</span>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-success">Selesai</span>
                    </p>
                `
            },
            3: {
                title: "Pencairan Dana",
                content: `
                    <div class="mb-3">
                        <h6>Proses Pencairan</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Metode Pembayaran</span>
                                    <span class="text-secondary">-</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Tanggal Transfer</span>
                                    <span class="text-secondary">-</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>No. Referensi</span>
                                    <span class="text-secondary">-</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-secondary">Belum Dimulai</span>
                    </p>
                `,
                inProgressContent: `
                    <div class="mb-3">
                        <h6>Proses Pencairan</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Metode Pembayaran</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Tanggal Transfer</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>No. Referensi</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-primary">Dalam Proses</span>
                    </p>
                `,
                completedContent: `
                    <div class="mb-3">
                        <h6>Proses Pencairan</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Metode Pembayaran</span>
                                <span class="completed-detail">Transfer Bank</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Tanggal Transfer</span>
                                <span class="completed-detail">18 Agustus 2023</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>No. Referensi</span>
                                <span class="completed-detail">TRX/2023/08/001</span>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-success">Selesai</span>
                    </p>
                `
            },
            4: {
                title: "Penyelesaian",
                content: `
                    <div class="mb-3">
                        <h6>Detail Penyelesaian</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Dana Telah Diterima</span>
                                    <span class="text-secondary">-</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Tanggal Penyelesaian</span>
                                    <span class="text-secondary">-</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Dokumen Pelengkap</span>
                                    <span class="text-secondary">-</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-secondary">Belum Dimulai</span>
                    </p>
                `,
                inProgressContent: `
                    <div class="mb-3">
                        <h6>Detail Penyelesaian</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Dana Telah Diterima</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Tanggal Penyelesaian</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                            <li class="list-group-item">
                                <div class="d-flex justify-content-between">
                                    <span>Dokumen Pelengkap</span>
                                    <span class="completed-detail">Sedang diproses</span>
                                </div>
                            </li>
                        </ul>
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-primary">Dalam Proses</span>
                    </p>
                `,
                completedContent: `
                    <div class="mb-3">
                        <h6>Detail Penyelesaian</h6>
                        <ul class="list-group list-group-flush">
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Dana Telah Diterima</span>
                                <span class="completed-detail"><i class="bi bi-check-circle-fill"></i> Sudah diterima</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Tanggal Penyelesaian</span>
                                <span class="completed-detail">${new Date().toLocaleDateString('id-ID')}</span>
                            </li>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>Dokumen Pelengkap</span>
                                <span class="completed-detail"><i class="bi bi-check-circle-fill"></i> Lengkap</span>
                            </li>
                        </ul>
                    </div>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        Pengajuan dana telah selesai diproses dan dana telah diterima.
                    </div>
                    <p class="text-end mt-3">
                        Status: <span class="badge bg-success">Selesai</span>
                    </p>
                `
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            const steps = document.querySelectorAll('.step');
            const progressBar = document.getElementById('progressBar');
            const prevBtn = document.getElementById('prevBtn');
            const nextBtn = document.getElementById('nextBtn');

            let currentStep = 1;
            const totalSteps = steps.length;

            function updateProgress() {
                steps.forEach(step => {
                    const stepNumber = parseInt(step.getAttribute('data-step'));
                    const icon = step.querySelector('.step-icon');
                    const text = step.querySelector('.step-text');

                    if (stepNumber < currentStep) {
                        // Completed step (green)
                        icon.classList.remove('bg-secondary', 'bg-primary', 'non-clickable');
                        icon.classList.add('bg-success', 'clickable');
                        icon.setAttribute('onclick', `showPopup(event, ${stepNumber})`);
                        text.classList.add('fw-bold', 'text-success');
                        text.classList.remove('text-primary');

                        // Use completed content
                        stepDetails[stepNumber].content = stepDetails[stepNumber].completedContent;
                    } else if (stepNumber === currentStep) {
                        // Current step (blue)
                        icon.classList.remove('bg-secondary', 'bg-success', 'non-clickable');
                        icon.classList.add('bg-primary', 'clickable');
                        icon.setAttribute('onclick', `showPopup(event, ${stepNumber})`);
                        text.classList.add('fw-bold', 'text-primary');
                        text.classList.remove('text-success');

                        // Use in-progress content if available, otherwise default
                        stepDetails[stepNumber].content = stepDetails[stepNumber].inProgressContent || stepDetails[stepNumber].content;
                    } else {
                        // Future step (gray)
                        icon.classList.remove('bg-success', 'bg-primary', 'clickable');
                        icon.classList.add('bg-secondary', 'non-clickable');
                        icon.removeAttribute('onclick');
                        text.classList.remove('fw-bold', 'text-success', 'text-primary');

                        // Use default content
                        stepDetails[stepNumber].content = stepDetails[stepNumber].content.replace(/completed-detail|in-progress-detail/g, 'text-secondary');
                    }
                });

                const progressPercentage = ((currentStep - 1) / (totalSteps - 1)) * 100;
                progressBar.style.width = `${progressPercentage}%`;
                progressBar.style.backgroundColor = currentStep === totalSteps ? '#198754' : '#0d6efd';

                prevBtn.disabled = currentStep === 1;

                if (currentStep === totalSteps) {
                    nextBtn.innerHTML = '<i class="bi bi-check-circle me-2"></i>Selesai';
                    nextBtn.classList.remove('btn-primary');
                    nextBtn.classList.add('btn-success');
                } else {
                    nextBtn.innerHTML = 'Lanjut<i class="bi bi-arrow-right ms-2"></i>';
                    nextBtn.classList.remove('btn-success');
                    nextBtn.classList.add('btn-primary');
                }
            }

            function completeProcess() {
                // Update all steps to completed status
                currentStep = totalSteps;

                // Get the final step elements
                const finalStepIcon = document.getElementById('stepIcon4');
                const finalStepText = document.querySelector('[data-step="4"] .step-text');

                // Change color to green
                finalStepIcon.classList.remove('bg-primary', 'bg-secondary');
                finalStepIcon.classList.add('bg-success');
                finalStepText.classList.remove('text-primary');
                finalStepText.classList.add('text-success', 'fw-bold');

                // Make it clickable
                finalStepIcon.classList.add('clickable');
                finalStepIcon.setAttribute('onclick', 'showPopup(event, 4)');

                // Update progress bar to 100% green
                progressBar.style.width = '100%';
                progressBar.style.backgroundColor = '#198754';

                // Update final step content
                stepDetails[4].content = stepDetails[4].completedContent;

                // Show completion alert
                const completionAlert = `
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i>
                        <strong>Pengajuan dana telah selesai!</strong> Proses telah berhasil diselesaikan.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                `;

                document.querySelector('.progress-container').insertAdjacentHTML('afterbegin', completionAlert);

                // Disable next button after completion
                nextBtn.disabled = true;
            }

            nextBtn.addEventListener('click', function() {
                if (currentStep < totalSteps) {
                    currentStep++;
                    updateProgress();
                } else {
                    completeProcess();
                }
            });

            prevBtn.addEventListener('click', function() {
                if (currentStep > 1) {
                    currentStep--;
                    updateProgress();
                }
            });

            // Initialize
            updateProgress();
        });

        function showPopup(event, stepNumber) {
            const popupOverlay = document.getElementById('popupOverlay');
            const popupContent = document.getElementById('popupContent');
            const popupElement = document.querySelector('.popup-content');

            if (stepDetails[stepNumber]) {
                // Get clicked icon position
                const iconRect = event.currentTarget.getBoundingClientRect();

                // Calculate popup position
                let popupTop = iconRect.bottom + window.scrollY + 10;
                let popupLeft = iconRect.left + window.scrollX + (iconRect.width / 2) - 200;

                // Adjust for mobile view
                if (window.innerWidth < 768) {
                    popupTop = iconRect.bottom + window.scrollY + 10;
                    popupLeft = 20;
                    popupElement.style.width = 'calc(100% - 40px)';
                } else {
                    // Ensure popup stays within viewport
                    popupLeft = Math.max(20, Math.min(window.innerWidth - 420, popupLeft));
                    popupElement.style.width = '400px';
                }

                // Set popup content and position
                document.getElementById('popupTitle').textContent = stepDetails[stepNumber].title;
                popupContent.innerHTML = stepDetails[stepNumber].content;

                popupElement.style.top = `${popupTop}px`;
                popupElement.style.left = `${popupLeft}px`;
                popupOverlay.classList.add('show');

                // Close popup when clicking outside
                popupOverlay.onclick = function(e) {
                    if (e.target === popupOverlay) {
                        hidePopup();
                    }
                };
            }
        }

        function hidePopup() {
            document.getElementById('popupOverlay').classList.remove('show');
        }
    </script>

    <?php
    include 'layout/footer.php';
    ?>

    </html>