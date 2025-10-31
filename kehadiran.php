<?php
// ==========================================
// list-kehadiran.php
// ==========================================

// 1. KONEKSI
$host   = "localhost";
$dbname = "wedding";
$user   = "root";
$pass   = "";

try {
    $db = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("DB ERROR: " . $e->getMessage());
}

// 2. PAGINATION
$perPage = 10;

// --- tab 1: kehadiran
$page1 = isset($_GET['page1']) && ctype_digit($_GET['page1']) ? (int)$_GET['page1'] : 1;
if ($page1 < 1) $page1 = 1;
$offset1 = ($page1 - 1) * $perPage;

// --- tab 2: tamu_other
$page2 = isset($_GET['page2']) && ctype_digit($_GET['page2']) ? (int)$_GET['page2'] : 1;
if ($page2 < 1) $page2 = 1;
$offset2 = ($page2 - 1) * $perPage;

// 3. AMBIL DATA TAB 1 (tabel kehadiran)
// Struktur kamu: kehadiran(id_hadir, tamu_id, status_hadir, created_at)
$total1 = (int) $db->query("SELECT COUNT(*) FROM kehadiran")->fetchColumn();

$sql1 = "SELECT k.id_hadir,
                k.tamu_id,
                k.status_hadir,
                k.created_at,
                t.nama,
                t.asal,
                t.jenis_tamu
         FROM kehadiran k
         LEFT JOIN tamu t ON k.tamu_id = t.id
         ORDER BY k.created_at DESC, k.id_hadir DESC
         LIMIT :limit OFFSET :offset";
$stmt1 = $db->prepare($sql1);
$stmt1->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt1->bindValue(':offset', $offset1, PDO::PARAM_INT);
$stmt1->execute();
$rowsKehadiran = $stmt1->fetchAll();

$totalPages1 = max(ceil($total1 / $perPage), 1);

// 4. AMBIL DATA TAB 2 (tabel tamu_other)
// Struktur kamu: tamu_other(id_tamu, nama, asal, status_hadir, created_at)
$total2 = (int) $db->query("SELECT COUNT(*) FROM tamu_other")->fetchColumn();

$sql2 = "SELECT id_tamu,
                nama,
                asal,
                status_hadir,
                created_at
         FROM tamu_other
         ORDER BY created_at DESC, id_tamu DESC
         LIMIT :limit OFFSET :offset";
$stmt2 = $db->prepare($sql2);
$stmt2->bindValue(':limit',  $perPage, PDO::PARAM_INT);
$stmt2->bindValue(':offset', $offset2, PDO::PARAM_INT);
$stmt2->execute();
$rowsOther = $stmt2->fetchAll();

$totalPages2 = max(ceil($total2 / $perPage), 1);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1, maximum-scale=1" />
    <title>Blessed — Buku Tamu Pernikahan</title>

    <link rel="stylesheet" href="css/bootstrap.min.css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/@ttskch/select2-bootstrap4-theme@1.5.2/dist/select2-bootstrap4.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet" />

    <link rel="stylesheet" href="css/style.css" />
    <link rel="stylesheet" href="css/responsive.css" />
    <link rel="icon" href="images/fevicon.png" type="image/gif" />
    <link rel="stylesheet" href="css/jquery.mCustomScrollbar.min.css" />
    <link rel="stylesheet" href="https://netdna.bootstrapcdn.com/font-awesome/4.0.3/css/font-awesome.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/fancybox/2.1.5/jquery.fancybox.min.css" media="screen" />

    <style>
        body {
            font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif;
        }

        #guestbook {
            background-color: #fafafa;
        }

        .card {
            border-radius: 1rem;
        }

        .select2-container--bootstrap4 .select2-selection--single {
            height: calc(2.25rem + 2px) !important;
            line-height: calc(2.25rem + 2px) !important;
            padding: 0.375rem 2rem 0.375rem 0.75rem;
            border: 1px solid #ced4da;
            border-radius: 0.25rem;
        }

        .select2-container--bootstrap4 .select2-selection--single .select2-selection__rendered {
            line-height: 1.5 !important;
            padding-left: 0;
            color: #495057;
        }

        .select2-container--bootstrap4 .select2-selection--single .select2-selection__arrow {
            position: absolute;
            top: 50%;
            right: 0.75rem;
            width: 16px;
            height: 16px;
            transform: translateY(-50%);
        }

        .loader_bg {
            display: none !important;
        }

        .nav-tabs .nav-link {
            border: none;
        }

        .nav-tabs .nav-link.active {
            background: #fff;
            border-bottom: 2px solid #007bff;
        }
    </style>
</head>

