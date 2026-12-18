<?php
// includes/tryout_blueprint.php
// ============================================================================
// BLUEPRINT STANDAR TRYOUT CAT & PENGACAKAN TERSTRATA — SIAP TES
// Mengacu pada KepmenPAN-RB No. 674 Tahun 2026:
// - CPNS SKD = 110 soal (30 TWK, 35 TIU, 45 TKP) dalam 100 menit
// - Passing grade resmi BKN (65 / 80 / 166)
// - Pengacakan terstrata per sub-materi & proporsi tingkat menengah–sulit
// ============================================================================

require_once __DIR__ . '/cpns2026_kisi.php';

/**
 * Ambil konfigurasi blueprint resmi untuk paket tryout
 */
function getTryoutPackageBlueprint(array $package): ?array {
    $pkgId = (int)($package['id'] ?? 0);
    $group = strtolower(trim((string)($package['category_group'] ?? '')));

    if ($pkgId === 1 || ($group === 'cpns' && stripos((string)($package['title'] ?? ''), 'cpns') !== false)) {
        return [
            'total_questions' => 110,
            'duration_minutes' => 100,
            'is_bkn_cpns' => true,
            'passing_label' => 'KepmenPAN-RB 674/2026: TWK ≥ 65, TIU ≥ 80, TKP ≥ 166',
            'min_total_pct' => null,
            'hard_ratio' => 0.45,
            'sections' => [
                [
                    'code' => 'TWK',
                    'count' => 30,
                    'passing_grade' => 65,
                    'subtopic_quotas' => [
                        'twk_nasionalisme' => 6,
                        'twk_integritas' => 6,
                        'twk_bela_negara' => 6,
                        'twk_empat_konsensus' => 6,
                        'twk_bahasa_indonesia' => 6,
                    ],
                ],
                [
                    'code' => 'TIU',
                    'count' => 35,
                    'passing_grade' => 80,
                    'subtopic_quotas' => [
                        'tiu_verbal_silogisme' => 4,
                        'tiu_verbal_induktif' => 4,
                        'tiu_verbal_analitis' => 4,
                        'tiu_numerik_berhitung' => 3,
                        'tiu_numerik_deret' => 4,
                        'tiu_numerik_perbandingan' => 3,
                        'tiu_numerik_cerita' => 4,
                        'tiu_figural_serial' => 3,
                        'tiu_figural_analogi' => 3,
                        'tiu_figural_matriks' => 3,
                    ],
                ],
                [
                    'code' => 'TKP',
                    'count' => 45,
                    'passing_grade' => 166,
                    'subtopic_quotas' => [
                        'tkp_pelayanan_publik' => 8,
                        'tkp_jejaring_kerja' => 7,
                        'tkp_sosial_budaya' => 7,
                        'tkp_adaptasi_tik' => 8,
                        'tkp_profesionalisme' => 8,
                        'tkp_anti_radikalisme' => 7,
                    ],
                ],
            ],
        ];
    }

    if ($pkgId === 2) {
        return [
            'total_questions' => 90,
            'duration_minutes' => 90,
            'is_bkn_cpns' => false,
            'passing_label' => 'Minimal 60% Skor Total (≥ 270 / 450)',
            'min_total_pct' => 60,
            'hard_ratio' => 0.40,
            'sections' => [
                ['code' => 'TKD_BUMN', 'count' => 40, 'passing_grade' => 120],
                ['code' => 'AKHLAK',   'count' => 25, 'passing_grade' => 80],
                ['code' => 'ENG_BUMN', 'count' => 25, 'passing_grade' => 70],
            ],
        ];
    }

    if ($pkgId === 3) {
        return [
            'total_questions' => 70,
            'duration_minutes' => 90,
            'is_bkn_cpns' => false,
            'passing_label' => 'Minimal 60% Skor Total (≥ 210 / 350)',
            'min_total_pct' => 60,
            'hard_ratio' => 0.45,
            'sections' => [
                [
                    'code' => 'TWK',
                    'count' => 15,
                    'passing_grade' => 45,
                    'subtopic_quotas' => [
                        'twk_nasionalisme' => 3,
                        'twk_integritas' => 3,
                        'twk_bela_negara' => 3,
                        'twk_empat_konsensus' => 3,
                        'twk_bahasa_indonesia' => 3,
                    ],
                ],
                [
                    'code' => 'TIU',
                    'count' => 15,
                    'passing_grade' => 45,
                    'subtopic_quotas' => [
                        'tiu_verbal_silogisme' => 2,
                        'tiu_verbal_induktif' => 2,
                        'tiu_verbal_analitis' => 2,
                        'tiu_numerik_berhitung' => 1,
                        'tiu_numerik_deret' => 2,
                        'tiu_numerik_perbandingan' => 1,
                        'tiu_numerik_cerita' => 2,
                        'tiu_figural_serial' => 1,
                        'tiu_figural_analogi' => 1,
                        'tiu_figural_matriks' => 1,
                    ],
                ],
                [
                    'code' => 'TKP',
                    'count' => 15,
                    'passing_grade' => 55,
                    'subtopic_quotas' => [
                        'tkp_pelayanan_publik' => 3,
                        'tkp_jejaring_kerja' => 2,
                        'tkp_sosial_budaya' => 2,
                        'tkp_adaptasi_tik' => 3,
                        'tkp_profesionalisme' => 3,
                        'tkp_anti_radikalisme' => 2,
                    ],
                ],
                ['code' => 'KEDINASAN_TPA', 'count' => 25, 'passing_grade' => 75],
            ],
        ];
    }

    if ($pkgId === 4) {
        return [
            'total_questions' => 50,
            'duration_minutes' => 60,
            'is_bkn_cpns' => false,
            'passing_label' => 'Minimal 65% Skor Total (≥ 163 / 250)',
            'min_total_pct' => 65,
            'hard_ratio' => 0.40,
            'sections' => [
                ['code' => 'PSIKO_LOGIKA',  'count' => 20, 'passing_grade' => 65],
                ['code' => 'PSIKO_SPASIAL', 'count' => 15, 'passing_grade' => 45],
                ['code' => 'PSIKO_SJT',     'count' => 15, 'passing_grade' => 53],
            ],
        ];
    }

    if ($pkgId === 5) {
        return [
            'total_questions' => 30,
            'duration_minutes' => 30,
            'is_bkn_cpns' => false,
            'passing_label' => 'Minimal 60% Skor Total (≥ 90 / 150)',
            'min_total_pct' => 60,
            'hard_ratio' => 0.40,
            'sections' => [
                [
                    'code' => 'TWK',
                    'count' => 5,
                    'passing_grade' => 15,
                    'subtopic_quotas' => [
                        'twk_nasionalisme' => 1,
                        'twk_integritas' => 1,
                        'twk_bela_negara' => 1,
                        'twk_empat_konsensus' => 1,
                        'twk_bahasa_indonesia' => 1,
                    ],
                ],
                [
                    'code' => 'TIU',
                    'count' => 5,
                    'passing_grade' => 15,
                    'subtopic_quotas' => [
                        ['codes' => ['tiu_verbal_silogisme', 'tiu_verbal_induktif'], 'count' => 1],
                        ['codes' => ['tiu_verbal_analitis'], 'count' => 1],
                        ['codes' => ['tiu_numerik_berhitung', 'tiu_numerik_deret'], 'count' => 1],
                        ['codes' => ['tiu_numerik_perbandingan', 'tiu_numerik_cerita'], 'count' => 1],
                        ['codes' => ['tiu_figural_serial', 'tiu_figural_analogi', 'tiu_figural_matriks'], 'count' => 1],
                    ],
                ],
                [
                    'code' => 'TKP',
                    'count' => 5,
                    'passing_grade' => 18,
                    'subtopic_quotas' => [
                        'tkp_pelayanan_publik' => 1,
                        'tkp_jejaring_kerja' => 1,
                        'tkp_adaptasi_tik' => 1,
                        'tkp_profesionalisme' => 1,
                        ['codes' => ['tkp_sosial_budaya', 'tkp_anti_radikalisme'], 'count' => 1],
                    ],
                ],
                ['code' => 'TKD_BUMN',     'count' => 5, 'passing_grade' => 15],
                ['code' => 'AKHLAK',       'count' => 5, 'passing_grade' => 18],
                ['code' => 'PSIKO_LOGIKA', 'count' => 5, 'passing_grade' => 15],
            ],
        ];
    }

    return null;
}

