<?php
// =======================
// KONFIG DATABASE
// =======================
$host   = "localhost";
$dbname = "wedding";
$user   = "root";
$pass   = "";

// =======================
// KONEKSI PDO
// =======================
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
  http_response_code(500);
  die("DB ERROR: " . $e->getMessage());
}

// =======================
// MODE POST? -> INSERT & BALAS JSON
// =======================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // jenis form: existing | new
  $formType  = $_POST['form_type'] ?? 'existing';
  $kehadiran = trim($_POST['kehadiran'] ?? '');

  // validasi kehadiran
  if ($kehadiran !== '1' && $kehadiran !== '2') {
    echo json_encode([
      'success' => false,
      'error'   => 'Status kehadiran tidak valid.'
    ]);
    exit;
  }

  $final_kehadiran = (int) $kehadiran; // 1=hadir,2=tidak

  // =====================================================
  // 1. FORM EXISTING (pilih dari daftar tamu -> ke tabel kehadiran)
  // =====================================================
  if ($formType === 'existing') {
    $guest_id  = $_POST['guest_id']  ?? '';
    $guest_id  = trim($guest_id);

    if (!ctype_digit($guest_id)) {
      echo json_encode([
        'success' => false,
        'error'   => 'ID tamu tidak valid.'
      ]);
      exit;
    }

    $final_tamu_id = (int)$guest_id;

    // Insert ke tabel kehadiran (tamu normal)
    $sql = "INSERT INTO kehadiran (tamu_id, status_hadir)
            VALUES (:tamu_id, :status_hadir)";
    $stmtInsert = $db->prepare($sql);
    $stmtInsert->execute([
      ':tamu_id'      => $final_tamu_id,
      ':status_hadir' => $final_kehadiran
    ]);

    // Ambil data tamu buat ditampilkan
    $qNama = $db->prepare("SELECT nama, asal, jenis_tamu FROM tamu WHERE id = ?");
    $qNama->execute([$final_tamu_id]);
    $rowNama = $qNama->fetch();

    if (!$rowNama) {
      $rowNama = [
        'nama'       => "ID $final_tamu_id",
        'asal'       => '',
        'jenis_tamu' => ''
      ];
    }

    $isVIP = (strtoupper(trim($rowNama['jenis_tamu'])) === 'VIP');
    $displayStatus = ($final_kehadiran === 1) ? "Hadir" : "Tidak Hadir";

    echo json_encode([
      'success'        => true,
      'mode'           => 'existing',
      'tamu_id'        => $final_tamu_id,
      'nama'           => $rowNama['nama'],
      'asal'           => $rowNama['asal'],
      'jenis_tamu'     => $rowNama['jenis_tamu'],
      'is_vip'         => $isVIP,
      'status_text'    => $displayStatus
    ]);
    exit;
  }

  // =====================================================
  // 2. FORM NEW (tamu baru/tidak ada di daftar)
  //    -> KIRIM KE TABEL tamu_other
  // =====================================================
  if ($formType === 'new') {
    $nama_baru  = trim($_POST['nama_baru'] ?? '');
    $asal_baru  = trim($_POST['asal_baru'] ?? '');

    if ($nama_baru === '') {
      echo json_encode([
        'success' => false,
        'error'   => 'Nama tamu harus diisi.'
      ]);
      exit;
    }

    // insert ke tabel tamu_other
    $sqlOther = "INSERT INTO tamu_other (nama, asal, status_hadir, created_at)
                 VALUES (:nama, :asal, :status_hadir, NOW())";
    $stmtOther = $db->prepare($sqlOther);
    $stmtOther->execute([
      ':nama'         => $nama_baru,
      ':asal'         => $asal_baru,
      ':status_hadir' => $final_kehadiran
    ]);
    $newOtherId = (int)$db->lastInsertId();

    $displayStatus = ($final_kehadiran === 1) ? "Hadir" : "Tidak Hadir";

    echo json_encode([
      'success'        => true,
      'mode'           => 'new',
      'tamu_id'        => $newOtherId,   // ini id_tamu dari tamu_other
      'nama'           => $nama_baru,
      'asal'           => $asal_baru,
      'jenis_tamu'     => '',            // memang tidak ada
      'is_vip'         => false,
      'status_text'    => $displayStatus
    ]);
    exit;
  }

  // FORM TYPE tidak dikenali
  echo json_encode([
    'success' => false,
    'error'   => 'Tipe form tidak dikenali.'
  ]);
  exit;
}

