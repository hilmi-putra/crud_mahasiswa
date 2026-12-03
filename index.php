<?php
session_start();
require_once "config.php";

// Fungsi keamanan output HTML
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Membuat token CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi pesan notifikasi
function setFlash($type, $message) {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Proses CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF
    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
    ) {
        setFlash('danger', 'Token keamanan tidak valid.');
        header("Location: index.php");
        exit;
    }

    $action = $_POST['action'] ?? '';

    try {
        // CREATE
        if ($action === 'create' || $action === 'update') {
            $nim = trim($_POST['nim'] ?? '');
            $nama = trim($_POST['nama'] ?? '');
            $jurusan = trim($_POST['jurusan'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($nim === '' || $nama === '' || $jurusan === '') {
                throw new Exception('NIM, nama, dan jurusan wajib diisi.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception('Format email tidak valid.');
            }

            if ($action === 'create') {
                $sql = "INSERT INTO mahasiswa
                        (nim, nama, jurusan, email)
                        VALUES (:nim, :nama, :jurusan, :email)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nim' => $nim,
                    ':nama' => $nama,
                    ':jurusan' => $jurusan,
                    ':email' => $email ?: null
                ]);
                setFlash('success', 'Data mahasiswa berhasil ditambahkan.');
            }
            // UPDATE
            elseif ($action === 'update') {
                $id = (int)($_POST['id'] ?? 0);
                if ($id <= 0) {
                    throw new Exception('ID mahasiswa tidak valid.');
                }
                $sql = "UPDATE mahasiswa SET
                        nim = :nim,
                        nama = :nama,
                        jurusan = :jurusan,
                        email = :email
                        WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':nim' => $nim,
                    ':nama' => $nama,
                    ':jurusan' => $jurusan,
                    ':email' => $email ?: null,
                    ':id' => $id
                ]);
                setFlash('success', 'Data mahasiswa berhasil diperbarui.');
            }
        }
        // DELETE
        elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) {
                throw new Exception('ID mahasiswa tidak valid.');
            }
            $stmt = $pdo->prepare(
                "DELETE FROM mahasiswa WHERE id = :id"
            );
            $stmt->execute([':id' => $id]);
            setFlash('success', 'Data mahasiswa berhasil dihapus.');
        }
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            setFlash('danger', 'NIM sudah terdaftar.');
        } else {
            setFlash('danger', 'Terjadi kesalahan pada database.');
        }
    } catch (Exception $e) {
        setFlash('danger', $e->getMessage());
    }

    header("Location: index.php");
    exit;
}

// READ: Mengambil seluruh data mahasiswa
$stmt = $pdo->query(
    "SELECT * FROM mahasiswa ORDER BY id DESC"
);
$dataMahasiswa = $stmt->fetchAll();

// Mengambil notifikasi
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRUD Mahasiswa</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">
    <!-- DataTables Bootstrap CSS -->
    <link href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css"
          rel="stylesheet">
    <!-- DataTables Responsive Bootstrap CSS -->
    <link rel="stylesheet"
          href="https://cdn.datatables.net/responsive/3.0.3/css/responsive.bootstrap5.min.css">
    <style>
        body {
            background: #f4f6f9;
        }
        .main-container {
            margin-top: 40px;
            margin-bottom: 40px;
        }
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 3px 15px rgba(0,0,0,0.06);
        }
        .table thead th {
            background: #f1f4f9;
            white-space: nowrap;
        }
        .page-title {
            font-weight: 700;
            color: #263445;
        }
    </style>
