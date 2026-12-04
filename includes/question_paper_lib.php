<?php
/**
 * Question Paper Arrangement & Export Library (PDF, DOCX, HTML, TXT)
 * Supports multiple templates, custom headings (no forced sections),
 * MCQ 1-line/2-line/vertical layouts, Hindi labels, Math Unicode symbols,
 * and embedded per-question images.
 */

if (!defined('CSC_APP')) {
    exit;
}

/**
 * Available paper layout templates.
 */
function getPaperTemplates() {
    return [
        'classic' => [
            'name' => 'Classic Board Exam',
            'description' => 'Traditional centered serif header with double-ruled metadata bar'
        ],
        'modern' => [
            'name' => 'Modern Minimal',
            'description' => 'Clean sans-serif layout with left accent bar and pill mark badges'
        ],
        'boxed' => [
            'name' => 'Formal Institutional Boxed',
            'description' => 'Framed page border with structured header grid table'
        ],
        'compact' => [
            'name' => 'Compact Unit Test',
            'description' => 'Space-saving tight layout ideal for 1-page quizzes and tests'
        ],
        'primary' => [
            'name' => 'Primary / Kids Friendly',
            'description' => 'Airy readable spacing with soft tinted header and extra writing room'
        ]
    ];
}

/**
 * Canonical question type metadata (English + Hindi defaults).
 */
function getQuestionTypeMeta() {
    return [
        'mcq' => [
            'label' => 'Multiple Choice (MCQ)',
            'section_title' => 'Multiple Choice Questions',
            'instruction' => 'Choose the correct option for each of the following questions.',
            'hi_title' => 'बहुविकल्पीय प्रश्न',
            'hi_instruction' => 'निम्नलिखित प्रश्नों के सही विकल्प चुनकर लिखिए।',
            'default_marks' => 1
        ],
        'fill_blank' => [
            'label' => 'Fill in the Blanks',
            'section_title' => 'Fill in the Blanks',
            'instruction' => 'Fill in the blanks with suitable words.',
            'hi_title' => 'रिक्त स्थान भरिए',
            'hi_instruction' => 'उचित शब्दों द्वारा रिक्त स्थानों की पूर्ति कीजिए।',
            'default_marks' => 1
        ],
        'true_false' => [
            'label' => 'True / False',
            'section_title' => 'True or False',
            'instruction' => 'State whether each of the following statements is True or False.',
            'hi_title' => 'सत्य / असत्य (सही या गलत)',
            'hi_instruction' => 'बताइए कि निम्नलिखित कथन सत्य हैं या असत्य।',
            'default_marks' => 1
        ],
        'match' => [
            'label' => 'Match the Following',
            'section_title' => 'Match the Following',
            'instruction' => 'Match the items in Column A with the correct items in Column B.',
            'hi_title' => 'सही जोड़ी मिलाइए',
            'hi_instruction' => 'स्तंभ अ के पदों का स्तंभ ब से सही मिलान कीजिए।',
            'default_marks' => 4
        ],
        'very_short' => [
            'label' => 'Very Short Answer',
            'section_title' => 'Very Short Answer Questions',
            'instruction' => 'Answer each question in one word or one sentence.',
            'hi_title' => 'अति लघु उत्तरीय प्रश्न',
            'hi_instruction' => 'प्रत्येक प्रश्न का उत्तर एक शब्द या एक वाक्य में लिखिए।',
            'default_marks' => 1
        ],
        'short' => [
            'label' => 'Short Answer',
            'section_title' => 'Short Answer Questions',
            'instruction' => 'Answer the following questions briefly.',
            'hi_title' => 'लघु उत्तरीय प्रश्न',
            'hi_instruction' => 'निम्नलिखित प्रश्नों के संक्षिप्त उत्तर लिखिए।',
            'default_marks' => 2
        ],
        'long' => [
            'label' => 'Long Answer / Essay',
            'section_title' => 'Long Answer Questions',
            'instruction' => 'Answer the following questions in detail.',
            'hi_title' => 'दीर्घ उत्तरीय प्रश्न',
            'hi_instruction' => 'निम्नलिखित प्रश्नों के उत्तर विस्तार से लिखिए।',
            'default_marks' => 5
        ],
        'unseen_passage' => [
            'label' => 'Unseen Passage',
            'section_title' => 'Unseen Passage (Reading Comprehension)',
            'instruction' => 'Read the passage carefully and answer the questions that follow.',
            'hi_title' => 'अपठित गद्यांश',
            'hi_instruction' => 'निम्नलिखित गद्यांश को ध्यानपूर्वक पढ़कर नीचे दिए गए प्रश्नों के उत्तर लिखिए।',
            'default_marks' => 5
        ]
    ];
}

/**
 * Localized paper labels based on language ('en' or 'hi').
 */
function getPaperLabels($lang = 'en') {
    if ($lang === 'hi') {
        return [
            'class' => 'कक्षा',
            'subject' => 'विषय',
            'date' => 'दिनांक',
            'time' => 'समय',
            'max_marks' => 'पूर्णांक',
            'student_name' => 'विद्यार्थी का नाम',
            'roll_no' => 'अनुक्रमांक',
            'instructions' => 'सामान्य निर्देश',
            'q_prefix' => 'प्र.',
            'or' => 'अथवा',
            'true_false' => 'सही / गलत',
            'col_a' => 'स्तंभ अ',
            'col_b' => 'स्तंभ ब',
            'marks' => 'अंक',
            'end_paper' => '*** प्रश्न पत्र समाप्त ***'
        ];
    }
    return [
        'class' => 'Class',
        'subject' => 'Subject',
        'date' => 'Date',
        'time' => 'Time Allowed',
        'max_marks' => 'Maximum Marks',
        'student_name' => 'Student Name',
        'roll_no' => 'Roll No.',
        'instructions' => 'General Instructions',
        'q_prefix' => 'Q',
        'or' => 'OR',
        'true_false' => 'True / False',
        'col_a' => 'Column A',
        'col_b' => 'Column B',
        'marks' => 'Marks',
        'end_paper' => '*** End of Question Paper ***'
    ];
}

/**
 * Format exam date nicely if ISO YYYY-MM-DD is supplied.
 */
function formatPaperExamDate($rawDate) {
    $rawDate = trim((string)$rawDate);
    if ($rawDate === '') {
        return '';
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $rawDate)) {
        $ts = strtotime($rawDate);
        if ($ts !== false) {
            return date('d M Y', $ts);
        }
    }
    return $rawDate;
}

/**
 * Normalize blank placeholders like [blank], ___, etc. into a consistent underline.
 */
function normalizeBlankText($text) {
    $text = str_ireplace(['[blank]', '(blank)', '____', '___'], '__________', (string)$text);
    return preg_replace('/_{4,}/', '__________', $text);
}

/**
 * Parse and validate an image data URL attached to a question.
 * Returns ['ext' => 'png'|'jpg'|'gif'|'webp', 'mime' => ..., 'binary' => ..., 'width' => int, 'height' => int] or null.
 */
function parseQuestionImageDataUrl($dataUrl) {
    if (!is_string($dataUrl) || strpos($dataUrl, 'data:image/') !== 0) {
        return null;
    }
    if (!preg_match('#^data:image/(png|jpeg|jpg|gif|webp);base64,([A-Za-z0-9+/=\s]+)$#i', $dataUrl, $m)) {
        return null;
    }
    $rawExt = strtolower($m[1]);
    $ext = ($rawExt === 'jpg') ? 'jpeg' : $rawExt;
    $binary = base64_decode($m[2], true);
    if ($binary === false || strlen($binary) === 0 || strlen($binary) > 3 * 1024 * 1024) {
        return null;
    }
    $info = @getimagesizefromstring($binary);
    if (!$info || empty($info[0]) || empty($info[1])) {
        return null;
    }
    return [
        'ext' => ($ext === 'jpeg' ? 'jpg' : $ext),
        'mime' => 'image/' . $ext,
        'binary' => $binary,
        'width' => (int)$info[0],
        'height' => (int)$info[1]
    ];
}

/**
 * Arrange raw paper data into customizable question-type groups with computed marks.
 */
