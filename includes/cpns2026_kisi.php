<?php
/**
 * includes/cpns2026_kisi.php
 * Taxonomy resmi kisi-kisi SKD CPNS Tahun Anggaran 2026
 * berdasarkan KepmenPAN-RB Nomor 674 Tahun 2026 (20 November 2026)
 * serta helper sanitasi & rendering diagram SVG Figural TIU.
 */

if (!function_exists('getCpns2026Subtopics')) {
    /**
     * Daftar lengkap 21 sub-materi resmi SKD CPNS 2026 (TWK: 5, TIU: 10, TKP: 6).
     */
    function getCpns2026Subtopics(?string $catCode = null): array
    {
        $all = [
            // TWK — 5 sub-materi (total 30 soal CPNS, 15 soal Kedinasan)
            'twk_nasionalisme' => [
                'code' => 'twk_nasionalisme',
                'category_code' => 'TWK',
                'group_label' => 'TWK',
                'name' => 'Nasionalisme',
                'short_name' => 'Nasionalisme',
                'description' => 'Aktualisasi cinta tanah air, kesadaran berbangsa dan bernegara, penghargaan keberagaman, dan persatuan nasional.',
                'tryout_cpns_quota' => 6,
                'tryout_kedinasan_quota' => 3,
            ],
            'twk_integritas' => [
                'code' => 'twk_integritas',
                'category_code' => 'TWK',
                'group_label' => 'TWK',
                'name' => 'Integritas',
                'short_name' => 'Integritas',
                'description' => 'Keselarasan pikiran, perkataan, sikap, dan tindakan berdasarkan kejujuran, tanggung jawab, konsistensi, dan antikorupsi.',
                'tryout_cpns_quota' => 6,
                'tryout_kedinasan_quota' => 3,
            ],
            'twk_bela_negara' => [
                'code' => 'twk_bela_negara',
                'category_code' => 'TWK',
                'group_label' => 'TWK',
                'name' => 'Bela Negara',
                'short_name' => 'Bela Negara',
                'description' => 'Nilai dasar bela negara sesuai peran, tanggung jawab, dan ketentuan peraturan perundang-undangan untuk menjaga kedaulatan.',
                'tryout_cpns_quota' => 6,
                'tryout_kedinasan_quota' => 3,
            ],
            'twk_empat_konsensus' => [
                'code' => 'twk_empat_konsensus',
                'category_code' => 'TWK',
                'group_label' => 'TWK',
                'name' => 'Empat Konsensus Kebangsaan',
                'short_name' => 'Empat Konsensus',
                'description' => 'Pemahaman, analisis, dan penerapan Pancasila, UUD NRI 1945, NKRI, dan Bhinneka Tunggal Ika dalam kehidupan bernegara.',
                'tryout_cpns_quota' => 6,
                'tryout_kedinasan_quota' => 3,
            ],
            'twk_bahasa_indonesia' => [
                'code' => 'twk_bahasa_indonesia',
                'category_code' => 'TWK',
                'group_label' => 'TWK',
                'name' => 'Bahasa Indonesia (Literasi & Evaluasi Informasi)',
                'short_name' => 'Bahasa Indonesia',
                'description' => 'Pengetahuan kebahasaan dan kemahiran berbahasa untuk memahami, menggunakan, mengevaluasi, dan merefleksi informasi.',
                'tryout_cpns_quota' => 6,
                'tryout_kedinasan_quota' => 3,
            ],

            // TIU — 10 sub-materi (total 35 soal CPNS, 15 soal Kedinasan)
            'tiu_verbal_silogisme' => [
                'code' => 'tiu_verbal_silogisme',
                'category_code' => 'TIU',
                'group_label' => 'TIU Verbal',
                'name' => 'Kemampuan Verbal: Silogisme Deduktif',
                'short_name' => 'Silogisme',
                'description' => 'Bernalar deduktif menghubungkan premis untuk menarik satu simpulan logis yang pasti benar tanpa asumsi tambahan.',
                'tryout_cpns_quota' => 4,
                'tryout_kedinasan_quota' => 2,
            ],
            'tiu_verbal_induktif' => [
                'code' => 'tiu_verbal_induktif',
                'category_code' => 'TIU',
                'group_label' => 'TIU Verbal',
                'name' => 'Kemampuan Verbal: Penalaran Induktif',
                'short_name' => 'Penalaran Induktif',
                'description' => 'Mengidentifikasi pola hubungan, tren, atau prinsip umum dari fakta terpisah untuk merumuskan generalisasi/hipotesis paling kuat.',
                'tryout_cpns_quota' => 4,
                'tryout_kedinasan_quota' => 2,
            ],
            'tiu_verbal_analitis' => [
                'code' => 'tiu_verbal_analitis',
                'category_code' => 'TIU',
                'group_label' => 'TIU Verbal',
                'name' => 'Kemampuan Verbal: Penalaran Analitis',
                'short_name' => 'Analitis',
                'description' => 'Mengurai informasi kompleks, memetakan hubungan antarvariabel, dan mengevaluasi kombinasi keputusan valid.',
                'tryout_cpns_quota' => 4,
                'tryout_kedinasan_quota' => 2,
            ],
            'tiu_numerik_berhitung' => [
                'code' => 'tiu_numerik_berhitung',
                'category_code' => 'TIU',
                'group_label' => 'TIU Numerik',
                'name' => 'Kemampuan Numerik: Berhitung',
                'short_name' => 'Berhitung',
                'description' => 'Operasi hitung pecahan, desimal, persen, eksponen, akar, dan penyederhanaan aljabar secara cepat dan akurat.',
                'tryout_cpns_quota' => 3,
                'tryout_kedinasan_quota' => 1,
            ],
            'tiu_numerik_deret' => [
                'code' => 'tiu_numerik_deret',
                'category_code' => 'TIU',
                'group_label' => 'TIU Numerik',
                'name' => 'Kemampuan Numerik: Deret Angka',
                'short_name' => 'Deret Angka',
                'description' => 'Mengidentifikasi pola barisan angka bertingkat, multi-larik, operasi campuran, Fibonacci terstruktur, dan deret pecahan.',
                'tryout_cpns_quota' => 4,
                'tryout_kedinasan_quota' => 2,
            ],
            'tiu_numerik_perbandingan' => [
                'code' => 'tiu_numerik_perbandingan',
                'category_code' => 'TIU',
                'group_label' => 'TIU Numerik',
                'name' => 'Kemampuan Numerik: Perbandingan Kuantitatif',
                'short_name' => 'Perbandingan Kuantitatif',
                'description' => 'Menarik simpulan kuantitatif berdasarkan hubungan dua atau tiga data/variabel beserta syarat domainnya.',
                'tryout_cpns_quota' => 3,
                'tryout_kedinasan_quota' => 1,
            ],
            'tiu_numerik_cerita' => [
                'code' => 'tiu_numerik_cerita',
                'category_code' => 'TIU',
                'group_label' => 'TIU Numerik',
                'name' => 'Kemampuan Numerik: Soal Cerita Analisis',
                'short_name' => 'Soal Cerita',
                'description' => 'Analisis kuantitatif terapan meliputi perbandingan senilai/berbalik nilai, kecepatan susul/papasan, aritmetika sosial, statistika, dan peluang.',
                'tryout_cpns_quota' => 4,
                'tryout_kedinasan_quota' => 2,
            ],
            'tiu_figural_serial' => [
                'code' => 'tiu_figural_serial',
                'category_code' => 'TIU',
                'group_label' => 'TIU Figural',
                'name' => 'Kemampuan Figural: Serial Gambar',
                'short_name' => 'Figural Serial',
                'description' => 'Menemukan pola perubahan berurutan pada rangkaian gambar (rotasi, pergeseran elemen, inversi arsiran, dan perubahan jumlah sisi).',
                'tryout_cpns_quota' => 3,
                'tryout_kedinasan_quota' => 1,
            ],
            'tiu_figural_analogi' => [
                'code' => 'tiu_figural_analogi',
                'category_code' => 'TIU',
                'group_label' => 'TIU Figural',
                'name' => 'Kemampuan Figural: Analogi Gambar',
                'short_name' => 'Figural Analogi',
                'description' => 'Memetakan transformasi dua gambar berpasangan (A ke B) lalu menerapkan kaidah transformasi yang sama pada figur uji (C).',
                'tryout_cpns_quota' => 3,
                'tryout_kedinasan_quota' => 1,
            ],
            'tiu_figural_matriks' => [
                'code' => 'tiu_figural_matriks',
                'category_code' => 'TIU',
                'group_label' => 'TIU Figural',
                'name' => 'Kemampuan Figural: Penalaran Matriks',
                'short_name' => 'Figural Matriks',
                'description' => 'Memahami pola baris dan kolom dalam matriks 3x3 (distribusi atribut, superposisi XOR, penjumlahan elemen, dan rotasi simultan).',
                'tryout_cpns_quota' => 3,
                'tryout_kedinasan_quota' => 1,
            ],

            // TKP — 6 sub-materi (total 45 soal CPNS, 15 soal Kedinasan)
            'tkp_pelayanan_publik' => [
                'code' => 'tkp_pelayanan_publik',
                'category_code' => 'TKP',
                'group_label' => 'TKP',
                'name' => 'Pelayanan Publik',
                'short_name' => 'Pelayanan Publik',
                'description' => 'Memberikan pelayanan prima yang ramah, cekatan, inklusif, tanpa pamrih, serta berorientasi perbaikan berkelanjutan.',
                'tryout_cpns_quota' => 8,
                'tryout_kedinasan_quota' => 3,
            ],
            'tkp_jejaring_kerja' => [
                'code' => 'tkp_jejaring_kerja',
                'category_code' => 'TKP',
                'group_label' => 'TKP',
                'name' => 'Jejaring Kerja',
                'short_name' => 'Jejaring Kerja',
                'description' => 'Membangun dan memelihara kolaborasi internal dan eksternal yang mendorong peran aktif para pihak demi tujuan organisasi.',
                'tryout_cpns_quota' => 7,
                'tryout_kedinasan_quota' => 2,
            ],
            'tkp_sosial_budaya' => [
                'code' => 'tkp_sosial_budaya',
                'category_code' => 'TKP',
                'group_label' => 'TKP',
                'name' => 'Sosial Budaya',
                'short_name' => 'Sosial Budaya',
                'description' => 'Membangun relasi sosial positif berlandaskan penghormatan terhadap keragaman budaya untuk mewujudkan harmoni sosial.',
                'tryout_cpns_quota' => 7,
                'tryout_kedinasan_quota' => 2,
            ],
            'tkp_adaptasi_tik' => [
                'code' => 'tkp_adaptasi_tik',
                'category_code' => 'TKP',
                'group_label' => 'TKP',
                'name' => 'Adaptasi Perkembangan TIK',
                'short_name' => 'Adaptasi TIK',
                'description' => 'Menyesuaikan diri dan memanfaatkan teknologi informasi (termasuk SPBE, keamanan siber, dan AI) secara bijak dan etis.',
                'tryout_cpns_quota' => 8,
                'tryout_kedinasan_quota' => 3,
            ],
            'tkp_profesionalisme' => [
                'code' => 'tkp_profesionalisme',
                'category_code' => 'TKP',
                'group_label' => 'TKP',
                'name' => 'Profesionalisme',
                'short_name' => 'Profesionalisme',
                'description' => 'Menampilkan keahlian bidang, mengedepankan akuntabilitas serta integritas, dan berkomitmen tinggi dalam organisasi.',
                'tryout_cpns_quota' => 8,
                'tryout_kedinasan_quota' => 3,
            ],
            'tkp_anti_radikalisme' => [
                'code' => 'tkp_anti_radikalisme',
                'category_code' => 'TKP',
                'group_label' => 'TKP',
                'name' => 'Anti Radikalisme',
                'short_name' => 'Anti Radikalisme',
                'description' => 'Berpikir dan bertindak bijak, menolak perilaku kekerasan maupun pemaksaan keyakinan pribadi, dan menjaga ideologi bangsa.',
                'tryout_cpns_quota' => 7,
                'tryout_kedinasan_quota' => 2,
            ],
        ];

        if ($catCode === null || $catCode === '') {
            return $all;
        }
        $catUpper = strtoupper(trim($catCode));
        return array_filter($all, static function (array $item) use ($catUpper): bool {
            return $item['category_code'] === $catUpper;
        });
    }
}