/**
 * Pengacakan Fisher-Yates dengan CSPRNG random_int() agar urutan soal selalu berbeda di setiap akses
 */
function cryptoShuffleArray(array $items): array {
    $n = count($items);
    for ($i = $n - 1; $i > 0; $i--) {
        $j = random_int(0, $i);
        $tmp = $items[$i];
        $items[$i] = $items[$j];
        $items[$j] = $tmp;
    }
    return $items;
}

/**
 * Pilih soal sebanyak $need dari kandidat baris [id, difficulty] dengan menjaga proporsi menengah–sulit.
 */
function pickQuestionsWithDifficultyMix(array $rows, int $need, float $hardRatio, array &$usedMap): array {
    if ($need <= 0 || empty($rows)) {
        return [];
    }

    $hardPool = [];
    $medPool = [];
    foreach ($rows as $r) {
        $qid = (int)$r['id'];
        if (isset($usedMap[$qid])) {
            continue;
        }
        $diff = strtolower(trim((string)($r['difficulty'] ?? 'medium')));
        if ($diff === 'hard') {
            $hardPool[] = $qid;
        } else {
            $medPool[] = $qid;
        }
    }

    $hardPool = cryptoShuffleArray($hardPool);
    $medPool = cryptoShuffleArray($medPool);

    $wantHard = ($hardRatio > 0 && !empty($hardPool)) ? (int)round($need * $hardRatio) : 0;
    if ($need >= 2 && $hardRatio >= 0.35 && $wantHard === 0 && !empty($hardPool)) {
        $wantHard = 1;
    }
    $wantMed = max(0, $need - $wantHard);

    $picked = [];
    foreach ($hardPool as $qid) {
        if (count($picked) >= $wantHard) {
            break;
        }
        $usedMap[$qid] = true;
        $picked[] = $qid;
    }
    foreach ($medPool as $qid) {
        if (count($picked) >= $wantHard + $wantMed || count($picked) >= $need) {
            break;
        }
        if (isset($usedMap[$qid])) {
            continue;
        }
        $usedMap[$qid] = true;
        $picked[] = $qid;
    }

    // Backfill bila salah satu level kurang
    if (count($picked) < $need) {
        $rest = cryptoShuffleArray(array_merge($hardPool, $medPool));
        foreach ($rest as $qid) {
            if (isset($usedMap[$qid])) {
                continue;
            }
            $usedMap[$qid] = true;
            $picked[] = $qid;
            if (count($picked) >= $need) {
                break;
            }
        }
    }

    return $picked;
}