<body class="main-layout">
    <div class="loader_bg">
        <div class="loader"><img src="images/loading.gif" alt="#" /></div>
    </div>

    <header>
        <div class="head_top">
            <div class="container">
                <div class="header">
                    <div class="row">
                        <div class="col-xl-3 col-lg-3 col-md-3 col-sm-3 col logo_section">
                            <div class="full">
                                <div class="center-desk">
                                    <div class="logo">
                                        <a href="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
                                            <img src="images/hafi.png" alt="#" />
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-xl-9 col-lg-9 col-md-9 col-sm-9">
                            <nav class="navigation navbar navbar-expand-md navbar-dark">
                                <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarsExample04">
                                    <span class="navbar-toggler-icon"></span>
                                </button>
                                <div class="collapse navbar-collapse" id="navbarsExample04">
                                    <ul class="navbar-nav mr-auto">
                                        <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                                        <li class="nav-item"><a class="nav-link" href="index.php">Buku Tamu</a></li>
                                        <li class="nav-item"><a class="nav-link" href="kehadiran.php">Kehadiran Tamu</a></li>
                                    </ul>
                                </div>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>



            <section class="banner_main">
                <div class="container">
                    <div class="row d_flex">
                        <div class="col-md-12">
                            <div class="text-bg text-center">
                                <span>DAFTAR KEHADIRAN</span>

                            </div>
                            <div class="container">


                                <div class="card shadow-sm border-0">
                                    <div class="card-body p-0">
                                        <!-- Tabs -->
                                        <ul class="nav nav-tabs px-3 pt-3" id="listTamuTabs" role="tablist">
                                            <li class="nav-item">
                                                <a class="nav-link active" id="tab-kehadiran" data-toggle="tab" href="#pane-kehadiran" role="tab">
                                                    Daftar <strong>Tamu Diundang</strong> (<?= $total1; ?>)
                                                </a>
                                            </li>
                                            <li class="nav-item">
                                                <a class="nav-link" id="tab-other" data-toggle="tab" href="#pane-other" role="tab">
                                                    Daftar <strong>Tamu Tambahan</strong> (<?= $total2; ?>)
                                                </a>
                                            </li>
                                        </ul>

                                        <div class="tab-content">

                                            <!-- TAB 1 -->
                                            <div class="tab-pane fade show active" id="pane-kehadiran" role="tabpanel" aria-labelledby="tab-kehadiran">
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-sm mb-0 ml-3 mr-3">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="width:50px;">No.</th>
                                                                <th>Nama</th>
                                                                <th>Asal</th>
                                                                <th>Jenis</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php if (count($rowsKehadiran) === 0): ?>
                                                                <tr>
                                                                    <td colspan="6" class="text-center text-muted">Belum ada kehadiran.</td>
                                                                </tr>
                                                            <?php else: ?>
                                                                <?php
                                                                $no = $offset1 + 1;
                                                                foreach ($rowsKehadiran as $row):
                                                                    $isVIP = (strtoupper(trim($row['jenis_tamu'] ?? '')) === 'VIP');
                                                                ?>
                                                                    <tr>
                                                                        <td><?= $no++; ?></td>
                                                                        <td>
                                                                            <?= htmlspecialchars($row['nama'] ?? ''); ?>
                                                                            <?php if ($isVIP): ?>
                                                                                <span class="badge badge-warning">VIP</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                        <td><?= htmlspecialchars($row['asal'] ?? ''); ?></td>
                                                                        <td><?= htmlspecialchars($row['jenis_tamu'] ?? ''); ?></td>
                                                                        <td>
                                                                            <?php if ((int)$row['status_hadir'] === 1): ?>
                                                                                <span class="badge badge-success">Hadir</span>
                                                                            <?php else: ?>
                                                                                <span class="badge badge-secondary">Tidak Hadir</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <!-- Pagination tab 1 -->
                                                <nav class="p-2">
                                                    <ul class="pagination pagination-sm mb-0">
                                                        <?php for ($i = 1; $i <= $totalPages1; $i++): ?>
                                                            <?php $link = '?page1=' . $i . '&page2=' . $page2 . '#pane-kehadiran'; ?>
                                                            <li class="page-item <?= ($i === $page1) ? 'active' : ''; ?>">
                                                                <a class="page-link" href="<?= $link; ?>"><?= $i; ?></a>
                                                            </li>
                                                        <?php endfor; ?>
                                                    </ul>
                                                </nav>
                                            </div>

                                            <!-- TAB 2 -->
                                            <div class="tab-pane fade" id="pane-other" role="tabpanel" aria-labelledby="tab-other">
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-sm mb-0 ml-3 mr-3">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th style="width:50px;">#</th>
                                                                <th>Nama</th>
                                                                <th>Asal</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php if (count($rowsOther) === 0): ?>
                                                                <tr>
                                                                    <td colspan="5" class="text-center text-muted">Belum ada tamu lainnya.</td>
                                                                </tr>
                                                            <?php else: ?>
                                                                <?php
                                                                $no2 = $offset2 + 1;
                                                                foreach ($rowsOther as $row):
                                                                ?>
                                                                    <tr>
                                                                        <td><?= $no2++; ?></td>
                                                                        <td><?= htmlspecialchars($row['nama'] ?? ''); ?></td>
                                                                        <td><?= htmlspecialchars($row['asal'] ?? ''); ?></td>
                                                                        <td>
                                                                            <?php if ((int)$row['status_hadir'] === 1): ?>
                                                                                <span class="badge badge-success">Hadir</span>
                                                                            <?php else: ?>
                                                                                <span class="badge badge-secondary">Tidak Hadir</span>
                                                                            <?php endif; ?>
                                                                        </td>
                                                                    </tr>
                                                                <?php endforeach; ?>
                                                            <?php endif; ?>
                                                        </tbody>
                                                    </table>
                                                </div>

                                                <!-- Pagination tab 2 -->
                                                <nav class="p-2">
                                                    <ul class="pagination pagination-sm mb-0">
                                                        <?php for ($i = 1; $i <= $totalPages2; $i++): ?>
                                                            <?php $link = '?page1=' . $page1 . '&page2=' . $i . '#pane-other'; ?>
                                                            <li class="page-item <?= ($i === $page2) ? 'active' : ''; ?>">
                                                                <a class="page-link" href="<?= $link; ?>"><?= $i; ?></a>
                                                            </li>
                                                        <?php endfor; ?>
                                                    </ul>
                                                </nav>
                                            </div>

                                        </div><!-- /.tab-content -->
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>
                </div>
            </section>
        </div>
    </header>





    <script src="js/jquery.min.js"></script>
    <script src="js/popper.min.js"></script>
    <script src="js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/jquery.mCustomScrollbar.concat.min.js"></script>
    <script src="js/custom.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fancybox/2.1.5/jquery.fancybox.min.js"></script>

    <script>
        (function() {
            const form = document.getElementById("formBukuTamu");
            const btnReset = document.getElementById("btnReset");
            const inputFormType = document.getElementById("form_type");
            const namaBaru = document.getElementById("nama_baru");

            $("#namaSelect").select2({
                theme: "bootstrap4",
                placeholder: "Ketik nama tamu...",
                allowClear: true,
                width: "100%",
                minimumInputLength: 1
            });

            // ganti tipe form saat pindah tab
            $('#tab-existing').on('shown.bs.tab', function() {
                inputFormType.value = 'existing';
                if (namaBaru) namaBaru.removeAttribute('required');
            });
            $('#tab-new').on('shown.bs.tab', function() {
                inputFormType.value = 'new';
                if (namaBaru) namaBaru.setAttribute('required', 'required');
            });

            // reset
            btnReset.addEventListener("click", function() {
                $('#tab-existing').tab('show');
                inputFormType.value = 'existing';

                $("#namaSelect").val(null).trigger("change");
                document.getElementById("hadir").checked = true;
                form.classList.remove("was-validated");

                if (namaBaru) namaBaru.value = '';
                const asalBaru = document.getElementById('asal_baru');
                if (asalBaru) asalBaru.value = '';
            });

            // submit
            form.addEventListener("submit", async function(e) {
                e.preventDefault();

                const currentFormType = inputFormType.value;
                if (currentFormType === 'existing') {
                    const val = $("#namaSelect").val();
                    if (!val) {
                        form.classList.add("was-validated");
                        Swal.fire({
                            icon: "warning",
                            title: "Nama belum dipilih",
                            text: "Silakan pilih salah satu tamu dari daftar."
                        });
                        return;
                    }
                } else if (currentFormType === 'new') {
                    if (!namaBaru.value.trim()) {
                        form.classList.add("was-validated");
                        Swal.fire({
                            icon: "warning",
                            title: "Nama belum diisi",
                            text: "Silakan isi nama tamu baru."
                        });
                        return;
                    }
                }

                if (!form.checkValidity()) {
                    e.stopPropagation();
                    form.classList.add("was-validated");
                    return;
                }

                const fd = new FormData(form);

                try {
                    const res = await fetch("<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>", {
                        method: "POST",
                        body: fd
                    });

                    const data = await res.json();

                    if (!data.success) {
                        Swal.fire({
                            icon: "error",
                            title: "Gagal",
                            text: data.error || "Terjadi kesalahan saat menyimpan."
                        });
                        return;
                    }

                    // teks konfirmasi
                    let line = `[ID:${data.tamu_id}] ${data.nama} — ${data.status_text}`;
                    if (data.asal) {
                        line += ` — ${data.asal}`;
                    }

                    Swal.fire({
                        icon: "success",
                        title: "Tercatat 🙏",
                        html: line,
                        confirmButtonText: "OK"
                    });

                    // reset
                    form.reset();
                    $('#tab-existing').tab('show');
                    inputFormType.value = 'existing';

                    $("#namaSelect").val(null).trigger("change");
                    document.getElementById("hadir").checked = true;
                    form.classList.remove("was-validated");

                } catch (err) {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: "Tidak dapat terhubung ke server."
                    });
                }
            });
        })();
    </script>
</body>

</html>