if (!function_exists('getCpns2026SubtopicLabel')) {
    function getCpns2026SubtopicLabel(?string $subtopicCode, bool $short = false): string
    {
        if ($subtopicCode === null || trim($subtopicCode) === '') {
            return '';
        }
        $all = getCpns2026Subtopics();
        $key = trim($subtopicCode);
        if (!isset($all[$key])) {
            return ucwords(str_replace('_', ' ', $key));
        }
        return $short ? $all[$key]['short_name'] : $all[$key]['name'];
    }
}

if (!function_exists('getDifficultyMeta')) {
    function getDifficultyMeta(?string $difficulty): array
    {
        $d = strtolower(trim((string)$difficulty));
        if ($d === 'hard') {
            return ['code' => 'hard', 'label' => 'Sulit (HOTS)', 'short' => 'Sulit', 'badge_class' => 'badge-diff-hard'];
        }
        if ($d === 'medium') {
            return ['code' => 'medium', 'label' => 'Menengah', 'short' => 'Menengah', 'badge_class' => 'badge-diff-medium'];
        }
        return ['code' => 'standard', 'label' => 'Standar', 'short' => 'Standar', 'badge_class' => 'badge-navy'];
    }
}

if (!function_exists('getCpns2026PassingThresholds')) {
    /**
     * Lampiran II KepmenPAN-RB No. 674 Tahun 2026: Nilai Ambang Batas SKD CPNS 2026.
     */
    function getCpns2026PassingThresholds(): array
    {
        return [
            'umum' => [
                'label' => 'Kebutuhan Umum',
                'twk' => 65,
                'tiu' => 80,
                'tkp' => 166,
                'summary' => 'TWK >= 65, TIU >= 80, TKP >= 166 (Maks. 550)',
            ],
            'cumlaude_diaspora' => [
                'label' => 'Cum Laude & Diaspora',
                'cumulative' => 311,
                'tiu' => 85,
                'summary' => 'Kumulatif >= 311 dan TIU >= 85',
            ],
            'disabilitas_papua' => [
                'label' => 'Disabilitas & Putra/Putri Papua',
                'cumulative' => 286,
                'tiu' => 60,
                'summary' => 'Kumulatif >= 286 dan TIU >= 60',
            ],
        ];
    }
}