</head>
<body>
<div class="container main-container">
    <!-- HEADER -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="page-title">Data Mahasiswa</h3>
            <p class="text-muted mb-0">
                Aplikasi CRUD PHP Native, MySQL dan DataTables
            </p>
        </div>
        <button class="btn btn-primary"
                data-bs-toggle="modal"
                data-bs-target="#mahasiswaModal"
                data-mode="create">
            + Tambah Mahasiswa
        </button>
    </div>

    <!-- NOTIFIKASI -->
    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show">
            <?= e($flash['message']) ?>
            <button type="button"
                    class="btn-close"
                    data-bs-dismiss="alert">
            </button>
        </div>
    <?php endif; ?>

    <!-- TABEL DATA -->
    <div class="card">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table id="mahasiswaTable"
                       class="table table-bordered table-hover align-middle w-100">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>NIM</th>
                            <th>Nama Mahasiswa</th>
                            <th>Jurusan</th>
                            <th>Email</th>
                            <th>Tanggal Input</th>
                            <th width="150">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php $no = 1; ?>
                    <?php foreach ($dataMahasiswa as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= e($row['nim']) ?></td>
                            <td><?= e($row['nama']) ?></td>
                            <td><?= e($row['jurusan']) ?></td>
                            <td><?= e($row['email']) ?></td>
                            <td>
                                <?= e($row['created_at']) ?>
                            </td>
                            <td class="text-nowrap">
                                <!-- BUTTON EDIT -->
                                <button type="button"
                                        class="btn btn-warning btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#mahasiswaModal"
                                        data-mode="edit"
                                        data-id="<?= (int)$row['id'] ?>"
                                        data-nim="<?= e($row['nim']) ?>"
                                        data-nama="<?= e($row['nama']) ?>"
                                        data-jurusan="<?= e($row['jurusan']) ?>"
                                        data-email="<?= e($row['email']) ?>">
                                    Edit
                                </button>
                                <!-- BUTTON DELETE -->
                                <form method="POST"
                                      class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                    <input type="hidden"
                                           name="csrf_token"
                                           value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden"
                                           name="action"
                                           value="delete">
                                    <input type="hidden"
                                           name="id"
                                           value="<?= (int)$row['id'] ?>">
                                    <button type="submit"
                                            class="btn btn-danger btn-sm">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- MODAL TAMBAH DAN EDIT -->
<div class="modal fade"
     id="mahasiswaModal"
     tabindex="-1"
     aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" id="mahasiswaForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">
                        Tambah Mahasiswa
                    </h5>
                    <button type="button"
                            class="btn-close"
                            data-bs-dismiss="modal">
                    </button>
                </div>
                <div class="modal-body">
                    <input type="hidden"
                           name="csrf_token"
                           value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden"
                           name="action"
                           id="formAction"
                           value="create">
                    <input type="hidden"
                           name="id"
                           id="id">
                    <div class="mb-3">
                        <label class="form-label">NIM</label>
                        <input type="text"
                               name="nim"
                               id="nim"
                               class="form-control"
                               maxlength="20"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nama Mahasiswa</label>
                        <input type="text"
                               name="nama"
                               id="nama"
                               class="form-control"
                               maxlength="100"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jurusan</label>
                        <input type="text"
                               name="jurusan"
                               id="jurusan"
                               class="form-control"
                               maxlength="100"
                               required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email"
                               name="email"
                               id="email"
                               class="form-control"
                               maxlength="100">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit"
                            class="btn btn-primary"
                            id="btnSubmit">
                        Simpan Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- JAVASCRIPT -->
<!-- jQuery -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- DataTables JS -->
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
<script src="https://cdn.datatables.net/2.1.8/js/dataTables.bootstrap5.min.js"></script>
<!-- DataTables Responsive JS -->
<script src="https://cdn.datatables.net/responsive/3.0.3/js/dataTables.responsive.min.js"></script>
<script src="https://cdn.datatables.net/responsive/3.0.3/js/responsive.bootstrap5.min.js"></script>

<script>
// Inisialisasi DataTables
$(document).ready(function() {
    $('#mahasiswaTable').DataTable({
        language: {
            url: 'https://cdn.datatables.net/plug-ins/2.1.8/i18n/id.json'
        },
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100],
        ordering: true,
        searching: true,
        responsive: true
    });
});

// Pengaturan Modal Tambah dan Edit
document.getElementById('mahasiswaModal')
.addEventListener('show.bs.modal', function(event) {
    const button = event.relatedTarget;
    const form = document.getElementById('mahasiswaForm');
    const isEdit = button && button.dataset.mode === 'edit';

    // Reset form
    form.reset();

    if (isEdit) {
        document.getElementById('modalTitle').innerText =
            'Edit Data Mahasiswa';
        document.getElementById('formAction').value = 'update';
        document.getElementById('id').value =
            button.dataset.id;
        document.getElementById('nim').value =
            button.dataset.nim;
        document.getElementById('nama').value =
            button.dataset.nama;
        document.getElementById('jurusan').value =
            button.dataset.jurusan;
        document.getElementById('email').value =
            button.dataset.email;
        document.getElementById('btnSubmit').innerText =
            'Update Data';
    } else {
        document.getElementById('modalTitle').innerText =
            'Tambah Mahasiswa';
        document.getElementById('formAction').value = 'create';
        document.getElementById('id').value = '';
        document.getElementById('btnSubmit').innerText =
            'Simpan Data';
    }
});
</script>
</body>
</html>
