<?php
// exam.php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/tryout_blueprint.php';
require_once __DIR__ . '/includes/cpns2026_kisi.php';

requireLogin();
$db = getDB();
$user = currentUser();

$action = $_GET['action'] ?? '';

// 1. ACTION: START PACKAGE (TRYOUT)
if ($action === 'start_package') {
    try {
        $package_id = intval($_GET['package_id'] ?? 0);
        $package = $db->query("SELECT * FROM packages WHERE id = $package_id AND is_active = 1")->fetch();

        if (!$package) {
            header('Location: tryout.php?msg=' . urlencode('Paket tidak ditemukan'));
            exit;
        }

        // Check Premium requirement
        if (!empty($package['is_premium']) && !isPremiumUser()) {
            header('Location: upgrade.php?package_id=' . $package_id . '&msg=' . urlencode('Konten ini khusus Member PRO VIP. Silakan lakukan aktivasi PRO Rp 29.000 terlebih dahulu untuk membuka akses penuh.'));
            exit;
        }

        // Create new attempt
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare("INSERT INTO exam_attempts (user_id, package_id, mode, status, start_time) VALUES (?, ?, 'tryout', 'in_progress', ?)");
        $stmt->execute([$user['id'], $package_id, $now]);
        $attempt_id = $db->lastInsertId();

        // Ambil soal secara ACAK dari seluruh bank soal sesuai blueprint resmi paket (mis. Tryout CPNS = 110 soal: 30 TWK, 35 TIU, 45 TKP)
        $questions = generateRandomizedPackageQuestions($db, $package);

        if (empty($questions)) {
            header('Location: tryout.php?msg=' . urlencode('Belum ada soal tersedia pada bank soal untuk paket ini.'));
            exit;
        }

        $ansStmt = $db->prepare("INSERT INTO user_answers (attempt_id, question_id) VALUES (?, ?)");
        foreach ($questions as $qid) {
            $ansStmt->execute([$attempt_id, $qid]);
        }

        header("Location: exam.php?attempt_id=$attempt_id");
        exit;
    } catch (Throwable $e) {
        header('Location: tryout.php?msg=' . urlencode('Terjadi kendala memulai tryout: ' . $e->getMessage()));
        exit;
    }
}