if (!function_exists('sanitizeInlineFiguralSvg')) {
    /**
     * Membersihkan SVG inline untuk soal Figural TIU dengan allowlist tag & atribut ketat.
     */
    function sanitizeInlineFiguralSvg(string $svgRaw): string
    {
        $svgRaw = trim($svgRaw);
        if ($svgRaw === '' || stripos($svgRaw, '<svg') === false) {
            return '';
        }

        $allowedTags = [
            'svg' => true,
            'g' => true,
            'rect' => true,
            'circle' => true,
            'ellipse' => true,
            'line' => true,
            'polyline' => true,
            'polygon' => true,
            'path' => true,
            'text' => true,
            'tspan' => true,
            'defs' => true,
            'marker' => true,
        ];

        $allowedAttrs = [
            'xmlns' => true,
            'viewbox' => true,
            'width' => true,
            'height' => true,
            'class' => true,
            'x' => true,
            'y' => true,
            'x1' => true,
            'y1' => true,
            'x2' => true,
            'y2' => true,
            'cx' => true,
            'cy' => true,
            'r' => true,
            'rx' => true,
            'ry' => true,
            'd' => true,
            'points' => true,
            'fill' => true,
            'fill-opacity' => true,
            'fill-rule' => true,
            'stroke' => true,
            'stroke-width' => true,
            'stroke-dasharray' => true,
            'stroke-linecap' => true,
            'stroke-linejoin' => true,
            'transform' => true,
            'opacity' => true,
            'text-anchor' => true,
            'dominant-baseline' => true,
            'font-size' => true,
            'font-weight' => true,
            'font-family' => true,
            'id' => true,
            'marker-end' => true,
            'refx' => true,
            'refy' => true,
            'markerwidth' => true,
            'markerheight' => true,
            'orient' => true,
            'role' => true,
            'aria-label' => true,
        ];

        if (!class_exists('DOMDocument')) {
            if (preg_match('/<\s*script|foreignObject|on[a-z]+\s*=|javascript:/i', $svgRaw)) {
                return '';
            }
            return $svgRaw;
        }

        $prevUseErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $loaded = $dom->loadXML($svgRaw, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevUseErrors);

        if (!$loaded || !$dom->documentElement || strtolower($dom->documentElement->nodeName) !== 'svg') {
            return '';
        }

        $sanitizeNode = static function (DOMElement $el) use (&$sanitizeNode, $allowedTags, $allowedAttrs): void {
            $children = [];
            foreach ($el->childNodes as $child) {
                $children[] = $child;
            }
            foreach ($children as $child) {
                if ($child instanceof DOMElement) {
                    $tag = strtolower($child->localName ?: $child->nodeName);
                    if (!isset($allowedTags[$tag])) {
                        $el->removeChild($child);
                        continue;
                    }
                    $sanitizeNode($child);
                } elseif ($child instanceof DOMComment || $child instanceof DOMProcessingInstruction) {
                    $el->removeChild($child);
                }
            }

            if ($el->hasAttributes()) {
                $toRemove = [];
                foreach ($el->attributes as $attr) {
                    $attrName = strtolower($attr->nodeName);
                    $attrVal = (string)$attr->nodeValue;
                    if (
                        !isset($allowedAttrs[$attrName]) ||
                        stripos($attrName, 'on') === 0 ||
                        preg_match('/javascript\s*:|data\s*:|<script/i', $attrVal)
                    ) {
                        $toRemove[] = $attr->nodeName;
                    }
                }
                foreach ($toRemove as $rmName) {
                    $el->removeAttribute($rmName);
                }
            }
        };

        $root = $dom->documentElement;
        $sanitizeNode($root);
        $out = $dom->saveXML($root);
        return is_string($out) ? trim($out) : '';
    }
}

