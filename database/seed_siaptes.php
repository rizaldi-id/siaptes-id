<?php
// database/seed_siaptes.php
require_once __DIR__ . '/../config/database.php';

$db = getDB();
ensureSchemaCompatibility($db);
@set_time_limit(300);
@ini_set('memory_limit', '384M');

$isCli = (php_sapi_name() === 'cli');
if ($isCli) {
    echo "=== MEMULAI SINKRONISASI DATABASE SIAP TES (siaptes.id) ===\n";
}

// 1. Baca data dari all_questions.json
$jsonPath = __DIR__ . '/all_questions.json';
if (!file_exists($jsonPath)) {
    die("Error: File $jsonPath tidak ditemukan.\n");
}
$data = json_decode(file_get_contents($jsonPath), true);
if (!is_array($data) || empty($data['questions'])) {
    die("Error: Struktur all_questions.json tidak valid.\n");
}

// 2. Pastikan Kategori tersedia & sinkron deskripsi/passing grade terbaru
$existingCats = array_map('intval', $db->query("SELECT id FROM categories")->fetchAll(PDO::FETCH_COLUMN));
$catIns = $db->prepare("
    INSERT INTO categories (id, code, name, category_group, description, passing_grade)
    VALUES (?, ?, ?, ?, ?, ?)
");
$catUpd = $db->prepare("
    UPDATE categories SET name = ?, category_group = ?, description = ?, passing_grade = ? WHERE id = ?
");
foreach ($data['categories'] as $cat) {
    $cid = (int)$cat[0];
    if (!in_array($cid, $existingCats, true)) {
        $catIns->execute([$cid, $cat[1], $cat[2], $cat[3], $cat[4], $cat[5]]);
    } elseif ($cid <= 3) {
        $catUpd->execute([$cat[2], $cat[3], $cat[4], $cat[5], $cid]);
    }
}

// 3. Pastikan Paket Tryout tersedia & sinkron metadata paket CPNS
$existingPkgs = array_map('intval', $db->query("SELECT id FROM packages")->fetchAll(PDO::FETCH_COLUMN));
$pkgIns = $db->prepare("
    INSERT INTO packages (id, title, category_group, description, duration_minutes, is_premium, price, is_active)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
");
$pkgUpd = $db->prepare("
    UPDATE packages SET title = ?, category_group = ?, description = ?, duration_minutes = ? WHERE id = ?
");
foreach ($data['packages'] as $pkg) {
    $pid = (int)$pkg[0];
    if (!in_array($pid, $existingPkgs, true)) {
        $pkgIns->execute([$pid, $pkg[1], $pkg[2], $pkg[3], $pkg[4], $pkg[5], $pkg[6], $pkg[7]]);
    } elseif ($pid === 1) {
        $pkgUpd->execute([$pkg[1], $pkg[2], $pkg[3], $pkg[4], $pid]);
    }
}

$normalizeHash = static function (string $txt): string {
    $norm = mb_strtolower((string)preg_replace('/\s+/', ' ', trim($txt)), 'UTF-8');
    return md5($norm);
};

// 4. Kumpulkan hash soal CPNS (category_id 1..3) kurasi terbaru agar soal lama yang usang diarsipkan aman
$curatedCpnsHashes = [];
foreach ($data['questions'] as $q) {
    $cid = (int)$q['category_id'];
    if (in_array($cid, [1, 2, 3], true) && (int)($q['is_active'] ?? 1) === 1) {
        $curatedCpnsHashes[$normalizeHash((string)$q['question_text'])] = true;
    }
}

// 5. Petakan seluruh soal eksisting di DB berdasarkan MD5 teks soalnya (tangani kemungkinan duplikat baris lama)
$existingMap = []; // hash => list of ['id' => int, 'category_id' => int, 'is_active' => int]
$stmtExist = $db->query("SELECT id, category_id, question_text, COALESCE(is_active, 1) as is_active FROM questions ORDER BY id ASC");
while ($row = $stmtExist->fetch(PDO::FETCH_ASSOC)) {
    $h = $normalizeHash((string)$row['question_text']);
    $existingMap[$h][] = [
        'id' => (int)$row['id'],
        'category_id' => (int)$row['category_id'],
        'is_active' => (int)$row['is_active'],
    ];
}

$qIns = $db->prepare("
    INSERT INTO questions
    (category_id, package_id, question_text, option_a, option_b, option_c, option_d, option_e, correct_option, score_a, score_b, score_c, score_d, score_e, explanation, subtopic, difficulty, is_active)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
");
$qUpd = $db->prepare("
    UPDATE questions SET
        category_id = ?, package_id = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, option_e = ?,
        correct_option = ?, score_a = ?, score_b = ?, score_c = ?, score_d = ?, score_e = ?,
        explanation = ?, subtopic = ?, difficulty = ?, is_active = ?
    WHERE id = ?
");
$qArchive = $db->prepare("UPDATE questions SET is_active = 0 WHERE id = ?");

$db->beginTransaction();
$addedQ = 0;
$updatedQ = 0;
$archivedQ = 0;

// Soft-archive seluruh baris soal CPNS (category_id 1..3) lawas yg tidak masuk daftar aktif kisi-kisi 674/2026
foreach ($existingMap as $h => $metaList) {
    foreach ($metaList as $idxMeta => $meta) {
        $shouldArchive = in_array($meta['category_id'], [1, 2, 3], true) && (!isset($curatedCpnsHashes[$h]) || $idxMeta > 0);
        if ($shouldArchive && $meta['is_active'] === 1) {
            $qArchive->execute([$meta['id']]);
            $archivedQ++;
        }
    }
}

// Upsert seluruh butir soal dari all_questions.json
$seenJson = [];
foreach ($data['questions'] as $q) {
    $h = $normalizeHash((string)$q['question_text']);
    if (isset($seenJson[$h])) {
        continue;
    }
    $seenJson[$h] = true;

    $subtopic = isset($q['subtopic']) && $q['subtopic'] !== '' ? (string)$q['subtopic'] : null;
    $difficulty = isset($q['difficulty']) && in_array($q['difficulty'], ['medium', 'hard'], true) ? (string)$q['difficulty'] : 'medium';
    $isActive = isset($q['is_active']) ? (int)$q['is_active'] : 1;

    if (isset($existingMap[$h])) {
        $cid = (int)$q['category_id'];
        // Perbarui baris pertama agar opsi, kunci, pembahasan, subtopik, dan kesulitan selalu sinkron
        if (in_array($cid, [1, 2, 3], true)) {
            $firstMeta = $existingMap[$h][0];
            $qUpd->execute([
                $cid,
                $q['package_id'],
                $q['option_a'],
                $q['option_b'],
                $q['option_c'],
                $q['option_d'],
                $q['option_e'],
                $q['correct_option'],
                $q['score_a'],
                $q['score_b'],
                $q['score_c'],
                $q['score_d'],
                $q['score_e'],
                $q['explanation'],
                $subtopic,
                $difficulty,
                $isActive,
                $firstMeta['id']
            ]);
            $updatedQ++;
        }
        continue;
    }

    $qIns->execute([
        $q['category_id'],
        $q['package_id'],
        $q['question_text'],
        $q['option_a'],
        $q['option_b'],
        $q['option_c'],
        $q['option_d'],
        $q['option_e'],
        $q['correct_option'],
        $q['score_a'],
        $q['score_b'],
        $q['score_c'],
        $q['score_d'],
        $q['score_e'],
        $q['explanation'],
        $subtopic,
        $difficulty,
        $isActive
    ]);
    $addedQ++;
}
$db->commit();

$seedAddedCount = $addedQ;
$seedUpdatedCount = $updatedQ;
$seedArchivedCount = $archivedQ;
$seedActiveCount = (int)$db->query("SELECT COUNT(*) FROM questions WHERE COALESCE(is_active, 1) = 1")->fetchColumn();
$seedTotalCount = (int)$db->query("SELECT COUNT(*) FROM questions")->fetchColumn();

if ($isCli) {
    echo "✓ Ditambahkan: $addedQ soal baru | Diperbarui: $updatedQ soal | Diarsipkan (lawas): $archivedQ soal\n";
    echo "✓ Total Soal Aktif: $seedActiveCount butir (Total riwayat DB: $seedTotalCount baris)\n";
    echo "=== SELESAI SINKRONISASI SIAP TES ===\n";
}