// =======================
// JIKA GET -> RENDER HALAMAN
// =======================
$stmtList = $db->query("SELECT id, nama, asal, jenis_tamu FROM tamu ORDER BY nama ASC");
$tamuList = $stmtList->fetchAll();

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
  <!-- kalau offline, ganti ke file lokal -->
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

    /* foto bulat tengah */
    .foto-wrapper {
      display: flex;
      justify-content: center;
      gap: 30px;
      flex-wrap: wrap;
    }

    .weare_box figure {
      width: 190px;
      height: 190px;
      border-radius: 50%;
      overflow: hidden;
      margin: 0 auto;
    }

    .weare_box figure img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      border-radius: 50%;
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
                    <li class="nav-item"><a class="nav-link" href="#guestbook">Buku Tamu</a></li>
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
                <span>Love Wedding </span>
                <h1>Buku Tamu Pernikahan</h1>
                <a href="#guestbook" class="btn btn-light">Isi Buku Tamu</a>
              </div>
            </div>
          </div>
        </div>
      </section>
    </div>
  </header>

  <div class="weare">
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <div class="titlepage">
            <h2>Who We Are</h2>
            <span>Pernikahan adalah perjalanan dua orang yang saling memilih, bukan karena mereka sempurna, tapi karena mereka ingin saling menyempurnakan. Ia adalah janji untuk tetap menggenggam, ketika hari-hari terasa ringan maupun berat; untuk saling mendengarkan, bahkan ketika dunia tak lagi ramah; dan untuk pulang ke orang yang sama, setiap hari, dengan hati yang penuh syukur.</span>
          </div>
        </div>
      </div>
      <div class="row">
        <div class="col-md-10 offset-md-1">
          <div class="foto-wrapper">
            <div class="weare_box">
              <figure><img src="images/foto1.jpeg" alt="#"></figure>
            </div>
            <div class="weare_box">
              <figure><img src="images/foto2.jpg" alt="#"></figure>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <div id="" class="Our">
    <div class="container">
      <div class="row">
        <div class="col-md-12">
          <div class="titlepage">
            <h2>Hafizh & Vicky</h2>
            <span>We are glad to provide these services for your wedding with perfect planning.</span>
          </div>
        </div>
      </div>


      <div class="row justify-content-center">
        <div class="col-lg-8">
          <div class="card shadow-sm border-0">
            <div id="guestbook" class="card-body p-4">
              <h2 class="h4 mb-3">Form Buku Tamu</h2>
              <p class="text-muted mb-3">
                Pilih tamu dari daftar <strong>atau</strong> isi tamu baru jika belum terdaftar.
              </p>

              <ul class="nav nav-tabs mb-3" id="tabTamu" role="tablist">
                <li class="nav-item" role="presentation">
                  <a class="nav-link active" id="tab-existing" data-toggle="tab" href="#pane-existing" role="tab">
                    Pilih dari daftar
                  </a>
                </li>
                <li class="nav-item" role="presentation">
                  <a class="nav-link" id="tab-new" data-toggle="tab" href="#pane-new" role="tab">
                    Tamu baru / tidak ada di daftar
                  </a>
                </li>
              </ul>

              <form id="formBukuTamu" class="needs-validation" novalidate>
                <input type="hidden" name="form_type" id="form_type" value="existing">

                <div class="tab-content" id="tabContentTamu">
                  <div class="tab-pane fade show active" id="pane-existing" role="tabpanel">
                    <div class="form-group mb-3">
                      <label for="namaSelect" class="font-weight-bold">Nama Tamu</label>
                      <select id="namaSelect" name="guest_id" class="form-control" style="width: 100%">
                        <option value="" disabled selected></option>
                        <?php foreach ($tamuList as $row): ?>
                          <?php
                          $isVIP = (strtoupper(trim($row['jenis_tamu'])) === 'VIP');
                          $parts = [];
                          $parts[] = "[ID: " . $row['id'] . "]";
                          $parts[] = $row['nama'];
                          if (!empty($row['asal'])) $parts[] = $row['asal'];
                          if (!empty($row['jenis_tamu'])) {
                            $parts[] = $isVIP ? "VIP ⭐" : $row['jenis_tamu'];
                          }
                          $label = implode(' - ', $parts);
                          ?>
                          <option
                            value="<?= htmlspecialchars($row['id']); ?>"
                            <?= $isVIP ? 'data-vip="1"' : 'data-vip="0"'; ?>
                            data-nama="<?= htmlspecialchars($row['nama']); ?>"
                            data-jenis="<?= htmlspecialchars($row['jenis_tamu']); ?>">
                            <?= htmlspecialchars($label); ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <div class="invalid-feedback">Silakan pilih tamu.</div>
                    </div>
                  </div>

                  <div class="tab-pane fade" id="pane-new" role="tabpanel">
                    <div class="form-group mb-3">
                      <label class="font-weight-bold" for="nama_baru">Nama Tamu Baru</label>
                      <input type="text" id="nama_baru" name="nama_baru" class="form-control" placeholder="Contoh: Pak Suryo / Bu Diah">
                      <div class="invalid-feedback">Nama tamu baru wajib diisi.</div>
                    </div>
                    <div class="form-group mb-3">
                      <label for="asal_baru">Asal / Instansi (opsional)</label>
                      <input type="text" id="asal_baru" name="asal_baru" class="form-control" placeholder="Contoh: Tetangga RT 05">
                    </div>
                  </div>
                </div>

                <div class="form-group mb-4">
                  <label class="font-weight-bold d-block mb-1">Kehadiran</label>
                  <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" id="hadir" name="kehadiran" value="1" class="custom-control-input" required checked />
                    <label class="custom-control-label" for="hadir">Hadir</label>
                  </div>
                  <div class="custom-control custom-radio custom-control-inline">
                    <input type="radio" id="tidak_hadir" name="kehadiran" value="2" class="custom-control-input" required />
                    <label class="custom-control-label" for="tidak_hadir">Tidak Hadir</label>
                  </div>
                  <div class="invalid-feedback d-block">Pilih salah satu.</div>
                </div>

                <div class="d-flex align-items-center gap-2">
                  <button type="submit" class="btn btn-primary mr-1">
                    <i class="fa fa-send"></i> Kirim
                  </button>
                  <button type="reset" class="btn btn-outline-secondary" id="btnReset">
                    Reset
                  </button>
                </div>
              </form>
            </div>
          </div>

        </div>
      </div>
    </div>
  </div>

  <script src="js/jquery.min.js"></script>
  <script src="js/popper.min.js"></script>
  <script src="js/bootstrap.bundle.min.js"></script>
  <!-- kalau offline, ganti ini ke js/select2.min.js -->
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

      // inisiasi select2 kalau ada (supaya gak error kalau CDN mati)
      if ($.fn.select2) {
        $("#namaSelect").select2({
          theme: "bootstrap4",
          placeholder: "Ketik nama tamu...",
          allowClear: true,
          width: "100%",
          minimumInputLength: 1
        });
      }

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

          // === VIP STYLE ===
          if (data.is_vip) {
            Swal.fire({
              icon: "success",
              title: "Tercatat 🙏",
              html: `
                <div style="margin-bottom:12px;">
                  <span style="
                    display:inline-flex;
                    align-items:center;
                    gap:10px;
                    background:#e6b800;
                    color:#000;
                    padding:8px 20px;
                    border-radius:999px;
                    font-weight:700;
                    font-size:15px;
                    text-transform:uppercase;
                    letter-spacing:0.04em;
                    box-shadow:0 6px 14px rgba(0,0,0,.15);
                  ">
                    <span style="font-size:20px;">👑</span>
                    <span>Tamu VIP</span>
                  </span>
                </div>
                <div style="font-size:14px; margin-bottom:4px;">
                  [ID:${data.tamu_id}] ${data.nama} — ${data.status_text}
                </div>
                ${data.asal ? `<div style="font-size:13px; color:#555;">Asal: ${data.asal}</div>` : ``}
              `,
              confirmButtonText: "OK",
              confirmButtonColor: "#e6b800"
            });
          } else {
            // non vip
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
          }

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
