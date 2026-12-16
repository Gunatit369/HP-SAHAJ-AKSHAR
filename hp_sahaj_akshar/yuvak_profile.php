<?php
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if (file_exists(__DIR__ . '/config/db.php') && file_exists(__DIR__ . '/config/auth.php')) {
    require_once __DIR__ . '/config/db.php';
    require_once __DIR__ . '/config/auth.php';
    if (function_exists('requirePermission')) {
        requirePermission($pdo, 'manage_yuvak');
    }
    if (function_exists('verifyCsrf')) {
        verifyCsrf();
    }
} else {
    $host = '127.0.0.1';
    $db   = 'hp_sahaj_akshar';
    $user = 'root';
    $pass = '';
    $charset = 'utf8mb4';
    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
        die("Database Connection Failed: " . htmlspecialchars($e->getMessage()));
    }
    if (!function_exists('getSetting')) {
        function getSetting(PDO $pdo, string $key, string $default = ''): string {
            return $default;
        }
    }
}

$uploadDir = __DIR__ . '/assets/uploads/profiles/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0775, true);
}

$contactNames = [
    'Zeel Bhai',
    'Paras Bhai',
    'Aksh Bhai',
    'Manjit Bhai',
    'Sujit Bhai',
    'Ajay Bhai',
    'Kishan Bhai',
    'Krutik Bhai',
    'Bhailu Bhai OR Yash Bhai',
    'Vraj Bhai',
    'Abhishek Bhai'
];

$eduTypes = [
    'School',
    'Diploma',
    'Engineering',
    'Job',
    'Other',
    'Business',
    'Life Sciences',
    'Medicine',
    'Commerce'
];

function saveYuvakProfilePhoto(array $file, ?string $existingPath, string $uploadDir): ?string {
    if (empty($file['name']) || (isset($file['error']) && (int)$file['error'] === UPLOAD_ERR_NO_FILE)) {
        return $existingPath;
    }
    if (isset($file['error']) && (int)$file['error'] !== UPLOAD_ERR_OK) {
        return $existingPath;
    }

    $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!in_array($mime, $allowedMime, true) || (int)$file['size'] > 3 * 1024 * 1024) {
        return $existingPath;
    }

    switch ($mime) {
        case 'image/png':
            $ext = 'png';
            break;
        case 'image/webp':
            $ext = 'webp';
            break;
        default:
            $ext = 'jpg';
            break;
    }

    $fileName = 'profile_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $targetPath = $uploadDir . $fileName;

    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        if ($existingPath && file_exists(__DIR__ . '/' . $existingPath)) {
            @unlink(__DIR__ . '/' . $existingPath);
        }
        return 'assets/uploads/profiles/' . $fileName;
    }

    return $existingPath;
}

$error = '';
$editRow = null;
$viewRow = null;