// 2. ACTION: START PRACTICE
if ($action === 'start_practice') {
    try {
        $category_id = intval($_GET['category_id'] ?? 0);
        $limit = intval($_GET['limit'] ?? 5);
        if ($limit <= 0) $limit = 5;

        // Jika akun belum PRO VIP dan memilih kuota > 5 soal, arahkan ke halaman upgrade
        if ($limit > 5 && !isPremiumUser()) {
            header('Location: upgrade.php?msg=' . urlencode('Kuota latihan di atas 5 soal khusus Member PRO VIP. Aktifkan PRO VIP Rp 29.000 untuk membuka seluruh bank soal tanpa batas!'));
            exit;
        }

        $category = $db->query("SELECT * FROM categories WHERE id = $category_id")->fetch();
        if (!$category) {
            header('Location: latihan.php?msg=' . urlencode('Kategori tidak ditemukan'));
            exit;
        }

        // Create attempt
        $now = date('Y-m-d H:i:s');
        $stmt = $db->prepare("INSERT INTO exam_attempts (user_id, package_id, mode, status, start_time) VALUES (?, NULL, 'practice', 'in_progress', ?)");
        $stmt->execute([$user['id'], $now]);
        $attempt_id = $db->lastInsertId();

        // Pilih soal acak dari seluruh bank soal aktif kategori menggunakan CSPRNG Fisher-Yates
        $safeLimit = max(1, intval($limit));
        $subtopicFilter = trim((string)($_GET['subtopic'] ?? ''));
        $difficultyFilter = strtolower(trim((string)($_GET['difficulty'] ?? '')));
        if (!in_array($difficultyFilter, ['medium', 'hard'], true)) {
            $difficultyFilter = '';
        }

        $whereParts = ["category_id = ?", "COALESCE(is_active, 1) = 1"];
        $qParams = [$category_id];
        if ($subtopicFilter !== '') {
            $whereParts[] = "subtopic = ?";
            $qParams[] = $subtopicFilter;
        }
        if ($difficultyFilter !== '') {
            $whereParts[] = "difficulty = ?";
            $qParams[] = $difficultyFilter;
        }

        $qStmt = $db->prepare("SELECT id FROM questions WHERE " . implode(" AND ", $whereParts));
        $qStmt->execute($qParams);
        $pool = array_map('intval', $qStmt->fetchAll(PDO::FETCH_COLUMN));
        $questions = array_slice(cryptoShuffleArray($pool), 0, $safeLimit);

        // Jika hasil filter subtopik/kesulitan lebih sedikit dari kuota yang diminta, lengkapi dengan soal aktif pada kategori yg sama
        if (count($questions) < $safeLimit && ($subtopicFilter !== '' || $difficultyFilter !== '')) {
            $usedIds = array_flip($questions);
            if ($subtopicFilter !== '') {
                $fStmt = $db->prepare("SELECT id FROM questions WHERE category_id = ? AND subtopic = ? AND COALESCE(is_active, 1) = 1");
                $fStmt->execute([$category_id, $subtopicFilter]);
                foreach (cryptoShuffleArray(array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN))) as $qid) {
                    if (!isset($usedIds[$qid])) {
                        $usedIds[$qid] = true;
                        $questions[] = $qid;
                        if (count($questions) >= $safeLimit) break;
                    }
                }
            }
            if (count($questions) < $safeLimit && $subtopicFilter === '') {
                $fStmt = $db->prepare("SELECT id FROM questions WHERE category_id = ? AND COALESCE(is_active, 1) = 1");
                $fStmt->execute([$category_id]);
                foreach (cryptoShuffleArray(array_map('intval', $fStmt->fetchAll(PDO::FETCH_COLUMN))) as $qid) {
                    if (!isset($usedIds[$qid])) {
                        $usedIds[$qid] = true;
                        $questions[] = $qid;
                        if (count($questions) >= $safeLimit) break;
                    }
                }
            }
        }

        if (empty($questions)) {
            header('Location: latihan.php?msg=' . urlencode('Belum ada soal pada kategori ini'));
            exit;
        }

        $ansStmt = $db->prepare("INSERT INTO user_answers (attempt_id, question_id) VALUES (?, ?)");
        foreach ($questions as $qid) {
            $ansStmt->execute([$attempt_id, $qid]);
        }

        header("Location: exam.php?attempt_id=$attempt_id");
        exit;
    } catch (Throwable $e) {
        header('Location: latihan.php?msg=' . urlencode('Terjadi kendala memulai latihan: ' . $e->getMessage()));
        exit;
    }
}