if (!function_exists('renderQuestionContent')) {
    /**
     * Merender teks soal atau opsi dengan aman; mendukung tag [FIGURAL_SVG]...[/FIGURAL_SVG]
     * dan [OPT_SVG]...[/OPT_SVG] untuk diagram figural vektor TIU.
     */
    function renderQuestionContent(string $text, bool $isOption = false): string
    {
        if (
            strpos($text, '[FIGURAL_SVG]') === false &&
            strpos($text, '[OPT_SVG]') === false &&
            strpos($text, '[FIGURAL_IMG]') === false
        ) {
            $escaped = htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
            return $isOption ? $escaped : nl2br($escaped);
        }

        $pattern = '/(\[FIGURAL_SVG\].*?\[\/FIGURAL_SVG\]|\[OPT_SVG\].*?\[\/OPT_SVG\]|\[FIGURAL_IMG\].*?\[\/FIGURAL_IMG\])/s';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return nl2br(htmlspecialchars($text, ENT_QUOTES, 'UTF-8'));
        }

        $html = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            if (strpos($part, '[FIGURAL_SVG]') === 0 && substr($part, -14) === '[/FIGURAL_SVG]') {
                $rawSvg = substr($part, 13, -14);
                $cleanSvg = sanitizeInlineFiguralSvg($rawSvg);
                if ($cleanSvg !== '') {
                    $html .= '<div class="figural-diagram-wrap">' . $cleanSvg . '</div>';
                }
            } elseif (strpos($part, '[OPT_SVG]') === 0 && substr($part, -10) === '[/OPT_SVG]') {
                $rawSvg = substr($part, 9, -10);
                $cleanSvg = sanitizeInlineFiguralSvg($rawSvg);
                if ($cleanSvg !== '') {
                    $html .= '<div class="figural-opt-wrap">' . $cleanSvg . '</div>';
                }
            } elseif (strpos($part, '[FIGURAL_IMG]') === 0 && substr($part, -14) === '[/FIGURAL_IMG]') {
                $imgPath = trim(substr($part, 13, -14));
                if (preg_match('#^assets/img/figural_261226/[A-Za-z0-9_-]+\.png$#', $imgPath)) {
                    $safeSrc = htmlspecialchars($imgPath, ENT_QUOTES, 'UTF-8');
                    $html .= '<div class="figural-diagram-wrap figural-img-wrap"><img src="' . $safeSrc . '" alt="Diagram Soal Figural TIU" class="figural-img" loading="lazy"></div>';
                }
            } else {
                $trimmed = trim($part, "\r\n");
                if ($trimmed !== '') {
                    $escaped = htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8');
                    $html .= $isOption ? $escaped : ('<div class="question-text-part">' . nl2br($escaped) . '</div>');
                }
            }
        }
        return $html;
    }
}