/**
 * Ambil daftar ID soal secara ACAK TERSTRATA dari bank soal aktif sesuai blueprint paket.
 */
function generateRandomizedPackageQuestions(PDO $db, array $package): array {
    $randOrder = function_exists('sqlRandomOrder') ? sqlRandomOrder($db) : 'RANDOM()';
    $blueprint = getTryoutPackageBlueprint($package);
    $selectedIds = [];
    $usedMap = [];

    if ($blueprint !== null && !empty($blueprint['sections'])) {
        $hardRatio = isset($blueprint['hard_ratio']) ? (float)$blueprint['hard_ratio'] : 0.45;

        foreach ($blueprint['sections'] as $sec) {
            $code = (string)$sec['code'];
            $need = max(1, (int)$sec['count']);

            $stmt = $db->prepare("
                SELECT q.id, q.subtopic, q.difficulty
                FROM questions q
                JOIN categories c ON q.category_id = c.id
                WHERE c.code = ? AND COALESCE(q.is_active, 1) = 1
            ");
            $stmt->execute([$code]);
            $allRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($allRows)) {
                continue;
            }

            $sectionPicked = [];

            // Pengambilan terstrata per sub-materi bila blueprint mendefinisikan subtopic_quotas
            if (!empty($sec['subtopic_quotas']) && is_array($sec['subtopic_quotas'])) {
                $bySubtopic = [];
                foreach ($allRows as $r) {
                    $st = trim((string)($r['subtopic'] ?? ''));
                    $bySubtopic[$st][] = $r;
                }

                foreach ($sec['subtopic_quotas'] as $qKey => $qVal) {
                    if (is_array($qVal) && isset($qVal['codes'])) {
                        $subNeed = max(1, (int)($qVal['count'] ?? 1));
                        $subPool = [];
                        foreach ($qVal['codes'] as $subCode) {
                            if (!empty($bySubtopic[$subCode])) {
                                foreach ($bySubtopic[$subCode] as $r) {
                                    $subPool[] = $r;
                                }
                            }
                        }
                    } else {
                        $subCode = (string)$qKey;
                        $subNeed = max(1, (int)$qVal);
                        $subPool = $bySubtopic[$subCode] ?? [];
                    }

                    if (!empty($subPool)) {
                        $got = pickQuestionsWithDifficultyMix($subPool, $subNeed, $hardRatio, $usedMap);
                        foreach ($got as $qid) {
                            $sectionPicked[] = $qid;
                        }
                    }
                }
            }

            // Backfill agar jumlah soal per seksi selalu tepat (mis. 30 TWK, 35 TIU, 45 TKP)
            $remainingNeed = $need - count($sectionPicked);
            if ($remainingNeed > 0) {
                $extra = pickQuestionsWithDifficultyMix($allRows, $remainingNeed, $hardRatio, $usedMap);
                foreach ($extra as $qid) {
                    $sectionPicked[] = $qid;
                }
            }

            // Acak urutan soal di dalam seksi (untuk menjaga keragaman urutan dalam TWK/TIU/TKP)
            $sectionPicked = cryptoShuffleArray($sectionPicked);
            foreach ($sectionPicked as $qid) {
                $selectedIds[] = $qid;
            }
        }

        if (!empty($selectedIds)) {
            return $selectedIds;
        }
    }

    // Fallback untuk paket custom buatan Admin: ambil soal aktif milik paket tersebut secara ACAK
    $pkgId = (int)($package['id'] ?? 0);
    if ($pkgId > 0) {
        $stmt = $db->prepare("SELECT id FROM questions WHERE package_id = ? AND COALESCE(is_active, 1) = 1 ORDER BY $randOrder");
        $stmt->execute([$pkgId]);
        $pool = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($pool)) {
            return cryptoShuffleArray(array_map('intval', $pool));
        }
    }

    // Fallback terakhir: ambil acak dari grup kategori paket
    $group = strtolower(trim((string)($package['category_group'] ?? 'all')));
    if ($group !== '' && $group !== 'all') {
        $stmt = $db->prepare("
            SELECT q.id
            FROM questions q
            JOIN categories c ON q.category_id = c.id
            WHERE c.category_group = ? AND COALESCE(q.is_active, 1) = 1
            ORDER BY $randOrder
            LIMIT 50
        ");
        $stmt->execute([$group]);
        $pool = $stmt->fetchAll(PDO::FETCH_COLUMN);
        if (!empty($pool)) {
            return cryptoShuffleArray(array_map('intval', $pool));
        }
    }

    $pool = $db->query("SELECT id FROM questions WHERE COALESCE(is_active, 1) = 1 ORDER BY $randOrder LIMIT 50")->fetchAll(PDO::FETCH_COLUMN);
    return cryptoShuffleArray(array_map('intval', $pool));
}