if (isset($_GET['edit']) && ctype_digit((string)$_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM yuvak_profiles WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editRow = $stmt->fetch() ?: null;
}

if (isset($_GET['view']) && ctype_digit((string)$_GET['view'])) {
    $stmt = $pdo->prepare("SELECT * FROM yuvak_profiles WHERE id = ?");
    $stmt->execute([(int)$_GET['view']]);
    $viewRow = $stmt->fetch() ?: null;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die("Security Error: Invalid CSRF Token.");
    }

    $action = $_POST['action'] ?? 'save';

    if ($action === 'delete') {
        $delId = (int)($_POST['id'] ?? 0);
        if ($delId > 0) {
            $pStmt = $pdo->prepare("SELECT photo_path FROM yuvak_profiles WHERE id = ?");
            $pStmt->execute([$delId]);
            $oldPhoto = $pStmt->fetchColumn();
            if ($oldPhoto && file_exists(__DIR__ . '/' . $oldPhoto)) {
                @unlink(__DIR__ . '/' . $oldPhoto);
            }
            $pdo->prepare("DELETE FROM yuvak_profiles WHERE id = ?")->execute([$delId]);
            header("Location: yuvak_profile.php?status=deleted");
            exit;
        }
    }

    $id                = !empty($_POST['id']) ? (int)$_POST['id'] : 0;
    $contactName       = trim($_POST['contact_name'] ?? '');
    $yuvakName         = trim($_POST['yuvak_name'] ?? '');
    $fatherName        = trim($_POST['father_name'] ?? '');
    $surname           = trim($_POST['surname'] ?? '');
    $fullName          = trim(preg_replace('/\s+/', ' ', "$yuvakName $fatherName $surname"));
    $dob               = !empty($_POST['date_of_birth']) ? $_POST['date_of_birth'] : null;
    $phone             = trim($_POST['phone'] ?? '');
    $address           = trim($_POST['address'] ?? '');
    $cityVillage       = trim($_POST['city_village'] ?? '');
    $pinCode           = trim($_POST['pin_code'] ?? '');
    $state             = trim($_POST['state'] ?? '');
    $country           = trim($_POST['country'] ?? 'India');
    $educationType     = trim($_POST['education_type'] ?? '');
    $educationCategory = trim($_POST['education_category'] ?? '');
    $eduDescription    = trim($_POST['edu_description'] ?? '');
    $eduYear           = trim($_POST['edu_year'] ?? '');
    $eduLastGrade      = trim($_POST['edu_last_grade'] ?? '');

    if ($yuvakName === '' || $fatherName === '' || $surname === '' || $phone === '') {
        $error = "Please enter Yuvak Name, Father Name, Surname, and Phone Number.";
    } else {
        $dupSql = $id > 0
            ? "SELECT id FROM yuvak_profiles WHERE full_name = ? AND phone = ? AND id != ?"
            : "SELECT id FROM yuvak_profiles WHERE full_name = ? AND phone = ?";
        $dupStmt = $pdo->prepare($dupSql);
        $dupStmt->execute($id > 0 ? [$fullName, $phone, $id] : [$fullName, $phone]);

        if ($dupStmt->fetch()) {
            $error = "Single data entry only: A profile with this Name and Phone Number already exists.";
        } else {
            $existingPhoto = null;
            if ($id > 0) {
                $eStmt = $pdo->prepare("SELECT photo_path FROM yuvak_profiles WHERE id = ?");
                $eStmt->execute([$id]);
                $existingPhoto = $eStmt->fetchColumn() ?: null;
            }
            $photoPath = saveYuvakProfilePhoto($_FILES['photo'] ?? [], $existingPhoto, $uploadDir);

            if ($id > 0) {
                $sql = "UPDATE yuvak_profiles SET
                    full_name = ?, phone = ?, photo_path = ?, contact_name = ?,
                    yuvak_name = ?, father_name = ?, surname = ?, date_of_birth = ?,
                    address = ?, city_village = ?, pin_code = ?, state = ?, country = ?,
                    education_type = ?, education_category = ?, edu_description = ?,
                    edu_year = ?, edu_last_grade = ?
                    WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $fullName, $phone, $photoPath, $contactName,
                    $yuvakName, $fatherName, $surname, $dob,
                    $address, $cityVillage, $pinCode, $state, $country,
                    $educationType, $educationCategory, $eduDescription,
                    $eduYear, $eduLastGrade, $id
                ]);
                header("Location: yuvak_profile.php?status=updated");
                exit;
            } else {
                $sql = "INSERT INTO yuvak_profiles (
                    full_name, phone, photo_path, contact_name,
                    yuvak_name, father_name, surname, date_of_birth,
                    address, city_village, pin_code, state, country,
                    education_type, education_category, edu_description,
                    edu_year, edu_last_grade
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    $fullName, $phone, $photoPath, $contactName,
                    $yuvakName, $fatherName, $surname, $dob,
                    $address, $cityVillage, $pinCode, $state, $country,
                    $educationType, $educationCategory, $eduDescription,
                    $eduYear, $eduLastGrade
                ]);
                header("Location: yuvak_profile.php?status=saved");
                exit;
            }
        }
    }
}

$searchQ = trim($_GET['q'] ?? '');
$filterContact = trim($_GET['contact'] ?? '');

$listSql = "SELECT * FROM yuvak_profiles WHERE 1=1";
$listParams = [];