// 3. ACTION: FINISH EXAM
if ($action === 'finish') {
    $attempt_id = intval($_GET['attempt_id'] ?? 0);
    $attempt = $db->query("
        SELECT ea.*, p.title as package_title, p.category_group
        FROM exam_attempts ea
        LEFT JOIN packages p ON ea.package_id = p.id
        WHERE ea.id = $attempt_id AND ea.user_id = {$user['id']}
    ")->fetch();

    if ($attempt && $attempt['status'] === 'in_progress') {
        // Calculate score
        $answers = $db->query("
            SELECT ua.*, q.category_id, c.code as cat_code, q.correct_option,
                   q.score_a, q.score_b, q.score_c, q.score_d, q.score_e
            FROM user_answers ua
            JOIN questions q ON ua.question_id = q.id
            JOIN categories c ON q.category_id = c.id
            WHERE ua.attempt_id = $attempt_id
        ")->fetchAll();

        $cat_scores = [];
        $cat_max = [];

        $updAns = $db->prepare("UPDATE user_answers SET score_obtained = ? WHERE id = ?");

        foreach ($answers as $ans) {
            $sel = $ans['selected_option'];
            $pts = 0;
            $cat = $ans['cat_code'];

            if (!isset($cat_scores[$cat])) {
                $cat_scores[$cat] = 0;
                $cat_max[$cat] = 0;
            }
            $cat_max[$cat] += 5;

            // Check if question has weighted score (TKP, AKHLAK, SJT)
            $isWeighted = ((int)$ans['score_a'] + (int)$ans['score_b'] + (int)$ans['score_c'] + (int)$ans['score_d'] + (int)$ans['score_e']) > 0;

            if ($isWeighted) {
                if ($sel === 'A') $pts = (int)$ans['score_a'];
                elseif ($sel === 'B') $pts = (int)$ans['score_b'];
                elseif ($sel === 'C') $pts = (int)$ans['score_c'];
                elseif ($sel === 'D') $pts = (int)$ans['score_d'];
                elseif ($sel === 'E') $pts = (int)$ans['score_e'];
            } else {
                // Standard Right/Wrong (+5 or 0)
                if ($sel !== null && $sel !== '' && strtoupper(trim((string)$sel)) === strtoupper(trim((string)$ans['correct_option']))) {
                    $pts = 5;
                }
            }

            $cat_scores[$cat] += $pts;
            $updAns->execute([$pts, $ans['id']]);
        }

        $score_twk = $cat_scores['TWK'] ?? 0;
        $score_tiu = $cat_scores['TIU'] ?? 0;
        $score_tkp = $cat_scores['TKP'] ?? 0;
        $total_score = array_sum($cat_scores);

        // Evaluasi konsisten menggunakan blueprint resmi (CPNS BKN: TWK>=65, TIU>=80, TKP>=166)
        $eval = evaluateTryoutPassing($attempt, $cat_scores, $cat_max, $total_score);
        $is_passed = !empty($eval['is_passed']) ? 1 : 0;

        $end_time = date('Y-m-d H:i:s');
        $updAttempt = $db->prepare("
            UPDATE exam_attempts 
            SET status = 'completed', end_time = ?, score_twk = ?, score_tiu = ?, score_tkp = ?, total_score = ?, is_passed = ?
            WHERE id = ?
        ");
        $updAttempt->execute([$end_time, $score_twk, $score_tiu, $score_tkp, $total_score, $is_passed, $attempt_id]);
    }

    header("Location: hasil.php?attempt_id=$attempt_id");
    exit;
}

// 4. DISPLAY EXAM INTERFACE
$attempt_id = intval($_GET['attempt_id'] ?? 0);
$attempt = $db->query("
    SELECT ea.*, p.title as package_title, p.duration_minutes
    FROM exam_attempts ea
    LEFT JOIN packages p ON ea.package_id = p.id
    WHERE ea.id = $attempt_id AND ea.user_id = {$user['id']}
")->fetch();

if (!$attempt) {
    header('Location: tryout.php?msg=Sesi ujian tidak valid');
    exit;
}

if ($attempt['status'] === 'completed') {
    header("Location: hasil.php?attempt_id=$attempt_id");
    exit;
}

// Fetch all questions for this attempt
$questions = $db->query("
    SELECT ua.id as answer_id, ua.selected_option, ua.is_doubt,
           q.id as question_id, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, q.option_e,
           q.subtopic, q.difficulty,
           c.code as cat_code, c.name as cat_name
    FROM user_answers ua
    JOIN questions q ON ua.question_id = q.id
    JOIN categories c ON q.category_id = c.id
    WHERE ua.attempt_id = $attempt_id
    ORDER BY ua.id ASC
")->fetchAll();

$total_q = count($questions);

// Calculate remaining time
$duration_minutes = $attempt['duration_minutes'] ?: 60; // default 60 min if practice
$startTime = strtotime($attempt['start_time']);
$endTimeLimit = $startTime + ($duration_minutes * 60);
$remainingSeconds = max(0, $endTimeLimit - time());

$page_title = "Ujian CAT: " . ($attempt['package_title'] ?? 'Latihan Soal');
require_once __DIR__ . '/includes/header.php';
?>

<?php
$initialAnsweredCount = 0;
$initialDoubtCount = 0;
foreach ($questions as $qInit) {
    if (!empty($qInit['selected_option'])) $initialAnsweredCount++;
    if (!empty($qInit['is_doubt'])) $initialDoubtCount++;
}
$initialProgressPct = $total_q > 0 ? round(($initialAnsweredCount / $total_q) * 100) : 0;
?>

<div class="exam-header">
    <div style="flex: 1 1 320px; min-width: 0;">
        <div style="display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.3rem;">
            <span class="badge badge-navy">SIMULASI CAT</span>
            <span style="font-size: 0.8rem; color: var(--core-text-muted); font-weight: 600;">
                Mode <?= strtoupper($attempt['mode']) ?> &bull; <?= $total_q ?> Soal
            </span>
        </div>
        <h1 style="font-size: 1.28rem; font-weight: 800; color: var(--core-text); margin: 0;">
            <?= htmlspecialchars($attempt['package_title'] ?? 'Latihan Soal ' . $attempt['mode']) ?>
        </h1>
        <div class="exam-progress-track" title="Progres Pengerjaan">
            <div class="exam-progress-fill" id="exam-progress-fill" style="width: <?= $initialProgressPct ?>%;"></div>
        </div>
        <div style="font-size: 0.76rem; color: var(--core-text-muted); margin-top: 0.3rem;">
            Progres: <b id="exam-progress-label" style="color: var(--core-navy);"><?= $initialAnsweredCount ?> / <?= $total_q ?></b> terjawab
        </div>
    </div>

    <div style="display: flex; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
        <!-- Kontrol Kenyamanan Mata & Ukuran Teks -->
        <div class="comfort-toolbar" aria-label="Pengaturan Kenyamanan Baca">
            <span style="padding-left: 4px; font-weight: 600;">Teks:</span>
            <button type="button" class="comfort-btn" onclick="adjustExamFont(-0.08)" title="Perkecil Teks">A-</button>
            <button type="button" class="comfort-btn" onclick="resetExamFont()" title="Ukuran Normal">A</button>
            <button type="button" class="comfort-btn" onclick="adjustExamFont(0.08)" title="Perbesar Teks">A+</button>
            <button type="button" class="comfort-btn" id="warmModeBtn" onclick="toggleWarmReadingMode()" title="Mode Kertas Hangat (Nyaman di Mata)">📖 Hangat</button>
        </div>

        <!-- Timer Box -->
        <div class="timer-box" id="timer-box">
            <span>⏱️</span>
            <span id="exam-timer">--:--:--</span>
        </div>
    </div>
</div>

<div class="exam-layout">
    <!-- Area Pertanyaan -->
    <div>
        <?php foreach ($questions as $index => $q): ?>
            <div class="card question-container" id="q-card-<?= $index ?>" style="<?= $index === 0 ? '' : 'display:none;' ?>">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem; border-bottom: 1px solid var(--gray-200); padding-bottom: 0.75rem; flex-wrap: wrap; gap: 0.5rem;">
                    <div>
                        <span style="font-size: 1.1rem; font-weight: 700; color: var(--primary);">Soal Nomor <?= $index + 1 ?></span>
                        <span style="color: var(--gray-600); font-size: 0.85rem;">/ <?= $total_q ?></span>
                    </div>
                    <span class="badge badge-<?= strtolower($q['cat_code']) ?>"><?= $q['cat_code'] ?> - <?= $q['cat_name'] ?></span>
                </div>

                <div class="question-box">
                    <?= renderQuestionContent((string)$q['question_text']) ?>
                </div>

                <?php
                $options = [
                    'A' => $q['option_a'],
                    'B' => $q['option_b'],
                    'C' => $q['option_c'],
                    'D' => $q['option_d'],
                    'E' => $q['option_e'],
                ];
                $isFiguralOpts = hasFiguralOptionSvg($options);
                ?>
                <div class="option-list<?= $isFiguralOpts ? ' option-list-figural' : '' ?>">
                    <?php
                    foreach ($options as $optKey => $optVal):
                        if ($optVal === null || trim((string)$optVal) === '') continue;
                        $isSelected = ($q['selected_option'] === $optKey);
                    ?>
                        <div class="option-item <?= $isSelected ? 'selected' : '' ?>" 
                             onclick="selectAnswer(<?= $q['answer_id'] ?>, '<?= $optKey ?>', <?= $index ?>)">
                            <div class="option-letter"><?= $optKey ?></div>
                            <div style="font-size: 0.95rem; line-height: 1.5; padding-top: 3px; flex: 1;">
                                <?= renderQuestionContent((string)$optVal, true) ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Kontrol Navigasi Soal -->
                <div style="display: flex; justify-content: space-between; align-items: center; margin-top: 2rem; border-top: 1px solid var(--gray-200); padding-top: 1.25rem; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <?php if ($index > 0): ?>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="showQuestion(<?= $index - 1 ?>)">
                                ⬅ Sebelumnya
                            </button>
                        <?php endif; ?>
                    </div>

                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <button type="button" 
                                class="btn btn-warning btn-sm" 
                                id="doubt-btn-<?= $index ?>" 
                                onclick="toggleDoubt(<?= $q['answer_id'] ?>, <?= $index ?>)">
                            <?= $q['is_doubt'] ? '✓ Hilangkan Ragu' : '⚠️ Ragu-Ragu' ?>
                        </button>

                        <?php if ($index < $total_q - 1): ?>
                            <button type="button" class="btn btn-primary btn-sm" onclick="showQuestion(<?= $index + 1 ?>)">
                                Selanjutnya ➔
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn btn-success btn-sm" onclick="finishExam()">
                                Selesaikan Ujian ✔
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <!-- Panel Samping / Nomor Soal -->
    <div>
        <div class="card" style="position: sticky; top: 80px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                <h3 style="font-size: 1rem; font-weight: 700;">Daftar Soal</h3>
                <span id="save-status" style="font-size: 0.75rem; color: var(--success); font-weight: 600;">Semua tersimpan</span>
            </div>

            <!-- Petunjuk Warna & Ringkasan Live -->
            <div style="display: flex; gap: 0.65rem; font-size: 0.76rem; margin-bottom: 0.75rem; flex-wrap: wrap; color: var(--core-text-muted);">
                <span style="display:flex; align-items:center; gap:5px;"><span style="width:11px; height:11px; background:var(--core-success); border-radius:3px;"></span> Dijawab (<b id="cnt-answered" style="color:var(--core-text);"><?= $initialAnsweredCount ?></b>)</span>
                <span style="display:flex; align-items:center; gap:5px;"><span style="width:11px; height:11px; background:#f4c059; border-radius:3px;"></span> Ragu (<b id="cnt-doubt" style="color:var(--core-text);"><?= $initialDoubtCount ?></b>)</span>
                <span style="display:flex; align-items:center; gap:5px;"><span style="width:11px; height:11px; border:1px solid var(--gray-300); background:#fff; border-radius:3px;"></span> Kosong (<b id="cnt-empty" style="color:var(--core-text);"><?= max(0, $total_q - $initialAnsweredCount) ?></b>)</span>
            </div>

            <div class="nav-grid">
                <?php foreach ($questions as $index => $q): 
                    $classes = [];
                    if ($index === 0) $classes[] = 'active';
                    if (!empty($q['selected_option'])) $classes[] = 'answered';
                    if ($q['is_doubt']) $classes[] = 'doubt';
                ?>
                    <button type="button" 
                            id="nav-btn-<?= $index ?>" 
                            class="q-number-btn <?= implode(' ', $classes) ?>" 
                            onclick="showQuestion(<?= $index ?>)">
                        <?= $index + 1 ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div style="margin-top: 1.5rem; border-top: 1px solid var(--gray-200); padding-top: 1rem;">
                <button type="button" class="btn btn-danger" style="width: 100%; font-size: 0.9rem;" onclick="finishExam()">
                    Kumpulkan Ujian Sekarang
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let currentQuestionIndex = 0;
const totalQuestions = <?= $total_q ?>;
let remainingSeconds = <?= $remainingSeconds ?>;

// Question Navigation
function showQuestion(index) {
    if (index < 0 || index >= totalQuestions) return;
    
    // Hide current
    document.getElementById('q-card-' + currentQuestionIndex).style.display = 'none';
    document.getElementById('nav-btn-' + currentQuestionIndex).classList.remove('active');

    // Show target
    currentQuestionIndex = index;
    document.getElementById('q-card-' + currentQuestionIndex).style.display = 'block';
    document.getElementById('nav-btn-' + currentQuestionIndex).classList.add('active');
}

// Update Progress Bar & Live Counters
function refreshExamCounters() {
    const answeredCount = document.querySelectorAll('.q-number-btn.answered').length;
    const doubtCount = document.querySelectorAll('.q-number-btn.doubt').length;
    const emptyCount = Math.max(0, totalQuestions - answeredCount);
    const pct = totalQuestions > 0 ? Math.round((answeredCount / totalQuestions) * 100) : 0;

    const fill = document.getElementById('exam-progress-fill');
    const lbl = document.getElementById('exam-progress-label');
    const cA = document.getElementById('cnt-answered');
    const cD = document.getElementById('cnt-doubt');
    const cE = document.getElementById('cnt-empty');

    if (fill) fill.style.width = pct + '%';
    if (lbl) lbl.textContent = answeredCount + ' / ' + totalQuestions;
    if (cA) cA.textContent = answeredCount;
    if (cD) cD.textContent = doubtCount;
    if (cE) cE.textContent = emptyCount;
}

// Reading Comfort: Font Scale & Warm Paper Mode (persisted in localStorage)
let examFontScale = parseFloat(localStorage.getItem('siaptes_read_scale') || '1') || 1;
function applyExamFontScale() {
    examFontScale = Math.max(0.88, Math.min(1.28, Math.round(examFontScale * 100) / 100));
    document.documentElement.style.setProperty('--read-scale', String(examFontScale));
    localStorage.setItem('siaptes_read_scale', String(examFontScale));
}
function adjustExamFont(delta) {
    examFontScale += delta;
    applyExamFontScale();
}
function resetExamFont() {
    examFontScale = 1;
    applyExamFontScale();
}
function toggleWarmReadingMode() {
    const isWarm = document.body.classList.toggle('warm-reading-mode');
    localStorage.setItem('siaptes_warm_mode', isWarm ? '1' : '0');
    const btn = document.getElementById('warmModeBtn');
    if (btn) btn.classList.toggle('active', isWarm);
}
(function initExamComfort() {
    applyExamFontScale();
    if (localStorage.getItem('siaptes_warm_mode') === '1') {
        document.body.classList.add('warm-reading-mode');
        const btn = document.getElementById('warmModeBtn');
        if (btn) btn.classList.add('active');
    }
})();

// Select Answer & Auto-save via AJAX
function selectAnswer(answerId, optionKey, index) {
    const card = document.getElementById('q-card-' + index);
    const options = card.querySelectorAll('.option-item');
    options.forEach(opt => opt.classList.remove('selected'));

    event.currentTarget.classList.add('selected');

    // Update Nav grid state
    const navBtn = document.getElementById('nav-btn-' + index);
    navBtn.classList.add('answered');
    refreshExamCounters();

    // Save to server
    saveAnswer(answerId, optionKey, null);
}

// Toggle Doubt (Ragu-ragu)
function toggleDoubt(answerId, index) {
    const navBtn = document.getElementById('nav-btn-' + index);
    const doubtBtn = document.getElementById('doubt-btn-' + index);
    const isCurrentlyDoubt = navBtn.classList.contains('doubt');
    const newDoubtState = isCurrentlyDoubt ? 0 : 1;

    if (newDoubtState === 1) {
        navBtn.classList.add('doubt');
        doubtBtn.textContent = '✓ Hilangkan Ragu';
    } else {
        navBtn.classList.remove('doubt');
        doubtBtn.textContent = '⚠️ Ragu-Ragu';
    }
    refreshExamCounters();

    saveAnswer(answerId, null, newDoubtState);
}

// AJAX helper to save state
function saveAnswer(answerId, option, isDoubt) {
    const statusText = document.getElementById('save-status');
    statusText.textContent = 'Menyimpan...';
    statusText.style.color = '#f59e0b';

    const formData = new FormData();
    formData.append('answer_id', answerId);
    if (option !== null) formData.append('selected_option', option);
    if (isDoubt !== null) formData.append('is_doubt', isDoubt);

    fetch('save_answer.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            statusText.textContent = 'Tersimpan otomatis';
            statusText.style.color = '#10b981';
        } else {
            statusText.textContent = 'Gagal menyimpan!';
            statusText.style.color = '#ef4444';
        }
    })
    .catch(() => {
        statusText.textContent = 'Koneksi bermasalah!';
        statusText.style.color = '#ef4444';
    });
}

// Exam Timer Countdown
function updateTimer() {
    if (remainingSeconds <= 0) {
        alert('Waktu ujian telah habis! Sistem akan mengumpulkan ujian secara otomatis.');
        window.location.href = 'exam.php?action=finish&attempt_id=<?= $attempt_id ?>';
        return;
    }

    const hours = Math.floor(remainingSeconds / 3600);
    const minutes = Math.floor((remainingSeconds % 3600) / 60);
    const seconds = remainingSeconds % 60;

    const timerStr = 
        String(hours).padStart(2, '0') + ':' + 
        String(minutes).padStart(2, '0') + ':' + 
        String(seconds).padStart(2, '0');

    document.getElementById('exam-timer').textContent = timerStr;
    const timerBox = document.getElementById('timer-box');
    if (timerBox) {
        timerBox.classList.toggle('timer-urgent', remainingSeconds <= 300);
        timerBox.classList.toggle('timer-warn', remainingSeconds > 300 && remainingSeconds <= 600);
    }
    remainingSeconds--;
}

setInterval(updateTimer, 1000);
updateTimer();

function finishExam() {
    if (confirm('Apakah Anda yakin ingin mengakhiri dan mengumpulkan jawaban ujian ini?')) {
        window.location.href = 'exam.php?action=finish&attempt_id=<?= $attempt_id ?>';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