/**
 * Ambil statistik jumlah soal bank AKTIF per kode kategori (untuk kapasitas bank soal di UI)
 */
function getBankQuestionCountsByCode(PDO $db): array {
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $cache = [];
    try {
        $rows = $db->query("
            SELECT c.code, COUNT(q.id) as cnt
            FROM categories c
            LEFT JOIN questions q ON q.category_id = c.id AND COALESCE(q.is_active, 1) = 1
            GROUP BY c.id, c.code
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $cache[(string)$r['code']] = (int)$r['cnt'];
        }
    } catch (Throwable $e) {}
    return $cache;
}

/**
 * Hitung metadata tampilan kartu paket (jumlah soal efektif, komposisi, dan ukuran bank soal)
 */
function getPackageDisplayMeta(PDO $db, array $package, array $fallbackComposition = []): array {
    $blueprint = getTryoutPackageBlueprint($package);
    $bankCounts = getBankQuestionCountsByCode($db);

    if ($blueprint !== null) {
        $effectiveTotal = 0;
        $poolTotal = 0;
        $labels = [];
        foreach ($blueprint['sections'] as $sec) {
            $code = (string)$sec['code'];
            $avail = $bankCounts[$code] ?? 0;
            $actualCount = min((int)$sec['count'], $avail > 0 ? $avail : (int)$sec['count']);
            $effectiveTotal += $actualCount;
            $poolTotal += $avail;

            if (!empty($blueprint['is_bkn_cpns'])) {
                $labels[] = $code . ' (' . $actualCount . ' Soal • PG ' . (int)$sec['passing_grade'] . ')';
            } else {
                $labels[] = $code . ' (' . $actualCount . ' Soal)';
            }
        }
        return [
            'question_count' => $effectiveTotal,
            'bank_pool_count' => $poolTotal,
            'composition_labels' => $labels,
            'passing_label' => $blueprint['passing_label'],
            'is_bkn_cpns' => !empty($blueprint['is_bkn_cpns']),
        ];
    }

    return [
        'question_count' => (int)($package['question_count'] ?? 0),
        'bank_pool_count' => (int)($package['question_count'] ?? 0),
        'composition_labels' => $fallbackComposition,
        'passing_label' => 'Passing Grade Minimal 60%',
        'is_bkn_cpns' => false,
    ];
}