function arrangeQuestionPaper($rawData) {
    if (!is_array($rawData)) {
        $rawData = [];
    }

    $typeMeta = getQuestionTypeMeta();
    $templates = getPaperTemplates();
    $settingsRaw = is_array($rawData['settings'] ?? null) ? $rawData['settings'] : [];

    $template = $settingsRaw['template'] ?? 'classic';
    if (!isset($templates[$template])) {
        $template = 'classic';
    }

    $language = ($settingsRaw['language'] ?? 'en') === 'hi' ? 'hi' : 'en';
    $labels = getPaperLabels($language);

    $numberingStyle = ($settingsRaw['numberingStyle'] ?? 'continuous') === 'section' ? 'section' : 'continuous';
    $fontSize = in_array($settingsRaw['fontSize'] ?? 'standard', ['compact', 'standard', 'large'], true)
        ? $settingsRaw['fontSize']
        : 'standard';

    $instructionsRaw = $rawData['instructions'] ?? '';
    if (is_array($instructionsRaw)) {
        $instructions = array_values(array_filter(array_map('trim', $instructionsRaw), fn($l) => $l !== ''));
    } else {
        $lines = preg_split('/\r\n|\r|\n/', (string)$instructionsRaw);
        $instructions = array_values(array_filter(array_map('trim', $lines), fn($l) => $l !== ''));
    }

    $questionsRaw = is_array($rawData['questions'] ?? null) ? $rawData['questions'] : [];
    $grouped = [];
    foreach ($typeMeta as $typeKey => $_) {
        $grouped[$typeKey] = [];
    }

    foreach ($questionsRaw as $q) {
        if (!is_array($q)) {
            continue;
        }
        $type = $q['type'] ?? 'short';
        if (!isset($typeMeta[$type])) {
            $type = 'short';
        }
        $text = trim((string)($q['text'] ?? ''));
        $marks = max(0, (float)($q['marks'] ?? $typeMeta[$type]['default_marks']));
        if (floor($marks) == $marks) {
            $marks = (int)$marks;
        }

        // Optional image attachment
        $imageObj = null;
        if (is_array($q['image'] ?? null) && !empty($q['image']['dataUrl'])) {
            $dataUrl = (string)$q['image']['dataUrl'];
            if (strpos($dataUrl, 'data:image/') === 0 && strlen($dataUrl) <= 4 * 1024 * 1024) {
                $imgSize = in_array($q['image']['size'] ?? 'medium', ['small', 'medium', 'large'], true)
                    ? $q['image']['size']
                    : 'medium';
                $imageObj = [
                    'dataUrl' => $dataUrl,
                    'size' => $imgSize,
                    'caption' => trim((string)($q['image']['caption'] ?? ''))
                ];
            }
        }

        if ($type === 'match') {
            $pairsRaw = is_array($q['pairs'] ?? null) ? $q['pairs'] : [];
            $pairs = [];
            foreach ($pairsRaw as $pair) {
                if (!is_array($pair)) {
                    continue;
                }
                $left = trim((string)($pair['left'] ?? ''));
                $right = trim((string)($pair['right'] ?? ''));
                if ($left !== '' || $right !== '') {
                    $pairs[] = ['left' => $left, 'right' => $right];
                }
            }
            if ($text === '' && empty($pairs) && !$imageObj) {
                continue;
            }
            if ($text === '') {
                $text = ($language === 'hi') ? 'निम्नलिखित का मिलान कीजिए:' : 'Match Column A with Column B:';
            }
            $grouped[$type][] = [
                'type' => $type,
                'text' => $text,
                'marks' => $marks,
                'pairs' => $pairs,
                'image' => $imageObj
            ];
            continue;
        }

        if ($type === 'unseen_passage') {
            $passage = trim((string)($q['passage'] ?? ''));
            $subRaw = is_array($q['subQuestions'] ?? null) ? $q['subQuestions'] : [];
            $subQuestions = [];
            foreach ($subRaw as $sq) {
                if (!is_array($sq)) {
                    continue;
                }
                $sqText = trim((string)($sq['text'] ?? ''));
                if ($sqText === '') {
                    continue;
                }
                $sqMarks = max(0, (float)($sq['marks'] ?? 0));
                if (floor($sqMarks) == $sqMarks) {
                    $sqMarks = (int)$sqMarks;
                }
                $subQuestions[] = ['text' => $sqText, 'marks' => $sqMarks];
            }
            if ($text === '' && $passage === '' && empty($subQuestions) && !$imageObj) {
                continue;
            }
            if ($text === '') {
                $text = ($language === 'hi')
                    ? 'निम्नलिखित गद्यांश को ध्यानपूर्वक पढ़कर प्रश्नों के उत्तर लिखिए:'
                    : 'Read the following passage carefully and answer the questions below:';
            }
            $grouped[$type][] = [
                'type' => $type,
                'text' => $text,
                'marks' => $marks,
                'passage' => $passage,
                'subQuestions' => $subQuestions,
                'image' => $imageObj
            ];
            continue;
        }

        if ($text === '' && !$imageObj) {
            continue;
        }

        if ($type === 'fill_blank') {
            $text = normalizeBlankText($text);
        }

        $options = [];
        $optionLayout = 'two_line';
        $showOptionBox = false;
        if ($type === 'mcq') {
            $optsRaw = is_array($q['options'] ?? null) ? $q['options'] : [];
            foreach ($optsRaw as $opt) {
                $val = trim((string)$opt);
                if ($val !== '') {
                    $options[] = $val;
                }
            }
            $rawLayout = $q['optionLayout'] ?? ($settingsRaw['defaultMcqLayout'] ?? 'two_line');
            if (in_array($rawLayout, ['single_line', 'two_line', 'vertical'], true)) {
                $optionLayout = $rawLayout;
            }
            $showOptionBox = array_key_exists('showOptionBox', $q)
                ? !empty($q['showOptionBox'])
                : !empty($settingsRaw['defaultMcqOptionBox']);
        }

        $orQuestion = '';
        if ($type === 'long' && !empty($q['orQuestion'])) {
            $orQuestion = trim((string)$q['orQuestion']);
        }

        $grouped[$type][] = [
            'type' => $type,
            'text' => $text,
            'marks' => $marks,
            'options' => $options,
            'optionLayout' => $optionLayout,
            'showOptionBox' => $showOptionBox,
            'orQuestion' => $orQuestion,
            'image' => $imageObj
        ];
    }

    // Group order (respect custom user ordering if provided)
    $defaultOrder = array_keys($typeMeta);
    $customOrder = is_array($rawData['groupOrder'] ?? null) ? $rawData['groupOrder'] : [];
    $orderedTypes = [];
    foreach ($customOrder as $t) {
        if (isset($typeMeta[$t]) && !in_array($t, $orderedTypes, true)) {
            $orderedTypes[] = $t;
        }
    }
    foreach ($defaultOrder as $t) {
        if (!in_array($t, $orderedTypes, true)) {
            $orderedTypes[] = $t;
        }
    }

    $groupMetaInput = is_array($rawData['groupMeta'] ?? null) ? $rawData['groupMeta'] : [];
    $groups = [];
    $globalQNum = 1;
    $calculatedTotalMarks = 0;
    $totalQuestions = 0;

    foreach ($orderedTypes as $typeKey) {
        if (empty($grouped[$typeKey])) {
            continue;
        }

        $meta = $typeMeta[$typeKey];
        $userGroupMeta = is_array($groupMetaInput[$typeKey] ?? null) ? $groupMetaInput[$typeKey] : [];

        $defaultHeading = ($language === 'hi') ? $meta['hi_title'] : $meta['section_title'];
        $defaultInst = ($language === 'hi') ? $meta['hi_instruction'] : $meta['instruction'];

        $heading = array_key_exists('heading', $userGroupMeta)
            ? trim((string)$userGroupMeta['heading'])
            : $defaultHeading;
        $instruction = array_key_exists('instruction', $userGroupMeta)
            ? trim((string)$userGroupMeta['instruction'])
            : $defaultInst;
        $customMarksLabel = trim((string)($userGroupMeta['customMarksLabel'] ?? ''));

        $groupMarks = 0;
        $localQNum = 1;
        $items = [];

        foreach ($grouped[$typeKey] as $item) {
            $qNumber = ($numberingStyle === 'continuous') ? $globalQNum : $localQNum;
            $item['number'] = $qNumber;
            $items[] = $item;
            $groupMarks += $item['marks'];
            $globalQNum++;
            $localQNum++;
            $totalQuestions++;
        }

        if (floor($groupMarks) == $groupMarks) {
            $groupMarks = (int)$groupMarks;
        }
        $calculatedTotalMarks += $groupMarks;

        $groups[] = [
            'type' => $typeKey,
            'title' => $heading !== '' ? $heading : $defaultHeading,
            'instruction' => $instruction,
            'total_marks' => $groupMarks,
            'custom_marks_label' => $customMarksLabel,
            'questions' => $items
        ];
    }

    $marksMode = ($rawData['marksMode'] ?? 'auto') === 'manual' ? 'manual' : 'auto';
    $manualMaxMarks = max(0, (int)($rawData['manualMaxMarks'] ?? 0));
    $displayMaxMarks = ($marksMode === 'manual' && $manualMaxMarks > 0) ? $manualMaxMarks : $calculatedTotalMarks;

    return [
        'schoolName' => trim((string)($rawData['schoolName'] ?? '')) ?: 'School / Institution Name',
        'schoolSubtitle' => trim((string)($rawData['schoolSubtitle'] ?? '')),
        'examTitle' => trim((string)($rawData['examTitle'] ?? '')) ?: 'Examination Question Paper',
        'subject' => trim((string)($rawData['subject'] ?? '')),
        'classGrade' => trim((string)($rawData['classGrade'] ?? '')),
        'examDate' => formatPaperExamDate($rawData['examDate'] ?? ''),
        'timeAllowed' => trim((string)($rawData['timeAllowed'] ?? '')),
        'maxMarks' => $displayMaxMarks,
        'calculatedMarks' => $calculatedTotalMarks,
        'totalQuestions' => $totalQuestions,
        'instructions' => $instructions,
        'labels' => $labels,
        'settings' => [
            'template' => $template,
            'language' => $language,
            'numberingStyle' => $numberingStyle,
            'fontSize' => $fontSize,
            'showStudentInfo' => !empty($settingsRaw['showStudentInfo']),
            'showMarks' => !isset($settingsRaw['showMarks']) || !empty($settingsRaw['showMarks']),
            'showGroupMarks' => !isset($settingsRaw['showSectionMarks']) || !empty($settingsRaw['showSectionMarks'])
        ],
        'groups' => $groups
    ];
}

/**
 * Sanitize filename for HTTP download headers.
 */
function sanitizePaperFilename($schoolName, $subject, $examTitle, $ext) {
    $parts = array_filter([$schoolName, $subject, $examTitle], fn($p) => trim((string)$p) !== '');
    $base = implode('_', $parts) ?: 'Question_Paper';
    $base = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $base);
    $base = trim(preg_replace('/_+/', '_', $base), '_');
    if (strlen($base) > 80) {
        $base = substr($base, 0, 80);
    }
    return ($base ?: 'Question_Paper') . '.' . ltrim($ext, '.');
}

/**
 * Escape XML text safely.
 */