if ($searchQ !== '') {
    $listSql .= " AND (full_name LIKE ? OR phone LIKE ? OR city_village LIKE ? OR education_type LIKE ? OR education_category LIKE ?)";
    $like = '%' . $searchQ . '%';
    array_push($listParams, $like, $like, $like, $like, $like);
}
if ($filterContact !== '') {
    $listSql .= " AND contact_name = ?";
    $listParams[] = $filterContact;
}
$listSql .= " ORDER BY id DESC";

$listStmt = $pdo->prepare($listSql);
$listStmt->execute($listParams);
$profiles = $listStmt->fetchAll();

$siteTitle = getSetting($pdo, 'site_title', 'HP SAHAJ AKSHAR');
$f = function(string $key, string $default = '') use ($editRow): string {
    return htmlspecialchars($editRow[$key] ?? $default);
};
$previewSrc = !empty($editRow['photo_path'])
    ? htmlspecialchars($editRow['photo_path'])
    : 'https://via.placeholder.com/160x160?text=Photo+Show';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteTitle) ?> — Yuvak Profile</title>
    <script>
        (function() {
            if (localStorage.getItem('sahaj_cream_theme') === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
            }
        })();
    </script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <?php if (file_exists(__DIR__ . '/assets/css/style.css')): ?>
        <link href="assets/css/style.css" rel="stylesheet">
    <?php endif; ?>
    <style>
        :root {
            --cream-bg: #fbf6ee;
            --cream-alt: #f3eadc;
            --cream-card: rgba(255, 252, 247, 0.94);
            --cream-elev: #fffdf9;
            --cream-input: #f7f1e7;
            --cream-text: #1e1915;
            --cream-sub: #5e5348;
            --cream-muted: #8a7d6f;
            --cream-border: rgba(214, 193, 165, 0.7);
            --cream-accent: #c26d1f;
            --cream-accent-2: #d97706;
            --cream-glow: rgba(194, 109, 31, 0.25);
            --ease-smooth: cubic-bezier(0.22, 1, 0.36, 1);
            --ease-spring: cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        [data-theme="dark"], body.dark-mode {
            --cream-bg: #120e0b;
            --cream-alt: #1b1511;
            --cream-card: rgba(31, 24, 19, 0.92);
            --cream-elev: #261d17;
            --cream-input: #18120e;
            --cream-text: #f6efe4;
            --cream-sub: #d5c6b4;
            --cream-muted: #9e8d7a;
            --cream-border: rgba(245, 222, 188, 0.15);
            --cream-accent: #e08227;
            --cream-accent-2: #fbbf24;
            --cream-glow: rgba(245, 158, 11, 0.3);
        }

        * { font-family: 'Plus Jakarta Sans', sans-serif; box-sizing: border-box; }

        body {
            background-color: var(--cream-bg);
            background-image:
                radial-gradient(at 8% 5%, rgba(217, 119, 6, 0.1) 0px, transparent 48%),
                radial-gradient(at 92% 90%, rgba(194, 109, 31, 0.1) 0px, transparent 50%);
            color: var(--cream-text);
            min-height: 100vh;
            transition: background-color 0.35s var(--ease-smooth), color 0.35s var(--ease-smooth);
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-wrap { animation: fadeUp 0.45s var(--ease-smooth) both; }

        .owner-banner {
            background: linear-gradient(135deg, #231912 0%, #3b2616 55%, #7c2d12 100%);
            color: #fffaf2;
            border-radius: 22px;
            padding: 20px 26px;
            box-shadow: 0 14px 30px rgba(28, 19, 12, 0.18);
            border: 1px solid rgba(251, 191, 36, 0.22);
        }

        .profile-surface {
            background: var(--cream-card);
            backdrop-filter: blur(14px);
            border: 1px solid var(--cream-border);
            border-radius: 22px;
            box-shadow: 0 12px 28px -8px rgba(30, 25, 21, 0.08);
            transition: transform 0.3s var(--ease-spring), box-shadow 0.3s var(--ease-smooth), border-color 0.3s ease;
        }

        .profile-card-item {
            background: var(--cream-elev);
            border: 1px solid var(--cream-border);
            border-radius: 20px;
            box-shadow: 0 8px 22px -6px rgba(30, 25, 21, 0.07);
            transition: transform 0.3s var(--ease-spring), box-shadow 0.3s var(--ease-smooth), border-color 0.3s ease;
        }

        .profile-card-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 18px 34px -10px var(--cream-glow);
            border-color: var(--cream-accent-2);
        }

        .section-heading {
            font-size: 0.85rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: var(--cream-accent);
            border-bottom: 1px solid var(--cream-border);
            padding-bottom: 8px;
            margin-bottom: 16px;
        }

        .form-control, .form-select {
            background-color: var(--cream-input);
            color: var(--cream-text);
            border: 1.5px solid var(--cream-border);
            border-radius: 12px;
            padding: 10px 14px;
            transition: all 0.24s var(--ease-smooth);
        }

        .form-control::placeholder { color: var(--cream-muted); }

        .form-control:hover, .form-select:hover { border-color: var(--cream-accent-2); }

        .form-control:focus, .form-select:focus {
            background-color: var(--cream-elev);
            color: var(--cream-text);
            border-color: var(--cream-accent);
            box-shadow: 0 0 0 4px var(--cream-glow);
        }

        .btn {
            border-radius: 12px;
            font-weight: 600;
            transition: transform 0.22s var(--ease-spring), box-shadow 0.25s var(--ease-smooth);
        }

        .btn:hover { transform: translateY(-2px); }

        .btn-cream-primary {
            background: linear-gradient(135deg, var(--cream-accent) 0%, var(--cream-accent-2) 100%);
            border: none;
            color: #fff;
            box-shadow: 0 8px 18px -4px var(--cream-glow);
        }

        .btn-cream-primary:hover { color: #fff; box-shadow: 0 12px 24px -5px var(--cream-glow); }

        .theme-chip {
            background: rgba(255, 250, 242, 0.14);
            color: #fffaf2;
            border: 1px solid rgba(255, 250, 242, 0.25);
            border-radius: 999px;
            padding: 7px 14px;
            font-size: 0.82rem;
            font-weight: 700;
            cursor: pointer;
            transition: transform 0.22s var(--ease-spring), background-color 0.25s ease;
        }

        .theme-chip:hover { transform: translateY(-2px); background: rgba(255, 250, 242, 0.22); }

        .photo-box {
            background: var(--cream-input);
            border: 1.5px dashed var(--cream-border);
            border-radius: 18px;
            padding: 16px;
        }

        .text-muted { color: var(--cream-sub) !important; }
    </style>
</head>
<body>
<script>
    if (localStorage.getItem('sahaj_cream_theme') === 'dark') {
        document.body.classList.add('dark-mode');
    }
</script>

<div class="container py-4 page-wrap">

    <div class="owner-banner d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-3 d-flex align-items-center justify-content-center shadow"
                 style="width:48px;height:48px;background:linear-gradient(135deg,#f59e0b,#ea580c);">
                <i class="bi bi-person-vcard-fill fs-4 text-white"></i>
            </div>
            <div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <h4 class="fw-bold mb-0"><?= htmlspecialchars($siteTitle) ?></h4>
                    <span class="badge bg-danger">OWNER HEADER</span>
                </div>
                <small class="opacity-75">Yuvak Profile • Single Data Entry • Create, View, Edit &amp; Delete</small>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" id="toggleCreamBtn" class="theme-chip">
                <i class="bi bi-moon-stars-fill me-1" id="creamIcon"></i>
                <span id="creamText">Cream Dark</span>
            </button>
            <?php if (file_exists(__DIR__ . '/index.php')): ?>
                <a href="index.php" class="btn btn-sm btn-outline-light">Dashboard</a>
            <?php endif; ?>
            <?php if ($editRow || $viewRow): ?>
                <a href="yuvak_profile.php" class="btn btn-sm btn-warning text-dark">
                    <i class="bi bi-plus-circle me-1"></i>New Profile
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if (isset($_GET['status']) && $_GET['status'] === 'saved'): ?>
        <div class="alert alert-success rounded-3">Yuvak profile saved successfully!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] === 'updated'): ?>
        <div class="alert alert-success rounded-3">Yuvak profile updated successfully!</div>
    <?php elseif (isset($_GET['status']) && $_GET['status'] === 'deleted'): ?>
        <div class="alert alert-info rounded-3">Yuvak profile deleted successfully!</div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger rounded-3"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($viewRow):
        $vLoc = array_filter([
            $viewRow['address'] ?? '',
            $viewRow['city_village'] ?? '',
            $viewRow['pin_code'] ?? '',
            $viewRow['state'] ?? '',
            $viewRow['country'] ?? ''
        ]);
    ?>
    <div class="profile-surface p-4 mb-4">
        <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3" style="border-color:var(--cream-border)!important;">
            <h5 class="fw-bold mb-0"><i class="bi bi-person-lines-fill me-2" style="color:var(--cream-accent);"></i>Yuvak Profile Details</h5>
            <div class="d-flex gap-2">
                <a href="yuvak_profile.php?edit=<?= (int)$viewRow['id'] ?>" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-pencil-square me-1"></i>Edit
                </a>
                <a href="yuvak_profile.php" class="btn btn-sm btn-outline-secondary">Close</a>
            </div>
        </div>
        <div class="row g-4 align-items-center">
            <div class="col-md-3 text-center">
                <img src="<?= !empty($viewRow['photo_path']) ? htmlspecialchars($viewRow['photo_path']) : 'https://via.placeholder.com/160x160?text=Photo+Show' ?>"
                     alt="Photo show image" class="rounded-4 border shadow-sm" style="width:150px;height:150px;object-fit:cover;">
                <div class="mt-2">
                    <span class="badge bg-info text-dark"><?= htmlspecialchars($viewRow['contact_name'] ?: '-') ?></span>
                </div>
            </div>
            <div class="col-md-9">
                <div class="row g-2 small">
                    <div class="col-md-12"><strong>Contact Name:</strong> <?= htmlspecialchars($viewRow['contact_name'] ?: '-') ?></div>
                    <div class="col-md-4"><strong>Yuvak Name:</strong> <?= htmlspecialchars($viewRow['yuvak_name']) ?></div>
                    <div class="col-md-4"><strong>Father Name:</strong> <?= htmlspecialchars($viewRow['father_name']) ?></div>
                    <div class="col-md-4"><strong>Surname:</strong> <?= htmlspecialchars($viewRow['surname']) ?></div>
                    <div class="col-md-6"><strong>Date of Birth:</strong> <?= htmlspecialchars($viewRow['date_of_birth'] ?: '-') ?></div>
                    <div class="col-md-6"><strong>Phone Number:</strong> <?= htmlspecialchars($viewRow['phone']) ?></div>
                    <div class="col-md-12"><strong>Full Address:</strong> <?= htmlspecialchars(!empty($vLoc) ? implode(', ', $vLoc) : '-') ?></div>
                    <div class="col-md-3"><strong>City / Village:</strong> <?= htmlspecialchars($viewRow['city_village'] ?: '-') ?></div>
                    <div class="col-md-3"><strong>Pin Code:</strong> <?= htmlspecialchars($viewRow['pin_code'] ?: '-') ?></div>
                    <div class="col-md-3"><strong>State:</strong> <?= htmlspecialchars($viewRow['state'] ?: '-') ?></div>
                    <div class="col-md-3"><strong>Country:</strong> <?= htmlspecialchars($viewRow['country'] ?: 'India') ?></div>
                    <div class="col-md-6"><strong>Education:</strong> <?= htmlspecialchars($viewRow['education_type'] ?: '-') ?></div>
                    <div class="col-md-6"><strong>Education Category:</strong> <?= htmlspecialchars($viewRow['education_category'] ?: '-') ?></div>
                    <div class="col-md-12"><strong>Edu Description:</strong> <?= htmlspecialchars($viewRow['edu_description'] ?: '-') ?></div>
                    <div class="col-md-6"><strong>Edu Year:</strong> <?= htmlspecialchars($viewRow['edu_year'] ?: '-') ?></div>
                    <div class="col-md-6"><strong>Edu Last Grade:</strong> <?= htmlspecialchars($viewRow['edu_last_grade'] ?: '-') ?></div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="profile-surface p-4 mb-4">
        <h5 class="fw-bold mb-4">
            <i class="bi bi-person-plus-fill me-2" style="color:var(--cream-accent);"></i>
            <?= $editRow ? 'Edit Yuvak Profile' : 'Create Yuvak Profile' ?>
        </h5>

        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
            <input type="hidden" name="action" value="save">
            <?php if ($editRow): ?>
                <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
            <?php endif; ?>

            <div class="row g-4 align-items-center mb-4">
                <div class="col-md-3 text-center">
                    <div class="photo-box">
                        <img id="photoPreview" src="<?= $previewSrc ?>"
                             alt="Photo show image" class="rounded-4 mb-2 border shadow-sm"
                             style="width:140px;height:140px;object-fit:cover;">
                        <div class="small fw-semibold text-muted mb-2">Photo show image</div>
                        <input type="file" name="photo" id="photoInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                    </div>
                </div>

                <div class="col-md-9">
                    <div class="section-heading">Personal &amp; Contact Details</div>
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label class="form-label small fw-semibold">Contact Name</label>
                            <select name="contact_name" class="form-select">
                                <option value="">Select Contact Name</option>
                                <?php foreach ($contactNames as $cn): ?>
                                    <option value="<?= htmlspecialchars($cn) ?>" <?= ($editRow['contact_name'] ?? '') === $cn ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($cn) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Yuvak Name *</label>
                            <input type="text" name="yuvak_name" class="form-control" value="<?= $f('yuvak_name') ?>" placeholder="Yuvak Name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Father Name *</label>
                            <input type="text" name="father_name" class="form-control" value="<?= $f('father_name') ?>" placeholder="Father Name" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Surname *</label>
                            <input type="text" name="surname" class="form-control" value="<?= $f('surname') ?>" placeholder="Surname" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?= $f('date_of_birth') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Phone Number *</label>
                            <input type="text" name="phone" class="form-control" value="<?= $f('phone') ?>" placeholder="Phone Number" required>
                        </div>
                    </div>
                </div>
            </div>

            <div class="section-heading">Address &amp; Location</div>
            <div class="row g-3 mb-4">
                <div class="col-md-12">
                    <label class="form-label small fw-semibold">Address</label>
                    <input type="text" name="address" class="form-control" value="<?= $f('address') ?>" placeholder="Address">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">City / Village</label>
                    <input type="text" name="city_village" class="form-control" value="<?= $f('city_village') ?>" placeholder="City / Village">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Pin Code</label>
                    <input type="text" name="pin_code" class="form-control" value="<?= $f('pin_code') ?>" placeholder="Pin Code">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">State</label>
                    <input type="text" name="state" class="form-control" value="<?= $f('state') ?>" placeholder="State">
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Country</label>
                    <input type="text" name="country" class="form-control" value="<?= $f('country', 'India') ?>" placeholder="Country">
                </div>
            </div>

            <div class="section-heading">Education Details</div>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Select Education</label>
                    <select name="education_type" id="eduTypeSelect" class="form-select">
                        <option value="">Select Education</option>
                        <?php foreach ($eduTypes as $et): ?>
                            <option value="<?= $et ?>" <?= ($editRow['education_type'] ?? '') === $et ? 'selected' : '' ?>>
                                <?= $et ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Select Education Category</label>
                    <select name="education_category" id="eduCatSelect" class="form-select" data-selected="<?= $f('education_category') ?>">
                        <option value="">Select Education Category</option>
                    </select>
                </div>
                <div class="col-md-12">
                    <label class="form-label small fw-semibold">Education Description</label>
                    <textarea name="edu_description" class="form-control" rows="2" placeholder="Edu description..."><?= $f('edu_description') ?></textarea>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Edu Year</label>
                    <input type="text" name="edu_year" class="form-control" value="<?= $f('edu_year') ?>" placeholder="Edu Year">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Edu Last Grade</label>
                    <input type="text" name="edu_last_grade" class="form-control" value="<?= $f('edu_last_grade') ?>" placeholder="Edu Last Grade">
                </div>
            </div>

            <button type="submit" class="btn btn-cream-primary px-4 py-2">
                <i class="bi bi-check2-circle me-1"></i>
                <?= $editRow ? 'Update Profile' : 'Save Profile' ?>
            </button>
        </form>
    </div>

    <div class="profile-surface p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
            <div>
                <h5 class="fw-bold mb-0"><i class="bi bi-grid-3x3-gap-fill me-2" style="color:var(--cream-accent);"></i>Yuvak Profiles</h5>
                <small class="text-muted">Showing <strong><?= count($profiles) ?></strong> profile(s)</small>
            </div>

            <form method="GET" class="d-flex flex-wrap gap-2">
                <?php if ($editRow): ?><input type="hidden" name="edit" value="<?= (int)$editRow['id'] ?>"><?php endif; ?>
                <?php if ($viewRow): ?><input type="hidden" name="view" value="<?= (int)$viewRow['id'] ?>"><?php endif; ?>

                <select name="contact" class="form-select form-select-sm" style="width:auto;" onchange="this.form.submit()">
                    <option value="">All Contact Names</option>
                    <?php foreach ($contactNames as $cn): ?>
                        <option value="<?= htmlspecialchars($cn) ?>" <?= $filterContact === $cn ? 'selected' : '' ?>>
                            <?= htmlspecialchars($cn) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input type="text" name="q" class="form-control form-control-sm" style="width:210px;"
                       value="<?= htmlspecialchars($searchQ) ?>" placeholder="Search name, phone, city...">

                <button type="submit" class="btn btn-cream-primary btn-sm px-3"><i class="bi bi-search"></i></button>
                <?php if ($searchQ !== '' || $filterContact !== ''): ?>
                    <a href="yuvak_profile.php" class="btn btn-outline-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <?php if (empty($profiles)): ?>
            <div class="text-center py-5 text-muted">
                <i class="bi bi-person-x fs-1 d-block mb-2"></i>
                No Yuvak profile found.
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($profiles as $p):
                    $imgUrl = !empty($p['photo_path'])
                        ? htmlspecialchars($p['photo_path'])
                        : 'https://via.placeholder.com/150x150?text=Photo+Show';
                    $addrParts = array_filter([
                        $p['address'] ?? '',
                        $p['city_village'] ?? '',
                        $p['pin_code'] ?? '',
                        $p['state'] ?? '',
                        $p['country'] ?? ''
                    ]);
                    $addrText = !empty($addrParts) ? implode(', ', $addrParts) : '-';
                    $eduTitle = trim(($p['education_type'] ?: '-') . (!empty($p['education_category']) ? ' • ' . $p['education_category'] : ''));
                    $eduExtra = array_filter([
                        !empty($p['edu_year']) ? 'Year: ' . $p['edu_year'] : '',
                        !empty($p['edu_last_grade']) ? 'Grade: ' . $p['edu_last_grade'] : ''
                    ]);
                ?>
                <div class="col-md-6 col-xl-4">
                    <div class="profile-card-item p-3 h-100 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center gap-3 pb-3 mb-3" style="border-bottom:1px solid var(--cream-border);">
                                <img src="<?= $imgUrl ?>" alt="Photo show image"
                                     class="rounded-4 border shadow-sm flex-shrink-0"
                                     style="width:82px;height:82px;object-fit:cover;">
                                <div class="overflow-hidden">
                                    <span class="badge mb-1" style="background:linear-gradient(135deg,var(--cream-accent),var(--cream-accent-2));color:#fff;">
                                        <?= htmlspecialchars($p['contact_name'] ?: 'Unassigned') ?>
                                    </span>
                                    <h6 class="fw-bold mb-1 text-truncate"><?= htmlspecialchars($p['full_name']) ?></h6>
                                    <div class="small">
                                        <i class="bi bi-telephone-fill me-1" style="color:var(--cream-accent);"></i>
                                        <strong><?= htmlspecialchars($p['phone']) ?></strong>
                                    </div>
                                    <?php if (!empty($p['date_of_birth'])): ?>
                                        <div class="small text-muted">
                                            <i class="bi bi-calendar3 me-1"></i>DOB: <?= htmlspecialchars($p['date_of_birth']) ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="small mb-3">
                                <div class="mb-2">
                                    <div class="text-muted fw-bold" style="font-size:0.72rem;text-transform:uppercase;">Address</div>
                                    <div><?= htmlspecialchars($addrText) ?></div>
                                </div>
                                <div class="mb-2">
                                    <div class="text-muted fw-bold" style="font-size:0.72rem;text-transform:uppercase;">Education</div>
                                    <div class="fw-semibold"><?= htmlspecialchars($eduTitle) ?></div>
                                    <?php if (!empty($eduExtra)): ?>
                                        <div class="text-muted"><?= htmlspecialchars(implode(' | ', $eduExtra)) ?></div>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($p['edu_description'])): ?>
                                    <div>
                                        <div class="text-muted fw-bold" style="font-size:0.72rem;text-transform:uppercase;">Edu Description</div>
                                        <div class="text-muted"><?= htmlspecialchars($p['edu_description']) ?></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="d-flex gap-2 pt-2" style="border-top:1px solid var(--cream-border);">
                            <a href="yuvak_profile.php?view=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-secondary flex-fill">
                                <i class="bi bi-eye me-1"></i>View
                            </a>
                            <a href="yuvak_profile.php?edit=<?= (int)$p['id'] ?>" class="btn btn-sm btn-outline-primary flex-fill">
                                <i class="bi bi-pencil-square me-1"></i>Edit
                            </a>
                            <form method="POST" class="d-inline" onsubmit="return confirm('Delete this Yuvak profile?');">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