if (!function_exists('hasFiguralOptionSvg')) {
    /**
     * Mengecek apakah daftar opsi soal mengandung diagram SVG [OPT_SVG].
     */
    function hasFiguralOptionSvg(array $options): bool
    {
        foreach ($options as $opt) {
            $val = is_array($opt) ? (string)($opt['text'] ?? '') : (string)$opt;
            if (strpos($val, '[OPT_SVG]') !== false) {
                return true;
            }
        }
        return false;
    }
}

if (!function_exists('stripFiguralMarkupForPreview')) {
    /**
     * Mengganti tag markup SVG menjadi label ringkas untuk tampilan tabel admin.
     */
    function stripFiguralMarkupForPreview(string $text): string
    {
        $clean = preg_replace('/\[FIGURAL_SVG\].*?\[\/FIGURAL_SVG\]/s', ' [Diagram Figural] ', $text);
        $clean = preg_replace('/\[FIGURAL_IMG\].*?\[\/FIGURAL_IMG\]/s', ' [Diagram Figural] ', (string)$clean);
        $clean = preg_replace('/\[OPT_SVG\].*?\[\/OPT_SVG\]/s', ' [Opsi Gambar] ', (string)$clean);
        return trim((string)preg_replace('/\s+/', ' ', (string)$clean));
    }
}