function qpXmlEscape($text) {
    return htmlspecialchars((string)$text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

/**
 * Build a valid ZIP archive in pure PHP (no php-zip extension required).
 */
function buildMinimalZipArchive(array $files) {
    $data = '';
    $centralDir = '';
    $offset = 0;
    $useDeflate = function_exists('gzdeflate');

    foreach ($files as $name => $content) {
        $name = str_replace('\\', '/', $name);
        $uncompressedSize = strlen($content);
        $crc = crc32($content);

        if ($useDeflate && $uncompressedSize > 0) {
            $compressed = gzdeflate($content, 6);
            $method = 8;
        } else {
            $compressed = $content;
            $method = 0;
        }
        $compressedSize = strlen($compressed);
        $nameLen = strlen($name);

        $localHeader = pack(
            'VvvvvvVVVvv',
            0x04034b50,
            20,
            0,
            $method,
            0,
            0,
            $crc,
            $compressedSize,
            $uncompressedSize,
            $nameLen,
            0
        ) . $name;

        $data .= $localHeader . $compressed;

        $centralDir .= pack(
            'VvvvvvvVVVvvvvvVV',
            0x02014b50,
            20,
            20,
            0,
            $method,
            0,
            0,
            $crc,
            $compressedSize,
            $uncompressedSize,
            $nameLen,
            0,
            0,
            0,
            0,
            0,
            $offset
        ) . $name;

        $offset += strlen($localHeader) + $compressedSize;
    }

    $count = count($files);
    $cdSize = strlen($centralDir);
    $eocd = pack(
        'VvvvvVVv',
        0x06054b50,
        0,
        0,
        $count,
        $count,
        $cdSize,
        $offset,
        0
    );

    return $data . $centralDir . $eocd;
}

/**
 * Build an OOXML drawing paragraph for an embedded question image in DOCX.
 */
function buildDocxImageParagraph($relId, $docPrId, $imgName, $pxWidth, $pxHeight, $sizePreset = 'medium', $caption = '') {
    $maxWidthInches = ($sizePreset === 'small') ? 2.0 : (($sizePreset === 'large') ? 5.2 : 3.5);
    $maxWidthEmu = (int)round($maxWidthInches * 914400);
    $origWidthEmu = max(1, (int)round(($pxWidth / 96) * 914400));
    $origHeightEmu = max(1, (int)round(($pxHeight / 96) * 914400));

    $cx = min($maxWidthEmu, $origWidthEmu);
    $cy = (int)round($origHeightEmu * ($cx / $origWidthEmu));
    $maxHeightEmu = (int)round(4.5 * 914400);
    if ($cy > $maxHeightEmu) {
        $cx = (int)round($cx * ($maxHeightEmu / $cy));
        $cy = $maxHeightEmu;
    }

    $drawing = '<w:p><w:pPr><w:ind w:left="420"/><w:spacing w:before="40" w:after="60"/></w:pPr><w:r><w:drawing>'
        . '<wp:inline distT="0" distB="0" distL="0" distR="0">'
        . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/>'
        . '<wp:docPr id="' . (int)$docPrId . '" name="' . qpXmlEscape($imgName) . '"/>'
        . '<wp:cNvGraphicFramePr><a:graphicFrameLocks xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" noChangeAspect="1"/></wp:cNvGraphicFramePr>'
        . '<a:graphic xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main">'
        . '<a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:pic xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:nvPicPr><pic:cNvPr id="' . (int)$docPrId . '" name="' . qpXmlEscape($imgName) . '"/><pic:cNvPicPr/></pic:nvPicPr>'
        . '<pic:blipFill><a:blip r:embed="' . qpXmlEscape($relId) . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
        . '</pic:pic></a:graphicData></a:graphic></wp:inline></w:drawing></w:r></w:p>';

    if ($caption !== '') {
        $drawing .= '<w:p><w:pPr><w:ind w:left="420"/><w:spacing w:before="0" w:after="60"/></w:pPr>'
            . '<w:r><w:rPr><w:i/><w:sz w:val="18"/><w:color w:val="475569"/></w:rPr>'
            . '<w:t xml:space="preserve">' . qpXmlEscape($caption) . '</w:t></w:r></w:p>';
    }

    return $drawing;
}

/**
 * Build a genuine OOXML Word (.docx) document from arranged paper data.
 */
function buildQuestionPaperDocx(array $paper) {
    $tpl = $paper['settings']['template'];
    $labels = $paper['labels'];
    $fontName = ($tpl === 'modern' || $tpl === 'primary') ? 'Calibri' : 'Times New Roman';
    $fontScale = $paper['settings']['fontSize'];
    $baseHalfPt = ($fontScale === 'compact' || $tpl === 'compact') ? 20 : (($fontScale === 'large' || $tpl === 'primary') ? 24 : 22);
    $smallHalfPt = max(16, $baseHalfPt - 2);

    $accentHex = ($tpl === 'modern') ? '3730A3' : (($tpl === 'primary') ? '0F766E' : '0F172A');
    $headerShading = ($tpl === 'modern') ? 'EEF2FF' : (($tpl === 'primary') ? 'F0FDFA' : 'F1F5F9');

    $wParagraph = function($runsXml, $align = 'left', $spaceBefore = 0, $spaceAfter = 70, $extraPPr = '') {
        $jc = ($align !== 'left') ? '<w:jc w:val="' . $align . '"/>' : '';
        return '<w:p><w:pPr>' . $jc . '<w:spacing w:before="' . $spaceBefore . '" w:after="' . $spaceAfter . '"/>' . $extraPPr . '</w:pPr>' . $runsXml . '</w:p>';
    };

    $wRun = function($text, $halfPt = 22, $bold = false, $italic = false, $color = '111827') use ($fontName) {
        $rPr = '<w:rPr>'
            . '<w:rFonts w:ascii="' . $fontName . '" w:hAnsi="' . $fontName . '" w:cs="' . $fontName . '"/>'
            . ($bold ? '<w:b/>' : '')
            . ($italic ? '<w:i/>' : '')
            . '<w:color w:val="' . $color . '"/>'
            . '<w:sz w:val="' . $halfPt . '"/><w:szCs w:val="' . $halfPt . '"/>'
            . '</w:rPr>';
        return '<w:r>' . $rPr . '<w:t xml:space="preserve">' . qpXmlEscape($text) . '</w:t></w:r>';
    };

    $mediaFiles = [];
    $mediaRels = [];
    $mediaTypesUsed = [];
    $imgCounter = 0;

    $body = '';

    // 1. Header (First Page Only)
    $headerAlign = ($tpl === 'modern') ? 'left' : 'center';
    $schoolUpper = ($paper['settings']['language'] === 'hi') ? $paper['schoolName'] : mb_strtoupper($paper['schoolName'], 'UTF-8');
    $body .= $wParagraph($wRun($schoolUpper, 34, true, false, $accentHex), $headerAlign, 0, 30);
    if ($paper['schoolSubtitle'] !== '') {
        $body .= $wParagraph($wRun($paper['schoolSubtitle'], 20, false, false, '475569'), $headerAlign, 0, 30);
    }
    $body .= $wParagraph($wRun($paper['examTitle'], 26, true, false, '1E293B'), $headerAlign, 20, 90);

    // 2. Metadata Grid
    $metaLeft1 = ($paper['classGrade'] !== '' ? $labels['class'] . ': ' . $paper['classGrade'] : '');
    $metaCenter1 = ($paper['subject'] !== '' ? $labels['subject'] . ': ' . $paper['subject'] : '');
    $metaRight1 = ($paper['examDate'] !== '' ? $labels['date'] . ': ' . $paper['examDate'] : '');
    $metaLeft2 = ($paper['timeAllowed'] !== '' ? $labels['time'] . ': ' . $paper['timeAllowed'] : '');
    $metaRight2 = $labels['max_marks'] . ': ' . $paper['maxMarks'];

    if ($tpl === 'boxed') {
        $metaBorders = '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="8" w:space="0" w:color="1E293B"/>'
            . '<w:bottom w:val="single" w:sz="8" w:space="0" w:color="1E293B"/>'
            . '<w:left w:val="single" w:sz="8" w:space="0" w:color="1E293B"/>'
            . '<w:right w:val="single" w:sz="8" w:space="0" w:color="1E293B"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
            . '</w:tblBorders>';
    } else {
        $metaBorders = '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="12" w:space="0" w:color="' . $accentHex . '"/>'
            . '<w:bottom w:val="single" w:sz="12" w:space="0" w:color="' . $accentHex . '"/>'
            . '<w:left w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '</w:tblBorders>';
    }

    $body .= '<w:tbl><w:tblPr><w:tblW w:w="9890" w:type="dxa"/>' . $metaBorders . '</w:tblPr>';
    if ($metaLeft1 !== '' || $metaCenter1 !== '' || $metaRight1 !== '') {
        $body .= '<w:tr>'
            . '<w:tc><w:tcPr><w:tcW w:w="3296" w:type="dxa"/></w:tcPr>' . $wParagraph($wRun($metaLeft1, $smallHalfPt, true), 'left', 40, 20) . '</w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="3298" w:type="dxa"/></w:tcPr>' . $wParagraph($wRun($metaCenter1, $smallHalfPt, true), 'center', 40, 20) . '</w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="3296" w:type="dxa"/></w:tcPr>' . $wParagraph($wRun($metaRight1, $smallHalfPt, true), 'right', 40, 20) . '</w:tc>'
            . '</w:tr>';
    }
    $body .= '<w:tr>'
        . '<w:tc><w:tcPr><w:tcW w:w="3296" w:type="dxa"/></w:tcPr>' . $wParagraph($wRun($metaLeft2, $smallHalfPt, true), 'left', 20, 40) . '</w:tc>'
        . '<w:tc><w:tcPr><w:tcW w:w="3298" w:type="dxa"/></w:tcPr>' . $wParagraph($wRun('', $smallHalfPt), 'center', 20, 40) . '</w:tc>'
        . '<w:tc><w:tcPr><w:tcW w:w="3296" w:type="dxa"/></w:tcPr>' . $wParagraph($wRun($metaRight2, $smallHalfPt, true), 'right', 20, 40) . '</w:tc>'
        . '</w:tr></w:tbl>';

    if ($paper['settings']['showStudentInfo']) {
        $body .= $wParagraph(
            $wRun($labels['student_name'] . ': ____________________________     ' . $labels['roll_no'] . ': ______________', $smallHalfPt, false, false, '334155'),
            'left',
            90,
            50
        );
    }

    if (!empty($paper['instructions'])) {
        $body .= $wParagraph($wRun($labels['instructions'] . ':', $baseHalfPt, true, false, $accentHex), 'left', 90, 30);
        foreach ($paper['instructions'] as $idx => $inst) {
            $cleanInst = preg_replace('/^\d+[\.\)]\s*/', '', $inst);
            $body .= $wParagraph(
                $wRun(($idx + 1) . '. ' . $cleanInst, $smallHalfPt, false, true, '334155'),
                'left',
                0,
                25,
                '<w:ind w:left="260"/>'
            );
        }
        $body .= $wParagraph('', 'left', 0, 40, '<w:pBdr><w:bottom w:val="single" w:sz="6" w:space="4" w:color="CBD5E1"/></w:pBdr>');
    }

    $noBorders = '<w:tblBorders>'
        . '<w:top w:val="none"/><w:bottom w:val="none"/><w:left w:val="none"/>'
        . '<w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
        . '</w:tblBorders>';

    $optLabels = ($paper['settings']['language'] === 'hi')
        ? ['अ', 'ब', 'स', 'द', 'इ', 'फ']
        : ['a', 'b', 'c', 'd', 'e', 'f'];
    $romanLabels = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

    // 3. Question Type Groups (No forced "SECTION - A"!)
    foreach ($paper['groups'] as $grp) {
        $marksSummary = '';
        if ($paper['settings']['showGroupMarks']) {
            $marksSummary = $grp['custom_marks_label'] !== ''
                ? '[' . $grp['custom_marks_label'] . ']'
                : '[' . $grp['total_marks'] . ' ' . $labels['marks'] . ']';
        }

        $grpBorders = '<w:tblBorders>'
            . '<w:top w:val="none"/><w:left w:val="none"/><w:right w:val="none"/><w:insideH w:val="none"/><w:insideV w:val="none"/>'
            . '<w:bottom w:val="single" w:sz="8" w:space="0" w:color="' . $accentHex . '"/>'
            . '</w:tblBorders>';

        $body .= '<w:tbl><w:tblPr><w:tblW w:w="9890" w:type="dxa"/>' . $grpBorders . '</w:tblPr>'
            . '<w:tr>'
            . '<w:tc><w:tcPr><w:tcW w:w="7900" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="' . $headerShading . '"/></w:tcPr>'
            . $wParagraph($wRun($grp['title'], $baseHalfPt + 1, true, false, $accentHex), 'left', 70, 50)
            . '</w:tc>'
            . '<w:tc><w:tcPr><w:tcW w:w="1990" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="' . $headerShading . '"/></w:tcPr>'
            . $wParagraph($wRun($marksSummary, $smallHalfPt, true, false, $accentHex), 'right', 70, 50)
            . '</w:tc>'
            . '</w:tr></w:tbl>';

        if ($grp['instruction'] !== '') {
            $body .= $wParagraph($wRun($grp['instruction'], $smallHalfPt, false, true, '475569'), 'left', 35, 65);
        } else {
            $body .= '<w:p><w:pPr><w:spacing w:before="0" w:after="20"/></w:pPr></w:p>';
        }

        foreach ($grp['questions'] as $q) {
            $marksTxt = $paper['settings']['showMarks'] ? '[' . $q['marks'] . ']' : '';
            $qPrefix = ($paper['settings']['language'] === 'hi') ? $labels['q_prefix'] . $q['number'] . '. ' : 'Q' . $q['number'] . '. ';
            $qText = $qPrefix . $q['text'];

            if ($q['type'] === 'true_false') {
                $rightCellTxt = '[ ' . $labels['true_false'] . ' ]' . ($marksTxt !== '' ? '   ' . $marksTxt : '');
                $body .= '<w:tbl><w:tblPr><w:tblW w:w="9890" w:type="dxa"/>' . $noBorders . '</w:tblPr>'
                    . '<w:tr>'
                    . '<w:tc><w:tcPr><w:tcW w:w="7300" w:type="dxa"/></w:tcPr>'
                    . $wParagraph($wRun($qText, $baseHalfPt), 'left', 35, 50)
                    . '</w:tc>'
                    . '<w:tc><w:tcPr><w:tcW w:w="2590" w:type="dxa"/></w:tcPr>'
                    . $wParagraph($wRun($rightCellTxt, $smallHalfPt, true, false, '334155'), 'right', 35, 50)
                    . '</w:tc>'
                    . '</w:tr></w:tbl>';
            } else {
                $body .= '<w:tbl><w:tblPr><w:tblW w:w="9890" w:type="dxa"/>' . $noBorders . '</w:tblPr>'
                    . '<w:tr>'
                    . '<w:tc><w:tcPr><w:tcW w:w="8690" w:type="dxa"/></w:tcPr>'
                    . $wParagraph($wRun($qText, $baseHalfPt, $q['type'] === 'match'), 'left', 35, 35)
                    . '</w:tc>'
                    . '<w:tc><w:tcPr><w:tcW w:w="1200" w:type="dxa"/></w:tcPr>'
                    . $wParagraph($wRun($marksTxt, $smallHalfPt, true, false, '334155'), 'right', 35, 35)
                    . '</w:tc>'
                    . '</w:tr></w:tbl>';
            }
            $body .= '<w:p><w:pPr><w:spacing w:before="0" w:after="10" w:line="20" w:lineRule="exact"/></w:pPr></w:p>';

            // Embedded Question Image (if attached)
            if (!empty($q['image']['dataUrl'])) {
                $parsedImg = parseQuestionImageDataUrl($q['image']['dataUrl']);
                if ($parsedImg) {
                    $imgCounter++;
                    $relId = 'rIdImg' . $imgCounter;
                    $imgFilename = 'question_img_' . $imgCounter . '.' . $parsedImg['ext'];
                    $mediaFiles['word/media/' . $imgFilename] = $parsedImg['binary'];
                    $mediaTypesUsed[$parsedImg['ext']] = $parsedImg['mime'];
                    $mediaRels[] = '<Relationship Id="' . $relId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/image" Target="media/' . $imgFilename . '"/>';
                    $body .= buildDocxImageParagraph(
                        $relId,
                        $imgCounter,
                        $imgFilename,
                        $parsedImg['width'],
                        $parsedImg['height'],
                        $q['image']['size'] ?? 'medium',
                        $q['image']['caption'] ?? ''
                    );
                }
            }

            // MCQ options (single_line / two_line / vertical)
            if ($q['type'] === 'mcq' && !empty($q['options'])) {
                $opts = $q['options'];
                $layout = $q['optionLayout'] ?? 'two_line';
                $boxPrefix = !empty($q['showOptionBox']) ? '☐ ' : '';

                if ($layout === 'single_line') {
                    $colCount = min(4, max(1, count($opts)));
                    $colW = (int)floor(9400 / $colCount);
                    $body .= '<w:tbl><w:tblPr><w:tblW w:w="9400" w:type="dxa"/><w:tblInd w:w="420" w:type="dxa"/>' . $noBorders . '</w:tblPr><w:tr>';
                    foreach ($opts as $idx => $opt) {
                        $lbl = $boxPrefix . '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $opt;
                        $body .= '<w:tc><w:tcPr><w:tcW w:w="' . $colW . '" w:type="dxa"/></w:tcPr>'
                            . $wParagraph($wRun($lbl, $smallHalfPt), 'left', 10, 35) . '</w:tc>';
                    }
                    $body .= '</w:tr></w:tbl>';
                } elseif ($layout === 'vertical') {
                    foreach ($opts as $idx => $opt) {
                        $lbl = $boxPrefix . '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $opt;
                        $body .= $wParagraph($wRun($lbl, $smallHalfPt), 'left', 5, 25, '<w:ind w:left="420"/>');
                    }
                } else {
                    $body .= '<w:tbl><w:tblPr><w:tblW w:w="9400" w:type="dxa"/><w:tblInd w:w="420" w:type="dxa"/>' . $noBorders . '</w:tblPr>';
                    for ($i = 0; $i < count($opts); $i += 2) {
                        $lbl1 = $boxPrefix . '(' . ($optLabels[$i] ?? ($i + 1)) . ') ' . $opts[$i];
                        $lbl2 = isset($opts[$i + 1]) ? $boxPrefix . '(' . ($optLabels[$i + 1] ?? ($i + 2)) . ') ' . $opts[$i + 1] : '';
                        $body .= '<w:tr>'
                            . '<w:tc><w:tcPr><w:tcW w:w="4700" w:type="dxa"/></w:tcPr>'
                            . $wParagraph($wRun($lbl1, $smallHalfPt), 'left', 10, 35) . '</w:tc>'
                            . '<w:tc><w:tcPr><w:tcW w:w="4700" w:type="dxa"/></w:tcPr>'
                            . $wParagraph($wRun($lbl2, $smallHalfPt), 'left', 10, 35) . '</w:tc>'
                            . '</w:tr>';
                    }
                    $body .= '</w:tbl>';
                }
                // Prevent Word/LibreOffice from merging consecutive tables
                $body .= '<w:p><w:pPr><w:spacing w:before="0" w:after="20" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
            }

            // Match the Following table
            if ($q['type'] === 'match' && !empty($q['pairs'])) {
                $matchBorders = '<w:tblBorders>'
                    . '<w:top w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                    . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                    . '<w:left w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                    . '<w:right w:val="single" w:sz="4" w:space="0" w:color="94A3B8"/>'
                    . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
                    . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
                    . '</w:tblBorders>';
                $body .= '<w:tbl><w:tblPr><w:tblW w:w="9200" w:type="dxa"/><w:tblInd w:w="420" w:type="dxa"/>' . $matchBorders . '</w:tblPr>'
                    . '<w:tr>'
                    . '<w:tc><w:tcPr><w:tcW w:w="4600" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr>'
                    . $wParagraph($wRun($labels['col_a'], $smallHalfPt, true), 'left', 25, 25) . '</w:tc>'
                    . '<w:tc><w:tcPr><w:tcW w:w="4600" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/></w:tcPr>'
                    . $wParagraph($wRun($labels['col_b'], $smallHalfPt, true), 'left', 25, 25) . '</w:tc>'
                    . '</w:tr>';
                foreach ($q['pairs'] as $idx => $pair) {
                    $rPrefix = ($romanLabels[$idx] ?? ($idx + 1)) . '. ';
                    $aPrefix = '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ';
                    $body .= '<w:tr>'
                        . '<w:tc><w:tcPr><w:tcW w:w="4600" w:type="dxa"/></w:tcPr>'
                        . $wParagraph($wRun($rPrefix . $pair['left'], $smallHalfPt), 'left', 20, 20) . '</w:tc>'
                        . '<w:tc><w:tcPr><w:tcW w:w="4600" w:type="dxa"/></w:tcPr>'
                        . $wParagraph($wRun($aPrefix . $pair['right'], $smallHalfPt), 'left', 20, 20) . '</w:tc>'
                        . '</w:tr>';
                }
                $body .= '</w:tbl>';
                $body .= '<w:p><w:pPr><w:spacing w:before="0" w:after="20" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
            }

            if ($q['type'] === 'long' && !empty($q['orQuestion'])) {
                $body .= $wParagraph($wRun('— ' . $labels['or'] . ' —', $smallHalfPt, true, false, '475569'), 'center', 15, 15);
                $body .= $wParagraph($wRun($q['orQuestion'], $baseHalfPt), 'left', 10, 50, '<w:ind w:left="420"/>');
            }

            // Unseen Passage reading box & sub-questions
            if ($q['type'] === 'unseen_passage') {
                if (!empty($q['passage'])) {
                    $passageBorders = '<w:tblBorders>'
                        . '<w:top w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
                        . '<w:bottom w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
                        . '<w:left w:val="single" w:sz="12" w:space="0" w:color="' . $accentHex . '"/>'
                        . '<w:right w:val="single" w:sz="4" w:space="0" w:color="CBD5E1"/>'
                        . '</w:tblBorders>';
                    $paraLines = preg_split('/\r\n|\r|\n/', $q['passage']);
                    $passageInner = '';
                    foreach ($paraLines as $pLine) {
                        $pTrim = trim($pLine);
                        if ($pTrim === '') {
                            $passageInner .= '<w:p><w:pPr><w:spacing w:before="0" w:after="40"/></w:pPr></w:p>';
                        } else {
                            $passageInner .= $wParagraph($wRun($pTrim, $baseHalfPt), 'left', 25, 35);
                        }
                    }
                    if ($passageInner === '') {
                        $passageInner = $wParagraph($wRun($q['passage'], $baseHalfPt), 'left', 25, 35);
                    }
                    $body .= '<w:tbl><w:tblPr><w:tblW w:w="9400" w:type="dxa"/><w:tblInd w:w="420" w:type="dxa"/>' . $passageBorders . '</w:tblPr>'
                        . '<w:tr><w:tc><w:tcPr><w:tcW w:w="9400" w:type="dxa"/><w:shd w:val="clear" w:color="auto" w:fill="F8FAFC"/>'
                        . '<w:tcMar><w:top w:w="100" w:type="dxa"/><w:bottom w:w="100" w:type="dxa"/><w:left w:w="140" w:type="dxa"/><w:right w:w="140" w:type="dxa"/></w:tcMar>'
                        . '</w:tcPr>' . $passageInner . '</w:tc></w:tr></w:tbl>';
                    $body .= '<w:p><w:pPr><w:spacing w:before="0" w:after="30" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
                }
                if (!empty($q['subQuestions'])) {
                    foreach ($q['subQuestions'] as $sqIdx => $sq) {
                        $sqPrefix = '(' . ($romanLabels[$sqIdx] ?? ($sqIdx + 1)) . ') ';
                        $sqMarksTxt = ($paper['settings']['showMarks'] && !empty($sq['marks'])) ? '[' . $sq['marks'] . ']' : '';
                        $body .= '<w:tbl><w:tblPr><w:tblW w:w="9400" w:type="dxa"/><w:tblInd w:w="420" w:type="dxa"/>' . $noBorders . '</w:tblPr>'
                            . '<w:tr>'
                            . '<w:tc><w:tcPr><w:tcW w:w="8200" w:type="dxa"/></w:tcPr>'
                            . $wParagraph($wRun($sqPrefix . $sq['text'], $baseHalfPt), 'left', 15, 25) . '</w:tc>'
                            . '<w:tc><w:tcPr><w:tcW w:w="1200" w:type="dxa"/></w:tcPr>'
                            . $wParagraph($wRun($sqMarksTxt, $smallHalfPt, true, false, '334155'), 'right', 15, 25) . '</w:tc>'
                            . '</w:tr></w:tbl>';
                    }
                    $body .= '<w:p><w:pPr><w:spacing w:before="0" w:after="20" w:line="40" w:lineRule="exact"/></w:pPr></w:p>';
                }
            }
        }
    }

    $body .= $wParagraph($wRun($labels['end_paper'], $smallHalfPt, true, true, '475569'), 'center', 160, 30);

    $pageBorderXml = ($tpl === 'boxed')
        ? '<w:pgBorders w:offsetFrom="page">'
            . '<w:top w:val="single" w:sz="12" w:space="24" w:color="1E293B"/>'
            . '<w:left w:val="single" w:sz="12" w:space="24" w:color="1E293B"/>'
            . '<w:bottom w:val="single" w:sz="12" w:space="24" w:color="1E293B"/>'
            . '<w:right w:val="single" w:sz="12" w:space="24" w:color="1E293B"/>'
            . '</w:pgBorders>'
        : '';

    $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"'
        . ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"'
        . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing">'
        . '<w:body>' . $body
        . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1008" w:right="1008" w:bottom="1008" w:left="1008" w:header="720" w:footer="720" w:gutter="0"/>'
        . $pageBorderXml
        . '</w:sectPr>'
        . '</w:body></w:document>';

    $imgDefaults = '';
    foreach ($mediaTypesUsed as $ext => $mime) {
        $imgDefaults .= '<Default Extension="' . qpXmlEscape($ext) . '" ContentType="' . qpXmlEscape($mime) . '"/>';
    }

    $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
        . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
        . '<Default Extension="xml" ContentType="application/xml"/>'
        . $imgDefaults
        . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
        . '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
        . '</Types>';

    $relsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
        . '</Relationships>';

    $docRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
        . implode('', $mediaRels)
        . '</Relationships>';

    $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
        . '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
        . '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
        . '</w:styles>';

    $archiveFiles = array_merge([
        '[Content_Types].xml' => $contentTypesXml,
        '_rels/.rels' => $relsXml,
        'word/_rels/document.xml.rels' => $docRelsXml,
        'word/styles.xml' => $stylesXml,
        'word/document.xml' => $documentXml
    ], $mediaFiles);

    return buildMinimalZipArchive($archiveFiles);
}

/**
 * Minimal Pure-PHP Vector PDF Generator for A4 Question Papers (fallback / offline PDF).
 * Never injects browser timestamps or website URLs.
 */
class SimpleQuestionPaperPdf {
    private $pages = [];
    private $currentPage = '';
    private $y = 0.0;
    private $pageWidth = 595.28;
    private $pageHeight = 841.89;
    private $margin = 42.0;
    private $images = [];
    private $boxed = false;

    public function __construct($boxed = false) {
        $this->boxed = (bool)$boxed;
        $this->addPage();
    }

    public function addPage() {
        if ($this->currentPage !== '') {
            $this->pages[] = $this->currentPage;
        }
        $this->currentPage = '';
        if ($this->boxed) {
            $this->drawRect(24, 24, $this->pageWidth - 48, $this->pageHeight - 48, null, [0.12, 0.16, 0.23], 1.0);
        }
        $this->y = $this->pageHeight - $this->margin;
    }

    public function getY() {
        return $this->y;
    }

    public function setY($y) {
        $this->y = $y;
    }

    public function getContentWidth() {
        return $this->pageWidth - 2 * $this->margin;
    }

    public function getMargin() {
        return $this->margin;
    }

    public function ensureSpace($neededHeight) {
        if ($this->y - $neededHeight < $this->margin + 18) {
            $this->addPage();
            return true;
        }
        return false;
    }

    private function toWinAnsi($text) {
        $map = [
            '—' => '--', '–' => '-', '’' => "'", '‘' => "'",
            '“' => '"', '”' => '"', '•' => '*', '₹' => 'Rs. ',
            '×' => 'x', '÷' => '/', '✓' => '[v]', '✔' => '[v]',
            '≤' => '<=', '≥' => '>=', '≠' => '!=', '°' => ' deg',
            '…' => '...', "\u{00A0}" => ' '
        ];
        $text = strtr((string)$text, $map);
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
            if ($conv !== false) {
                return $conv;
            }
        }
        return preg_replace('/[^\x20-\x7E]/', '?', $text);
    }

    private function pdfEscape($text) {
        $ansi = $this->toWinAnsi($text);
        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', '', ' '], $ansi);
    }

    public function estimateTextWidth($text, $fontSize, $bold = false) {
        $ansi = $this->toWinAnsi($text);
        $len = strlen($ansi);
        $factor = $bold ? 0.52 : 0.48;
        $narrowCount = preg_match_all('/[ijlItfr.,:;\'\"!|\s\(\)\[\]]/', $ansi);
        $wideCount = preg_match_all('/[MWmGOQDU@%]/', $ansi);
        $normalCount = max(0, $len - $narrowCount - $wideCount);
        return ($narrowCount * 0.28 + $normalCount * $factor + $wideCount * 0.72) * $fontSize;
    }

    public function wrapLines($text, $fontSize, $maxWidth, $bold = false) {
        $words = preg_split('/\s+/', trim((string)$text));
        if (empty($words) || ($words[0] === '' && count($words) === 1)) {
            return [''];
        }
        $lines = [];
        $current = '';
        foreach ($words as $word) {
            $candidate = ($current === '') ? $word : ($current . ' ' . $word);
            if ($this->estimateTextWidth($candidate, $fontSize, $bold) <= $maxWidth || $current === '') {
                $current = $candidate;
            } else {
                $lines[] = $current;
                $current = $word;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        return $lines;
    }

    public function drawText($x, $y, $text, $font = 'F1', $size = 11, $rgb = [0.06, 0.09, 0.16]) {
        $escaped = $this->pdfEscape($text);
        $this->currentPage .= sprintf(
            "BT /%s %.2F Tf %.3F %.3F %.3F rg %.2F %.2F Td (%s) Tj ET\n",
            $font,
            $size,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x,
            $y,
            $escaped
        );
    }

    public function drawCenteredText($y, $text, $font = 'F1', $size = 11, $rgb = [0.06, 0.09, 0.16]) {
        $bold = in_array($font, ['F2', 'F4'], true);
        $w = $this->estimateTextWidth($text, $size, $bold);
        $x = max($this->margin, ($this->pageWidth - $w) / 2);
        $this->drawText($x, $y, $text, $font, $size, $rgb);
    }

    public function drawRightText($rightX, $y, $text, $font = 'F1', $size = 11, $rgb = [0.2, 0.25, 0.33]) {
        $bold = in_array($font, ['F2', 'F4'], true);
        $w = $this->estimateTextWidth($text, $size, $bold);
        $this->drawText($rightX - $w, $y, $text, $font, $size, $rgb);
    }

    public function drawLine($x1, $y1, $x2, $y2, $width = 0.75, $rgb = [0.2, 0.25, 0.33]) {
        $this->currentPage .= sprintf(
            "q %.2F w %.3F %.3F %.3F RG %.2F %.2F m %.2F %.2F l S Q\n",
            $width,
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $x1,
            $y1,
            $x2,
            $y2
        );
    }

    public function drawRect($x, $y, $w, $h, $fillRgb = null, $strokeRgb = null, $lineWidth = 0.5) {
        if ($fillRgb !== null) {
            $this->currentPage .= sprintf(
                "q %.3F %.3F %.3F rg %.2F %.2F %.2F %.2F re f Q\n",
                $fillRgb[0],
                $fillRgb[1],
                $fillRgb[2],
                $x,
                $y,
                $w,
                $h
            );
        }
        if ($strokeRgb !== null) {
            $this->currentPage .= sprintf(
                "q %.2F w %.3F %.3F %.3F RG %.2F %.2F %.2F %.2F re S Q\n",
                $lineWidth,
                $strokeRgb[0],
                $strokeRgb[1],
                $strokeRgb[2],
                $x,
                $y,
                $w,
                $h
            );
        }
    }

    public function drawJpegImage($binary, $pxW, $pxH, $x, $maxW, $sizePreset = 'medium') {
        $targetW = ($sizePreset === 'small') ? 130.0 : (($sizePreset === 'large') ? min($maxW, 340.0) : min($maxW, 220.0));
        $targetH = $targetW * ($pxH / max(1, $pxW));
        if ($targetH > 220.0) {
            $targetW = $targetW * (220.0 / $targetH);
            $targetH = 220.0;
        }
        $this->ensureSpace($targetH + 10);
        $imgIndex = count($this->images) + 1;
        $name = 'Im' . $imgIndex;
        $this->images[$name] = ['data' => $binary, 'w' => $pxW, 'h' => $pxH];
        $drawY = $this->y - $targetH;
        $this->currentPage .= sprintf("q %.2F 0 0 %.2F %.2F %.2F cm /%s Do Q\n", $targetW, $targetH, $x, $drawY, $name);
        $this->y = $drawY - 8;
    }

    public function renderDocument() {
        if ($this->currentPage !== '') {
            $this->pages[] = $this->currentPage;
        }
        $totalPages = count($this->pages);
        for ($i = 0; $i < $totalPages; $i++) {
            $label = 'Page ' . ($i + 1) . ' of ' . $totalPages;
            $w = $this->estimateTextWidth($label, 8.5, false);
            $x = ($this->pageWidth - $w) / 2;
            $escaped = $this->pdfEscape($label);
            $this->pages[$i] .= sprintf(
                "BT /F1 8.50 Tf 0.45 0.50 0.58 rg %.2F 28.00 Td (%s) Tj ET\n",
                $x,
                $escaped
            );
        }

        $objects = [];
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Roman /Encoding /WinAnsiEncoding >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold /Encoding /WinAnsiEncoding >>";
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic /Encoding /WinAnsiEncoding >>";
        $objects[6] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>";
        $objects[7] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>";

        $nextId = 8;
        $xObjectRefs = [];
        foreach ($this->images as $name => $img) {
            $imgId = $nextId++;
            $len = strlen($img['data']);
            $objects[$imgId] = sprintf(
                "<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream",
                $img['w'],
                $img['h'],
                $len,
                $img['data']
            );
            $xObjectRefs[] = "/$name $imgId 0 R";
        }
        $xObjDict = empty($xObjectRefs) ? '' : (' /XObject << ' . implode(' ', $xObjectRefs) . ' >>');

        $pageRefs = [];
        foreach ($this->pages as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $pageRefs[] = "$pageId 0 R";
            $objects[$pageId] = sprintf(
                "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R /F5 7 0 R >>%s >> /Contents %d 0 R >>",
                $this->pageWidth,
                $this->pageHeight,
                $xObjDict,
                $contentId
            );
            $len = strlen($stream);
            $objects[$contentId] = "<< /Length $len >>\nstream\n" . $stream . "endstream";
        }

        $objects[2] = "<< /Type /Pages /Kids [ " . implode(' ', $pageRefs) . " ] /Count " . count($pageRefs) . " >>";
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "$id 0 obj\n$obj\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R >>\nstartxref\n$xrefPos\n%%EOF";

        return $pdf;
    }
}

/**
 * Generate a clean A4 vector PDF from arranged paper data.
 */
function buildQuestionPaperPdf(array $paper) {
    $tpl = $paper['settings']['template'];
    $labels = $paper['labels'];
    $pdf = new SimpleQuestionPaperPdf($tpl === 'boxed');
    $m = $pdf->getMargin();
    $w = $pdf->getContentWidth();
    $rightX = $m + $w;

    $isSans = ($tpl === 'modern' || $tpl === 'primary');
    $fReg = $isSans ? 'F5' : 'F1';
    $fBold = $isSans ? 'F4' : 'F2';
    $fItal = 'F3';

    $fontScale = $paper['settings']['fontSize'];
    $baseSize = ($fontScale === 'compact' || $tpl === 'compact') ? 9.8 : (($fontScale === 'large' || $tpl === 'primary') ? 11.8 : 10.8);
    $lineHeight = $baseSize + ($tpl === 'compact' ? 3.5 : 4.2);

    // 1. Header (Page 1 only)
    if ($tpl === 'modern') {
        $pdf->drawText($m, $pdf->getY(), strtoupper($paper['schoolName']), $fBold, 16.0, [0.21, 0.19, 0.64]);
    } else {
        $pdf->drawCenteredText($pdf->getY(), strtoupper($paper['schoolName']), $fBold, 16.0);
    }
    $pdf->setY($pdf->getY() - 16);

    if ($paper['schoolSubtitle'] !== '') {
        if ($tpl === 'modern') {
            $pdf->drawText($m, $pdf->getY(), $paper['schoolSubtitle'], $fReg, 9.5, [0.3, 0.35, 0.42]);
        } else {
            $pdf->drawCenteredText($pdf->getY(), $paper['schoolSubtitle'], $fReg, 9.5, [0.3, 0.35, 0.42]);
        }
        $pdf->setY($pdf->getY() - 13);
    }

    if ($tpl === 'modern') {
        $pdf->drawText($m, $pdf->getY(), $paper['examTitle'], $fBold, 12.2);
    } else {
        $pdf->drawCenteredText($pdf->getY(), $paper['examTitle'], $fBold, 12.2);
    }
    $pdf->setY($pdf->getY() - 11);

    $pdf->drawLine($m, $pdf->getY(), $rightX, $pdf->getY(), 1.0, [0.12, 0.16, 0.23]);
    $pdf->setY($pdf->getY() - 13);

    if ($paper['classGrade'] !== '' || $paper['subject'] !== '' || $paper['examDate'] !== '') {
        if ($paper['classGrade'] !== '') {
            $pdf->drawText($m, $pdf->getY(), $labels['class'] . ': ' . $paper['classGrade'], $fBold, $baseSize - 0.5);
        }
        if ($paper['subject'] !== '') {
            $pdf->drawCenteredText($pdf->getY(), $labels['subject'] . ': ' . $paper['subject'], $fBold, $baseSize - 0.5);
        }
        if ($paper['examDate'] !== '') {
            $pdf->drawRightText($rightX, $pdf->getY(), $labels['date'] . ': ' . $paper['examDate'], $fBold, $baseSize - 0.5);
        }
        $pdf->setY($pdf->getY() - 13);
    }

    if ($paper['timeAllowed'] !== '') {
        $pdf->drawText($m, $pdf->getY(), $labels['time'] . ': ' . $paper['timeAllowed'], $fBold, $baseSize - 0.5);
    }
    $pdf->drawRightText($rightX, $pdf->getY(), $labels['max_marks'] . ': ' . $paper['maxMarks'], $fBold, $baseSize - 0.5);
    $pdf->setY($pdf->getY() - 8);

    $pdf->drawLine($m, $pdf->getY(), $rightX, $pdf->getY(), 1.0, [0.12, 0.16, 0.23]);
    $pdf->setY($pdf->getY() - 14);

    if ($paper['settings']['showStudentInfo']) {
        $pdf->drawText($m, $pdf->getY(), $labels['student_name'] . ': ___________________________________', $fReg, $baseSize - 0.5);
        $pdf->drawRightText($rightX, $pdf->getY(), $labels['roll_no'] . ': ______________', $fReg, $baseSize - 0.5);
        $pdf->setY($pdf->getY() - 15);
    }

    // 2. Instructions
    if (!empty($paper['instructions'])) {
        $pdf->drawText($m, $pdf->getY(), $labels['instructions'] . ':', $fBold, $baseSize);
        $pdf->setY($pdf->getY() - 12);
        foreach ($paper['instructions'] as $idx => $inst) {
            $cleanInst = preg_replace('/^\d+[\.\)]\s*/', '', $inst);
            $lines = $pdf->wrapLines(($idx + 1) . '. ' . $cleanInst, $baseSize - 0.8, $w - 14);
            foreach ($lines as $l) {
                $pdf->ensureSpace($lineHeight);
                $pdf->drawText($m + 10, $pdf->getY(), $l, $fItal, $baseSize - 0.8, [0.22, 0.27, 0.35]);
                $pdf->setY($pdf->getY() - ($lineHeight - 1.5));
            }
        }
        $pdf->setY($pdf->getY() - 3);
        $pdf->drawLine($m, $pdf->getY(), $rightX, $pdf->getY(), 0.5, [0.78, 0.82, 0.88]);
        $pdf->setY($pdf->getY() - 13);
    }

    $optLabels = ['a', 'b', 'c', 'd', 'e', 'f'];
    $romanLabels = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

    // 3. Groups & Questions (No forced SECTION - A)
    foreach ($paper['groups'] as $grp) {
        $pdf->ensureSpace(44);

        $barY = $pdf->getY() - 4;
        $barFill = ($tpl === 'modern') ? [0.93, 0.95, 1.0] : (($tpl === 'primary') ? [0.94, 0.99, 0.98] : [0.94, 0.96, 0.98]);
        $pdf->drawRect($m, $barY, $w, 18, $barFill, null);
        $pdf->drawLine($m, $barY, $rightX, $barY, 0.75, [0.25, 0.32, 0.42]);

        $pdf->drawText($m + 6, $barY + 5, $grp['title'], $fBold, $baseSize + 0.3);
        if ($paper['settings']['showGroupMarks']) {
            $marksLabel = $grp['custom_marks_label'] !== ''
                ? '[' . $grp['custom_marks_label'] . ']'
                : '[' . $grp['total_marks'] . ' ' . $labels['marks'] . ']';
            $pdf->drawRightText($rightX - 6, $barY + 5, $marksLabel, $fBold, $baseSize - 0.5);
        }
        $pdf->setY($barY - 13);

        if ($grp['instruction'] !== '') {
            $instLines = $pdf->wrapLines($grp['instruction'], $baseSize - 0.8, $w);
            foreach ($instLines as $il) {
                $pdf->ensureSpace($lineHeight);
                $pdf->drawText($m, $pdf->getY(), $il, $fItal, $baseSize - 0.8, [0.3, 0.36, 0.45]);
                $pdf->setY($pdf->getY() - ($lineHeight - 1.5));
            }
            $pdf->setY($pdf->getY() - 2);
        }

        foreach ($grp['questions'] as $q) {
            $marksTxt = $paper['settings']['showMarks'] ? '[' . $q['marks'] . ']' : '';
            $qPrefix = 'Q' . $q['number'] . '. ';
            $reservedRight = ($q['type'] === 'true_false') ? 115.0 : 42.0;
            $qLines = $pdf->wrapLines($qPrefix . $q['text'], $baseSize, $w - $reservedRight);

            $needed = count($qLines) * $lineHeight + 8;
            if ($q['type'] === 'mcq' && !empty($q['options'])) {
                $layout = $q['optionLayout'] ?? 'two_line';
                $rows = ($layout === 'single_line') ? 1 : (($layout === 'vertical') ? count($q['options']) : ceil(count($q['options']) / 2));
                $needed += $rows * $lineHeight;
            } elseif ($q['type'] === 'match' && !empty($q['pairs'])) {
                $needed += (count($q['pairs']) + 1) * 18 + 8;
            }
            $pdf->ensureSpace($needed);

            $firstLineY = $pdf->getY();
            foreach ($qLines as $li => $line) {
                $pdf->drawText($m + ($li === 0 ? 0 : 18), $pdf->getY(), $line, $q['type'] === 'match' ? $fBold : $fReg, $baseSize);
                if ($li === 0) {
                    if ($q['type'] === 'true_false') {
                        $tfLabel = '[ ' . $labels['true_false'] . ' ]' . ($marksTxt !== '' ? '   ' . $marksTxt : '');
                        $pdf->drawRightText($rightX, $firstLineY, $tfLabel, $fBold, $baseSize - 0.8, [0.22, 0.27, 0.35]);
                    } elseif ($marksTxt !== '') {
                        $pdf->drawRightText($rightX, $firstLineY, $marksTxt, $fBold, $baseSize - 0.8, [0.22, 0.27, 0.35]);
                    }
                }
                $pdf->setY($pdf->getY() - $lineHeight);
            }

            if (!empty($q['image']['dataUrl'])) {
                $parsedImg = parseQuestionImageDataUrl($q['image']['dataUrl']);
                if ($parsedImg && $parsedImg['ext'] === 'jpg') {
                    $pdf->drawJpegImage($parsedImg['binary'], $parsedImg['width'], $parsedImg['height'], $m + 20, $w - 40, $q['image']['size'] ?? 'medium');
                }
            }

            if ($q['type'] === 'mcq' && !empty($q['options'])) {
                $opts = $q['options'];
                $layout = $q['optionLayout'] ?? 'two_line';
                $hasBox = !empty($q['showOptionBox']);
                $boxOffset = $hasBox ? 11.0 : 0.0;

                if ($layout === 'single_line') {
                    $pdf->ensureSpace($lineHeight);
                    $colW = ($w - 24) / max(1, count($opts));
                    foreach ($opts as $idx => $opt) {
                        $optX = $m + 20 + ($idx * $colW);
                        if ($hasBox) {
                            $pdf->drawRect($optX, $pdf->getY() - 0.5, 7.5, 7.5, null, [0.22, 0.27, 0.35], 0.8);
                        }
                        $txt = '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $opt;
                        $pdf->drawText($optX + $boxOffset, $pdf->getY(), $txt, $fReg, $baseSize - 0.7);
                    }
                    $pdf->setY($pdf->getY() - ($lineHeight - 1));
                } elseif ($layout === 'vertical') {
                    foreach ($opts as $idx => $opt) {
                        $pdf->ensureSpace($lineHeight);
                        if ($hasBox) {
                            $pdf->drawRect($m + 20, $pdf->getY() - 0.5, 7.5, 7.5, null, [0.22, 0.27, 0.35], 0.8);
                        }
                        $txt = '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $opt;
                        $pdf->drawText($m + 20 + $boxOffset, $pdf->getY(), $txt, $fReg, $baseSize - 0.5);
                        $pdf->setY($pdf->getY() - ($lineHeight - 1.5));
                    }
                } else {
                    $colWidth = ($w - 28) / 2;
                    for ($i = 0; $i < count($opts); $i += 2) {
                        $pdf->ensureSpace($lineHeight);
                        $opt1 = '(' . ($optLabels[$i] ?? ($i + 1)) . ') ' . $opts[$i];
                        $opt2 = isset($opts[$i + 1]) ? '(' . ($optLabels[$i + 1] ?? ($i + 2)) . ') ' . $opts[$i + 1] : '';
                        if ($hasBox) {
                            $pdf->drawRect($m + 20, $pdf->getY() - 0.5, 7.5, 7.5, null, [0.22, 0.27, 0.35], 0.8);
                        }
                        $pdf->drawText($m + 20 + $boxOffset, $pdf->getY(), $opt1, $fReg, $baseSize - 0.5);
                        if ($opt2 !== '') {
                            if ($hasBox) {
                                $pdf->drawRect($m + 20 + $colWidth, $pdf->getY() - 0.5, 7.5, 7.5, null, [0.22, 0.27, 0.35], 0.8);
                            }
                            $pdf->drawText($m + 20 + $colWidth + $boxOffset, $pdf->getY(), $opt2, $fReg, $baseSize - 0.5);
                        }
                        $pdf->setY($pdf->getY() - ($lineHeight - 1));
                    }
                }
            }

            if ($q['type'] === 'match' && !empty($q['pairs'])) {
                $tblX = $m + 18;
                $tblW = $w - 36;
                $colW = $tblW / 2;
                $rowH = 18;

                $pdf->ensureSpace($rowH * (count($q['pairs']) + 1) + 6);
                $headerY = $pdf->getY() - 12;
                $pdf->drawRect($tblX, $headerY, $tblW, $rowH, [0.96, 0.97, 0.98], [0.55, 0.62, 0.7]);
                $pdf->drawLine($tblX + $colW, $headerY, $tblX + $colW, $headerY + $rowH, 0.5, [0.55, 0.62, 0.7]);
                $pdf->drawText($tblX + 6, $headerY + 5, $labels['col_a'], $fBold, $baseSize - 0.8);
                $pdf->drawText($tblX + $colW + 6, $headerY + 5, $labels['col_b'], $fBold, $baseSize - 0.8);
                $pdf->setY($headerY);

                foreach ($q['pairs'] as $idx => $pair) {
                    $rowY = $pdf->getY() - $rowH;
                    $pdf->drawRect($tblX, $rowY, $tblW, $rowH, null, [0.7, 0.75, 0.82]);
                    $pdf->drawLine($tblX + $colW, $rowY, $tblX + $colW, $rowY + $rowH, 0.5, [0.7, 0.75, 0.82]);
                    $lTxt = ($romanLabels[$idx] ?? ($idx + 1)) . '. ' . $pair['left'];
                    $rTxt = '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $pair['right'];
                    $pdf->drawText($tblX + 6, $rowY + 5, $lTxt, $fReg, $baseSize - 0.8);
                    $pdf->drawText($tblX + $colW + 6, $rowY + 5, $rTxt, $fReg, $baseSize - 0.8);
                    $pdf->setY($rowY);
                }
                $pdf->setY($pdf->getY() - 8);
            }

            if ($q['type'] === 'long' && !empty($q['orQuestion'])) {
                $pdf->ensureSpace($lineHeight * 2);
                $pdf->drawCenteredText($pdf->getY(), '-- ' . $labels['or'] . ' --', $fBold, $baseSize - 0.8, [0.3, 0.36, 0.45]);
                $pdf->setY($pdf->getY() - ($lineHeight - 1));
                $orLines = $pdf->wrapLines($q['orQuestion'], $baseSize, $w - 42);
                foreach ($orLines as $ol) {
                    $pdf->ensureSpace($lineHeight);
                    $pdf->drawText($m + 18, $pdf->getY(), $ol, $fReg, $baseSize);
                    $pdf->setY($pdf->getY() - $lineHeight);
                }
            }

            if ($q['type'] === 'unseen_passage') {
                if (!empty($q['passage'])) {
                    $boxX = $m + 18;
                    $boxW = $w - 22;
                    $pFontSize = $baseSize - 0.3;
                    $pLineH = $lineHeight - 0.5;
                    $wrappedPassage = [];
                    foreach (preg_split('/\r\n|\r|\n/', $q['passage']) as $para) {
                        $paraTrim = trim($para);
                        if ($paraTrim === '') {
                            $wrappedPassage[] = '';
                        } else {
                            foreach ($pdf->wrapLines($paraTrim, $pFontSize, $boxW - 16) as $wl) {
                                $wrappedPassage[] = $wl;
                            }
                        }
                    }
                    $boxHeight = count($wrappedPassage) * $pLineH + 12;
                    if ($boxHeight <= 420) {
                        $pdf->ensureSpace($boxHeight + 8);
                        $boxBottomY = $pdf->getY() - $boxHeight + 6;
                        $pdf->drawRect($boxX, $boxBottomY, $boxW, $boxHeight, [0.97, 0.98, 0.99], [0.78, 0.82, 0.88]);
                        $pdf->setY($pdf->getY() - 6);
                        foreach ($wrappedPassage as $pl) {
                            if ($pl !== '') {
                                $pdf->drawText($boxX + 8, $pdf->getY(), $pl, $fReg, $pFontSize, [0.12, 0.16, 0.23]);
                            }
                            $pdf->setY($pdf->getY() - $pLineH);
                        }
                        $pdf->setY($boxBottomY - 8);
                    } else {
                        foreach ($wrappedPassage as $pl) {
                            $pdf->ensureSpace($pLineH);
                            if ($pl !== '') {
                                $pdf->drawText($boxX + 6, $pdf->getY(), $pl, $fReg, $pFontSize, [0.12, 0.16, 0.23]);
                            }
                            $pdf->setY($pdf->getY() - $pLineH);
                        }
                        $pdf->setY($pdf->getY() - 6);
                    }
                }

                if (!empty($q['subQuestions'])) {
                    foreach ($q['subQuestions'] as $sqIdx => $sq) {
                        $sqPrefix = '(' . ($romanLabels[$sqIdx] ?? ($sqIdx + 1)) . ') ';
                        $sqLines = $pdf->wrapLines($sqPrefix . $sq['text'], $baseSize, $w - 64);
                        $pdf->ensureSpace(count($sqLines) * $lineHeight + 4);
                        $sqFirstY = $pdf->getY();
                        foreach ($sqLines as $li => $sl) {
                            $pdf->drawText($m + ($li === 0 ? 18 : 34), $pdf->getY(), $sl, $fReg, $baseSize);
                            if ($li === 0 && $paper['settings']['showMarks'] && !empty($sq['marks'])) {
                                $pdf->drawRightText($rightX, $sqFirstY, '[' . $sq['marks'] . ']', $fBold, $baseSize - 0.8, [0.22, 0.27, 0.35]);
                            }
                            $pdf->setY($pdf->getY() - $lineHeight);
                        }
                    }
                }
            }

            $pdf->setY($pdf->getY() - 3);
        }

        $pdf->setY($pdf->getY() - 5);
    }

    $pdf->ensureSpace(24);
    $pdf->setY($pdf->getY() - 6);
    $pdf->drawCenteredText($pdf->getY(), $labels['end_paper'], $fItal, $baseSize - 0.5, [0.35, 0.4, 0.48]);

    return $pdf->renderDocument();
}

/**
 * Build a standalone printable HTML document from arranged paper data.
 * Uses @page { margin: 0 } + table header/footer spacers so browser print
 * NEVER adds date/time/URL headers or footers and NEVER overlaps title on page 2+.
 */
function buildQuestionPaperHtml(array $paper) {
    $esc = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    $tpl = $paper['settings']['template'];
    $labels = $paper['labels'];
    $isHi = $paper['settings']['language'] === 'hi';

    $fontPx = ($paper['settings']['fontSize'] === 'compact' || $tpl === 'compact') ? '13px'
        : (($paper['settings']['fontSize'] === 'large' || $tpl === 'primary') ? '16px' : '14.5px');

    $fontFamily = ($tpl === 'modern' || $tpl === 'primary')
        ? '"Noto Sans Devanagari", "FreeSans", "Segoe UI", system-ui, sans-serif'
        : '"Noto Serif Devanagari", Georgia, "FreeSerif", "Times New Roman", serif';

    $optLabels = $isHi ? ['अ', 'ब', 'स', 'द', 'इ', 'फ'] : ['a', 'b', 'c', 'd', 'e', 'f'];
    $romanLabels = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

    ob_start();
    ?>
<!DOCTYPE html>
<html lang="<?= $isHi ? 'hi' : 'en' ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $esc($paper['examTitle']) ?> - <?= $esc($paper['schoolName']) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&family=Noto+Serif+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
<style>
    @page { size: A4; margin: 0; }
    * { box-sizing: border-box; }
    body {
        font-family: <?= $fontFamily ?>;
        color: #0f172a;
        background: #f1f5f9;
        margin: 0;
        padding: 24px 12px;
        font-size: <?= $fontPx ?>;
        line-height: 1.5;
    }
    .sheet {
        max-width: 210mm;
        margin: 0 auto;
        background: #fff;
        padding: 15mm 15mm;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
    }
    .print-layout-table { width: 100%; border-collapse: collapse; }
    .print-spacer-top, .print-spacer-bottom { display: none; }
    .tpl-boxed .sheet-inner { border: 1.5px solid #1e293b; padding: 14px 16px; }
    .header { text-align: <?= $tpl === 'modern' ? 'left' : 'center' ?>; margin-bottom: 10px; <?= $tpl === 'modern' ? 'border-left: 4px solid #3730a3; padding-left: 12px;' : ($tpl === 'primary' ? 'background: #f0fdfa; border: 1px solid #99f6e4; border-radius: 10px; padding: 10px 14px;' : '') ?> }
    .school-name { font-size: 1.48em; font-weight: bold; <?= $isHi ? '' : 'text-transform: uppercase;' ?> letter-spacing: 0.4px; margin: 0; color: <?= $tpl === 'modern' ? '#312e81' : ($tpl === 'primary' ? '#0f766e' : '#0f172a') ?>; }
    .school-sub { font-size: 0.88em; color: #475569; margin: 2px 0 4px; }
    .exam-title { font-size: 1.15em; font-weight: bold; margin: 4px 0 0; }
    .meta-box {
        <?= $tpl === 'boxed' ? 'border: 1px solid #334155; padding: 6px 10px;' : 'border-top: 2px solid #0f172a; border-bottom: 2px solid #0f172a; padding: 6px 0;' ?>
        margin: 10px 0 12px; font-weight: bold; font-size: 0.92em;
    }
    .meta-row { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .student-bar { display: flex; justify-content: space-between; margin: 10px 0; font-size: 0.92em; color: #334155; }
    .instructions { border-bottom: 1px solid #cbd5e1; padding-bottom: 8px; margin-bottom: 14px; }
    .instructions h4 { margin: 0 0 4px; font-size: 0.96em; }
    .instructions ol { margin: 0; padding-left: 20px; font-size: 0.9em; color: #334155; font-style: italic; }
    .group-block { margin-bottom: <?= $tpl === 'compact' ? '10px' : '16px' ?>; }
    .grp-head {
        display: flex; justify-content: space-between; align-items: center;
        background: <?= $tpl === 'modern' ? '#eef2ff' : ($tpl === 'primary' ? '#f0fdfa' : '#f1f5f9') ?>;
        border-bottom: 1.5px solid <?= $tpl === 'modern' ? '#4338ca' : ($tpl === 'primary' ? '#0d9488' : '#334155') ?>;
        padding: 4px 8px; font-weight: bold; margin-bottom: 5px;
        break-after: avoid; page-break-after: avoid;
    }
    .grp-inst { font-style: italic; font-size: 0.9em; color: #475569; margin: 0 0 8px; break-after: avoid; page-break-after: avoid; }
    .q-block { margin-bottom: <?= $tpl === 'compact' ? '5px' : '9px' ?>; break-inside: avoid; page-break-inside: avoid; }
    .q-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; }
    .q-body { flex: 1; }
    .q-marks { font-weight: bold; white-space: nowrap; font-size: 0.9em; color: #334155; }
    .q-img-wrap { margin: 6px 0 6px 24px; }
    .q-img-wrap img { display: block; height: auto; border: 1px solid #e2e8f0; border-radius: 4px; }
    .q-img-cap { font-size: 0.82em; font-style: italic; color: #475569; margin-top: 2px; }
    .mcq-grid-two { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 3px 18px; margin: 4px 0 6px 24px; font-size: 0.94em; }
    .mcq-grid-single { display: flex; flex-wrap: wrap; gap: 4px 20px; margin: 4px 0 6px 24px; font-size: 0.94em; }
    .mcq-grid-vertical { display: flex; flex-direction: column; gap: 2px; margin: 4px 0 6px 24px; font-size: 0.94em; }
    .mcq-tick-box { display: inline-block; width: 10px; height: 10px; border: 1.2px solid #334155; border-radius: 1.5px; margin-right: 5px; vertical-align: -1px; }
    .match-table { width: calc(100% - 24px); margin: 6px 0 8px 24px; border-collapse: collapse; font-size: 0.92em; }
    .match-table th, .match-table td { border: 1px solid #94a3b8; padding: 4px 10px; text-align: left; width: 50%; }
    .match-table th { background: #f8fafc; }
    .or-sep { text-align: center; font-weight: bold; font-size: 0.88em; color: #475569; margin: 4px 0; }
    .or-text { margin: 0 0 6px 24px; }
    .passage-box { margin: 6px 0 8px 24px; padding: 8px 12px; background: #f8fafc; border: 1px solid #cbd5e1; border-left: 3px solid <?= $tpl === 'modern' ? '#4338ca' : ($tpl === 'primary' ? '#0d9488' : '#334155') ?>; border-radius: 4px; line-height: 1.5; white-space: pre-line; }
    .passage-subq-list { margin: 4px 0 4px 24px; display: flex; flex-direction: column; gap: 4px; }
    .passage-subq-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; break-inside: avoid; page-break-inside: avoid; }
    .footer-end { text-align: center; font-style: italic; font-weight: bold; color: #475569; margin-top: 20px; }
    @media print {
        body { background: #fff; padding: 0; }
        .sheet { box-shadow: none; padding: 0 14mm; max-width: none; }
        .print-spacer-top { display: table-header-group; }
        .print-spacer-bottom { display: table-footer-group; }
        .print-spacer-cell { height: 12mm; }
    }
</style>
</head>
<body class="tpl-<?= $esc($tpl) ?>">
<div class="sheet">
<table class="print-layout-table">
    <thead class="print-spacer-top"><tr><td class="print-spacer-cell"></td></tr></thead>
    <tfoot class="print-spacer-bottom"><tr><td class="print-spacer-cell"></td></tr></tfoot>
    <tbody><tr><td>
    <div class="sheet-inner">
        <div class="header">
            <div class="school-name"><?= $esc($paper['schoolName']) ?></div>
            <?php if ($paper['schoolSubtitle'] !== ''): ?>
                <div class="school-sub"><?= $esc($paper['schoolSubtitle']) ?></div>
            <?php endif; ?>
            <div class="exam-title"><?= $esc($paper['examTitle']) ?></div>
        </div>

        <div class="meta-box">
            <?php
            $metaRow1 = array_filter([
                $paper['classGrade'] !== '' ? '<span>' . $esc($labels['class']) . ': ' . $esc($paper['classGrade']) . '</span>' : '',
                $paper['subject'] !== '' ? '<span>' . $esc($labels['subject']) . ': ' . $esc($paper['subject']) . '</span>' : '',
                $paper['examDate'] !== '' ? '<span>' . $esc($labels['date']) . ': ' . $esc($paper['examDate']) . '</span>' : '',
            ]);
            if (!empty($metaRow1)): ?>
                <div class="meta-row" style="margin-bottom: 3px;">
                    <?= implode("\n                    ", $metaRow1) ?>
                </div>
            <?php endif; ?>
            <div class="meta-row">
                <span><?= $paper['timeAllowed'] !== '' ? $esc($labels['time']) . ': ' . $esc($paper['timeAllowed']) : '' ?></span>
                <span><?= $esc($labels['max_marks']) ?>: <?= $esc($paper['maxMarks']) ?></span>
            </div>
        </div>

        <?php if ($paper['settings']['showStudentInfo']): ?>
            <div class="student-bar">
                <span><?= $esc($labels['student_name']) ?>: ___________________________</span>
                <span><?= $esc($labels['roll_no']) ?>: ______________</span>
            </div>
        <?php endif; ?>

        <?php if (!empty($paper['instructions'])): ?>
            <div class="instructions">
                <h4><?= $esc($labels['instructions']) ?>:</h4>
                <ol>
                    <?php foreach ($paper['instructions'] as $inst): ?>
                        <li><?= $esc(preg_replace('/^\d+[\.\)]\s*/', '', $inst)) ?></li>
                    <?php endforeach; ?>
                </ol>
            </div>
        <?php endif; ?>

        <?php foreach ($paper['groups'] as $grp): ?>
            <div class="group-block">
                <div class="grp-head">
                    <span><?= $esc($grp['title']) ?></span>
                    <?php if ($paper['settings']['showGroupMarks']): ?>
                        <span>[<?= $grp['custom_marks_label'] !== '' ? $esc($grp['custom_marks_label']) : $esc($grp['total_marks']) . ' ' . $esc($labels['marks']) ?>]</span>
                    <?php endif; ?>
                </div>
                <?php if ($grp['instruction'] !== ''): ?>
                    <p class="grp-inst"><?= $esc($grp['instruction']) ?></p>
                <?php endif; ?>

                <?php foreach ($grp['questions'] as $q): ?>
                    <div class="q-block"<?= $q['type'] === 'unseen_passage' ? ' style="break-inside: auto; page-break-inside: auto;"' : '' ?>>
                        <div class="q-row">
                            <div class="q-body">
                                <strong><?= $esc($labels['q_prefix']) ?><?= $esc($q['number']) ?>.</strong> <?= $esc($q['text']) ?>
                            </div>
                            <div class="q-marks">
                                <?php if ($q['type'] === 'true_false'): ?>
                                    [ <?= $esc($labels['true_false']) ?> ]<?= $paper['settings']['showMarks'] ? ' &nbsp;[' . $esc($q['marks']) . ']' : '' ?>
                                <?php elseif ($paper['settings']['showMarks']): ?>
                                    [<?= $esc($q['marks']) ?>]
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (!empty($q['image']['dataUrl'])):
                            $imgW = ($q['image']['size'] === 'small') ? '160px' : (($q['image']['size'] === 'large') ? '420px' : '280px');
                        ?>
                            <div class="q-img-wrap">
                                <img src="<?= $esc($q['image']['dataUrl']) ?>" alt="Question diagram" style="max-width: <?= $imgW ?>; width: 100%;">
                                <?php if (!empty($q['image']['caption'])): ?>
                                    <div class="q-img-cap"><?= $esc($q['image']['caption']) ?></div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($q['type'] === 'mcq' && !empty($q['options'])):
                            $layout = $q['optionLayout'] ?? 'two_line';
                            $gridClass = ($layout === 'single_line') ? 'mcq-grid-single' : (($layout === 'vertical') ? 'mcq-grid-vertical' : 'mcq-grid-two');
                            $hasBox = !empty($q['showOptionBox']);
                        ?>
                            <div class="<?= $gridClass ?>">
                                <?php foreach ($q['options'] as $idx => $opt): ?>
                                    <div><?php if ($hasBox): ?><span class="mcq-tick-box"></span><?php endif; ?>(<?= $esc($optLabels[$idx] ?? ($idx + 1)) ?>) <?= $esc($opt) ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($q['type'] === 'match' && !empty($q['pairs'])): ?>
                            <table class="match-table">
                                <thead>
                                    <tr><th><?= $esc($labels['col_a']) ?></th><th><?= $esc($labels['col_b']) ?></th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($q['pairs'] as $idx => $pair): ?>
                                        <tr>
                                            <td><?= $esc(($romanLabels[$idx] ?? ($idx + 1)) . '. ' . $pair['left']) ?></td>
                                            <td><?= $esc('(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $pair['right']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>

                        <?php if ($q['type'] === 'long' && !empty($q['orQuestion'])): ?>
                            <div class="or-sep">— <?= $esc($labels['or']) ?> —</div>
                            <div class="or-text"><?= $esc($q['orQuestion']) ?></div>
                        <?php endif; ?>

                        <?php if ($q['type'] === 'unseen_passage'): ?>
                            <?php if (!empty($q['passage'])): ?>
                                <div class="passage-box"><?= $esc($q['passage']) ?></div>
                            <?php endif; ?>
                            <?php if (!empty($q['subQuestions'])): ?>
                                <div class="passage-subq-list">
                                    <?php foreach ($q['subQuestions'] as $sqIdx => $sq): ?>
                                        <div class="passage-subq-row">
                                            <div class="q-body">(<?= $esc($romanLabels[$sqIdx] ?? ($sqIdx + 1)) ?>) <?= $esc($sq['text']) ?></div>
                                            <?php if ($paper['settings']['showMarks'] && !empty($sq['marks'])): ?>
                                                <div class="q-marks">[<?= $esc($sq['marks']) ?>]</div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>

        <div class="footer-end"><?= $esc($labels['end_paper']) ?></div>
    </div>
    </td></tr></tbody>
</table>
</div>
</body>
</html>
    <?php
    return ob_get_clean();
}

/**
 * Build a cleanly formatted Plain Text (.txt) version of the paper.
 */
function buildQuestionPaperText(array $paper) {
    $lines = [];
    $sep = str_repeat('=', 72);
    $thin = str_repeat('-', 72);
    $labels = $paper['labels'];
    $isHi = $paper['settings']['language'] === 'hi';

    $lines[] = $isHi ? $paper['schoolName'] : mb_strtoupper($paper['schoolName'], 'UTF-8');
    if ($paper['schoolSubtitle'] !== '') {
        $lines[] = $paper['schoolSubtitle'];
    }
    $lines[] = $paper['examTitle'];
    $lines[] = $sep;

    $meta1 = array_filter([
        $paper['classGrade'] !== '' ? $labels['class'] . ': ' . $paper['classGrade'] : '',
        $paper['subject'] !== '' ? $labels['subject'] . ': ' . $paper['subject'] : '',
        $paper['examDate'] !== '' ? $labels['date'] . ': ' . $paper['examDate'] : ''
    ]);
    if (!empty($meta1)) {
        $lines[] = implode('   |   ', $meta1);
    }
    $meta2 = array_filter([
        $paper['timeAllowed'] !== '' ? $labels['time'] . ': ' . $paper['timeAllowed'] : '',
        $labels['max_marks'] . ': ' . $paper['maxMarks']
    ]);
    $lines[] = implode('   |   ', $meta2);
    $lines[] = $sep;

    if ($paper['settings']['showStudentInfo']) {
        $lines[] = $labels['student_name'] . ': _________________________    ' . $labels['roll_no'] . ': ____________';
        $lines[] = '';
    }

    if (!empty($paper['instructions'])) {
        $lines[] = $labels['instructions'] . ':';
        foreach ($paper['instructions'] as $idx => $inst) {
            $cleanInst = preg_replace('/^\d+[\.\)]\s*/', '', $inst);
            $lines[] = '  ' . ($idx + 1) . '. ' . $cleanInst;
        }
        $lines[] = $thin;
    }

    $optLabels = $isHi ? ['अ', 'ब', 'स', 'द', 'इ', 'फ'] : ['a', 'b', 'c', 'd', 'e', 'f'];
    $romanLabels = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

    foreach ($paper['groups'] as $grp) {
        $lines[] = '';
        $grpHeader = $grp['title'];
        if ($paper['settings']['showGroupMarks']) {
            $grpHeader .= $grp['custom_marks_label'] !== ''
                ? '  [' . $grp['custom_marks_label'] . ']'
                : '  [' . $grp['total_marks'] . ' ' . $labels['marks'] . ']';
        }
        $lines[] = $grpHeader;
        $lines[] = $thin;
        if ($grp['instruction'] !== '') {
            $lines[] = $grp['instruction'];
            $lines[] = '';
        }

        foreach ($grp['questions'] as $q) {
            $marksTxt = $paper['settings']['showMarks'] ? ' [' . $q['marks'] . ']' : '';
            $tfTxt = ($q['type'] === 'true_false') ? ' [ ' . $labels['true_false'] . ' ]' : '';
            $lines[] = $labels['q_prefix'] . $q['number'] . '. ' . $q['text'] . $tfTxt . $marksTxt;

            if (!empty($q['image']['dataUrl'])) {
                $cap = !empty($q['image']['caption']) ? ' (' . $q['image']['caption'] . ')' : '';
                $lines[] = '    [Attached Diagram/Image' . $cap . ']';
            }

            if ($q['type'] === 'mcq' && !empty($q['options'])) {
                $layout = $q['optionLayout'] ?? 'two_line';
                $boxPrefix = !empty($q['showOptionBox']) ? '[ ] ' : '';
                if ($layout === 'vertical') {
                    foreach ($q['options'] as $idx => $opt) {
                        $lines[] = '    ' . $boxPrefix . '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $opt;
                    }
                } elseif ($layout === 'two_line') {
                    for ($i = 0; $i < count($q['options']); $i += 2) {
                        $o1 = $boxPrefix . '(' . ($optLabels[$i] ?? ($i + 1)) . ') ' . $q['options'][$i];
                        $o2 = isset($q['options'][$i + 1]) ? $boxPrefix . '(' . ($optLabels[$i + 1] ?? ($i + 2)) . ') ' . $q['options'][$i + 1] : '';
                        $lines[] = '    ' . str_pad($o1, 28) . '  ' . $o2;
                    }
                } else {
                    $optLine = [];
                    foreach ($q['options'] as $idx => $opt) {
                        $optLine[] = $boxPrefix . '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $opt;
                    }
                    $lines[] = '    ' . implode('    ', $optLine);
                }
            }

            if ($q['type'] === 'match' && !empty($q['pairs'])) {
                foreach ($q['pairs'] as $idx => $pair) {
                    $l = ($romanLabels[$idx] ?? ($idx + 1)) . '. ' . $pair['left'];
                    $r = '(' . ($optLabels[$idx] ?? ($idx + 1)) . ') ' . $pair['right'];
                    $lines[] = '    ' . str_pad($l, 32) . ' |  ' . $r;
                }
            }

            if ($q['type'] === 'long' && !empty($q['orQuestion'])) {
                $lines[] = '    --- ' . $labels['or'] . ' ---';
                $lines[] = '    ' . $q['orQuestion'];
            }

            if ($q['type'] === 'unseen_passage') {
                if (!empty($q['passage'])) {
                    $lines[] = '    ' . str_repeat('-', 56);
                    foreach (preg_split('/\r\n|\r|\n/', $q['passage']) as $pLine) {
                        $lines[] = '    ' . $pLine;
                    }
                    $lines[] = '    ' . str_repeat('-', 56);
                }
                if (!empty($q['subQuestions'])) {
                    foreach ($q['subQuestions'] as $sqIdx => $sq) {
                        $sqMarksTxt = ($paper['settings']['showMarks'] && !empty($sq['marks'])) ? ' [' . $sq['marks'] . ']' : '';
                        $lines[] = '    (' . ($romanLabels[$sqIdx] ?? ($sqIdx + 1)) . ') ' . $sq['text'] . $sqMarksTxt;
                    }
                }
            }
        }
    }

    $lines[] = '';
    $lines[] = $labels['end_paper'];

    return implode("\n", $lines) . "\n";
}