const educationCategoryMap = {
    "School": ["1", "2", "3", "4", "5", "6", "7", "8", "9", "10", "11 Commerce", "12 Commerce", "11 Science", "12 Science", "BCA", "BSCIT"],
    "Diploma": ["Computer Eng.", "IT Engg.", "Computer", "Electrical", "EC", "Mechanical", "FT"],
    "Engineering": ["Computer Eng.", "IT Engg.", "Computer", "Electrical", "EC", "Mechanical", "FT"],
    "Job": ["Other", "Computer Eng.", "IT Engg.", "Business", "Commerce"],
    "Other": ["Other"],
    "Business": ["Business", "Commerce", "BBA", "MBA"],
    "Life Sciences": ["Industrial Chemistry", "Organic Chemistry", "Physics", "Botany", "Micro Biology", "Biotechnology", "Zoology", "Maths"],
    "Medicine": ["Physiotherapy", "Pharmacy", "MBBS", "Ayurveda", "Homeopathy", "Nursing", "Dentist"],
    "Commerce": ["BCOM", "BBA", "MBA", "MCom", "BA", "MA", "MCA", "MSC", "BSC"]
};

const eduTypeSelect = document.getElementById('eduTypeSelect');
const eduCatSelect  = document.getElementById('eduCatSelect');
const preselected   = eduCatSelect.dataset.selected || '';