/**
 * Evaluasi kelulusan konsisten antara exam.php (saat finish) dan hasil.php (saat tampil rincian)
 */
function evaluateTryoutPassing(array $attempt, array $catScoresMap, array $catMaxMap, int $totalScore): array {
    $mode = (string)($attempt['mode'] ?? 'tryout');
    $pkgId = (int)($attempt['package_id'] ?? 0);
    $blueprint = ($mode === 'tryout')
        ? getTryoutPackageBlueprint([
            'id' => $pkgId,
            'title' => $attempt['package_title'] ?? '',
            'category_group' => $attempt['category_group'] ?? '',
        ])
        : null;

    $isBknCpns = ($blueprint !== null && !empty($blueprint['is_bkn_cpns']));
    $categoryTargets = [];

    if ($isBknCpns) {
        $bknThresholds = ['TWK' => 65, 'TIU' => 80, 'TKP' => 166];
        $allPassed = true;
        foreach ($bknThresholds as $code => $pg) {
            $sc = (int)($catScoresMap[$code] ?? 0);
            $ok = ($sc >= $pg);
            if (!$ok) {
                $allPassed = false;
            }
            $categoryTargets[$code] = [
                'target' => $pg,
                'passed' => $ok,
                'label' => 'Ambang Batas BKN: ' . $pg,
            ];
        }
        return [
            'is_passed' => $allPassed,
            'is_bkn_cpns' => true,
            'category_targets' => $categoryTargets,
            'passing_label' => 'KepmenPAN-RB 674/2026: TWK ≥ 65, TIU ≥ 80, TKP ≥ 166',
        ];
    }

    // Paket non-CPNS atau Latihan Mandiri
    $totalMax = array_sum($catMaxMap);
    $minPct = ($blueprint !== null && !empty($blueprint['min_total_pct'])) ? (int)$blueprint['min_total_pct'] : 60;
    $minScore = (int)ceil($totalMax * ($minPct / 100));

    $sectionPgMap = [];
    if ($blueprint !== null) {
        foreach ($blueprint['sections'] as $sec) {
            $sectionPgMap[$sec['code']] = (int)$sec['passing_grade'];
        }
    }

    foreach ($catScoresMap as $code => $sc) {
        $cMax = (int)($catMaxMap[$code] ?? 0);
        $target = isset($sectionPgMap[$code]) ? $sectionPgMap[$code] : (int)ceil($cMax * 0.6);
        $categoryTargets[$code] = [
            'target' => $target,
            'passed' => ($sc >= $target),
            'label' => 'Target Minimal: ' . $target,
        ];
    }

    return [
        'is_passed' => ($totalMax > 0 && $totalScore >= $minScore),
        'is_bkn_cpns' => false,
        'category_targets' => $categoryTargets,
        'passing_label' => 'Minimal ' . $minPct . '% Skor Total (≥ ' . $minScore . ' / ' . $totalMax . ')',
    ];
}