function loadEduCategories(selectedVal) {
    eduCatSelect.innerHTML = '<option value="">Select Education Category</option>';
    const list = educationCategoryMap[eduTypeSelect.value] || [];
    list.forEach(item => {
        const opt = document.createElement('option');
        opt.value = item;
        opt.textContent = item;
        if (item === selectedVal) opt.selected = true;
        eduCatSelect.appendChild(opt);
    });
}

eduTypeSelect.addEventListener('change', () => loadEduCategories(''));
loadEduCategories(preselected);

document.getElementById('photoInput').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        document.getElementById('photoPreview').src = URL.createObjectURL(file);
    }
});

(function() {
    const btn = document.getElementById('toggleCreamBtn');
    const icon = document.getElementById('creamIcon');
    const text = document.getElementById('creamText');

    function updateLabel() {
        const dark = document.body.classList.contains('dark-mode') || document.documentElement.getAttribute('data-theme') === 'dark';
        if (dark) {
            icon.className = 'bi bi-sun-fill text-warning me-1';
            text.textContent = 'Cream Light';
        } else {
            icon.className = 'bi bi-moon-stars-fill me-1';
            text.textContent = 'Cream Dark';
        }
    }

    updateLabel();

    btn.addEventListener('click', function() {
        const dark = document.body.classList.toggle('dark-mode');
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
        localStorage.setItem('sahaj_cream_theme', dark ? 'dark' : 'light');
        updateLabel();
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>