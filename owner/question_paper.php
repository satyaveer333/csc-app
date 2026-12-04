<?php
/**
 * CSC Owner Portal - Question Paper Maker
 * Features: Multiple Templates, Custom Headings (No forced sections),
 * MCQ 1-line/2-line/vertical options, Sticky per-type marks,
 * English-to-Hindi Barahkhadi typing, Math symbols palette, Per-question images,
 * Clean single-copy multi-page Print & PDF/Word/HTML/TXT exports.
 */

define('CSC_APP', true);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/question_paper_lib.php';

requireOwnerLogin();
ensureDirectories();
$pdo = getDbConnection();

$savedPapers = [];
try {
    $stmt = $pdo->query("SELECT id, school_name, exam_title, subject, class_grade, exam_date, time_allowed, max_marks, paper_json, updated_at FROM question_papers ORDER BY updated_at DESC, id DESC LIMIT 30");
    $savedPapers = $stmt->fetchAll();
} catch (Exception $e) {
    $savedPapers = [];
}

$centerName = getSetting('center_name', DEFAULT_CENTER_NAME, $pdo);
$csrfToken = getCsrfToken();
$typeMeta = getQuestionTypeMeta();
$paperTemplates = getPaperTemplates();
$labelsEn = getPaperLabels('en');
$labelsHi = getPaperLabels('hi');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Question Paper Maker - <?= e($centerName) ?></title>
    <link rel="icon" type="image/svg+xml" href="../favicon.svg">
    <link rel="alternate icon" href="../favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Devanagari:wght@400;600;700&family=Noto+Serif+Devanagari:wght@400;600;700&display=swap" rel="stylesheet">
    <script>
        if (localStorage.getItem('owner_theme') === 'light') {
            document.documentElement.classList.remove('dark');
        } else {
            document.documentElement.classList.add('dark');
        }
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class'
        };
    </script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js" defer></script>
    <script src="assets/hindi_barahkhadi.js"></script>
    <script src="assets/hindi_krutidev.js"></script>
    <script src="assets/math_symbols.js"></script>
    <style>
        .a4-paper {
            background: #ffffff;
            color: #0f172a;
            width: 100%;
            max-width: 210mm;
            margin: 0 auto;
            padding: 15mm 15mm;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.18);
            border-radius: 4px;
            line-height: 1.5;
        }
        .a4-paper.tpl-classic, .a4-paper.tpl-boxed, .a4-paper.tpl-compact {
            font-family: "Noto Serif Devanagari", Georgia, "FreeSerif", "Times New Roman", serif;
        }
        .a4-paper.tpl-modern, .a4-paper.tpl-primary {
            font-family: "Noto Sans Devanagari", "FreeSans", "Segoe UI", system-ui, sans-serif;
        }
        .a4-paper.size-compact { font-size: 13px; }
        .a4-paper.size-standard { font-size: 14.5px; }
        .a4-paper.size-large { font-size: 16px; }
        .a4-paper .q-block {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        /* Print styles: hide appShell completely, render ONLY #printMount in normal flow,
           and use @page { margin: 0 } + table spacer so NO browser date/URL appears and
           ONLY ONE copy flows cleanly across pages with zero title overlap. */
        #printMount { display: none; }
        .print-layout-table { width: 100%; border-collapse: collapse; }
        .print-spacer-top, .print-spacer-bottom { display: none; }

        @media print {
            @page {
                size: A4;
                margin: 0;
            }
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                height: auto !important;
                overflow: visible !important;
            }
            #appShell, .no-print {
                display: none !important;
            }
            #printMount {
                display: block !important;
                position: static !important;
                width: 100% !important;
                background: #ffffff !important;
            }
            #printMount .a4-paper {
                box-shadow: none !important;
                max-width: none !important;
                padding: 0 14mm !important;
                margin: 0 !important;
                border-radius: 0 !important;
            }
            #printMount .print-spacer-top {
                display: table-header-group !important;
            }
            #printMount .print-spacer-bottom {
                display: table-footer-group !important;
            }
            #printMount .print-spacer-cell {
                height: 12mm !important;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 dark:bg-slate-900 dark:text-slate-100 antialiased transition-colors duration-150">

<div id="appShell" class="min-h-screen flex flex-col">
    <?php include __DIR__ . '/nav.php'; ?>

    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

        <!-- Page Header & Quick Actions -->
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-xl bg-violet-100 dark:bg-violet-500/15 text-violet-600 dark:text-violet-400 flex items-center justify-center shrink-0">
                    <i data-lucide="file-pen-line" class="w-5 h-5"></i>
                </div>
                <div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Question Paper Maker</h1>
                    <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm mt-0.5">Choose a template, type in English or Hindi (Barahkhadi), insert Math symbols &amp; images, customize headings &amp; export.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" id="hindiTypingToggleBtn" onclick="toggleHindiTyping()"
                        class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold border transition shadow-sm bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50">
                    <i data-lucide="languages" class="w-4 h-4 text-orange-500"></i>
                    <span id="hindiTypingLabel">Hindi Typing: OFF</span>
                </button>
                <button type="button" onclick="openSavedModal()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition shadow-sm">
                    <i data-lucide="folder-open" class="w-4 h-4 text-amber-500"></i>
                    <span>Saved (<span id="savedCountBadge"><?= count($savedPapers) ?></span>)</span>
                </button>

                <!-- Sample Papers Dropdown -->
                <div class="relative inline-block">
                    <button type="button" onclick="toggleMenu('sampleMenu')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition shadow-sm">
                        <i data-lucide="sparkles" class="w-4 h-4 text-blue-500"></i>
                        <span>Samples</span>
                        <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                    </button>
                    <div id="sampleMenu" class="hidden absolute right-0 mt-1.5 w-64 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg py-1.5 z-30 text-xs font-semibold">
                        <div class="px-3.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">Sample per Template</div>
                        <button type="button" onclick="loadSamplePaper('classic'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">1. Classic Board Exam (Science)</button>
                        <button type="button" onclick="loadSamplePaper('modern'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">2. Modern Minimal (Maths)</button>
                        <button type="button" onclick="loadSamplePaper('boxed'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">3. Formal Institutional Boxed (Social Sci)</button>
                        <button type="button" onclick="loadSamplePaper('compact'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">4. Compact Unit Test (Computer)</button>
                        <button type="button" onclick="loadSamplePaper('primary'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">5. Primary / Kids Friendly (EVS + Tick Box)</button>
                        <div class="my-1 border-t border-slate-100 dark:border-slate-700"></div>
                        <div class="px-3.5 py-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">More Subject Samples</div>
                        <button type="button" onclick="loadSamplePaper('english'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">English (Unseen Passage)</button>
                        <button type="button" onclick="loadSamplePaper('hindi'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700">Hindi Paper (हिन्दी प्रश्न पत्र)</button>
                    </div>
                </div>

                <button type="button" onclick="savePaperDraft()" id="saveDraftBtn" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition shadow-sm">
                    <i data-lucide="save" class="w-4 h-4"></i>
                    <span>Save Draft</span>
                </button>
                <button type="button" onclick="resetPaper()" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 transition">
                    <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    <span>New</span>
                </button>
                <button type="button" onclick="showPaperPreview()" id="topPreviewBtn" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-bold bg-violet-600 hover:bg-violet-500 text-white shadow-sm transition">
                    <i data-lucide="eye" class="w-4 h-4"></i>
                    <span>Show Preview</span>
                </button>
            </div>
        </div>

        <!-- Hindi Typing Helper Bar (Barahkhadi / Kruti Dev 010, Visible when Hindi Typing ON) -->
        <div id="hindiHelperBar" class="hidden bg-orange-50 dark:bg-orange-950/30 border border-orange-200 dark:border-orange-800/70 rounded-2xl p-3.5 space-y-2.5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <div class="inline-flex rounded-lg bg-orange-100 dark:bg-orange-900/60 p-0.5 border border-orange-200 dark:border-orange-800">
                        <button type="button" id="hindiModeBarahkhadiBtn" onclick="setHindiTypingMode('barahkhadi')"
                                class="px-2.5 py-1 rounded-md text-[11px] font-bold transition bg-orange-600 text-white shadow-sm">
                            Barahkhadi (Phonetic)
                        </button>
                        <button type="button" id="hindiModeKrutidevBtn" onclick="setHindiTypingMode('krutidev')"
                                class="px-2.5 py-1 rounded-md text-[11px] font-bold transition text-orange-800 dark:text-orange-200 hover:bg-orange-200/60">
                            Kruti Dev 010 (Direct)
                        </button>
                    </div>
                    <span id="hindiModeHint" class="text-orange-900 dark:text-orange-200 font-medium">Type in English (e.g. <code>varanasi</code>, <code>bharat</code>, <code>prashn</code>) &amp; press <strong>Space</strong>, or use <strong>↑↓</strong> to pick suggestions (<strong>Esc</strong> keeps English).</span>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div id="barahkhadiLivePreview" class="hidden flex flex-wrap items-center gap-1 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 border border-orange-300 dark:border-orange-700 text-xs font-bold text-slate-900 dark:text-white"></div>
                    <button type="button" onclick="convertFocusedInputToHindi()" class="px-2.5 py-1 rounded-lg bg-orange-600 hover:bg-orange-500 text-white text-xs font-semibold transition">Convert Box Now</button>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-1 text-xs">
                <span class="text-[11px] font-bold text-orange-800 dark:text-orange-300 mr-1">Swar/Matra:</span>
                <div id="hindiQuickChars" class="flex flex-wrap gap-1"></div>
            </div>
        </div>

        <!-- Inline Toast Banner -->
        <div id="statusToast" class="hidden p-3.5 rounded-xl text-xs sm:text-sm flex items-center justify-between gap-3 shadow-sm border">
            <div class="flex items-center gap-2">
                <i data-lucide="info" class="w-4 h-4 shrink-0" id="statusToastIcon"></i>
                <span id="statusToastMsg"></span>
            </div>
            <button type="button" onclick="hideToast()" class="opacity-70 hover:opacity-100">
                <i data-lucide="x" class="w-4 h-4"></i>
            </button>
        </div>

        <!-- STEP 1: School, Exam & Template Settings -->
        <section class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
            <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <span class="w-6 h-6 rounded-full bg-violet-600 text-white text-xs font-bold flex items-center justify-center">1</span>
                    <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">School Name, Exam Details &amp; Template</h2>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400">Title appears only on Page 1 of the question paper</span>
            </div>

            <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <div class="lg:col-span-2">
                        <label for="schoolName" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">School / Institute Name <span class="text-red-500">*</span></label>
                        <input type="text" id="schoolName" oninput="handleMetaChange()" placeholder="e.g. Sunrise Public High School"
                               class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>
                    <div>
                        <label for="schoolSubtitle" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Address / Affiliation (Optional)</label>
                        <input type="text" id="schoolSubtitle" oninput="handleMetaChange()" placeholder="e.g. Affiliated to CBSE | Main Road"
                               class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>

                    <div>
                        <label for="examTitle" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Exam Name / Paper Title <span class="text-red-500">*</span></label>
                        <input type="text" id="examTitle" oninput="handleMetaChange()" placeholder="e.g. Half-Yearly Examination 2026-27"
                               class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>
                    <div>
                        <label for="subject" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Subject <span class="text-red-500">*</span></label>
                        <input type="text" id="subject" oninput="handleMetaChange()" placeholder="e.g. Mathematics / Science / हिन्दी"
                               class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>
                    <div>
                        <label for="classGrade" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Class / Grade <span class="text-red-500">*</span></label>
                        <input type="text" id="classGrade" oninput="handleMetaChange()" placeholder="e.g. Class VIII / कक्षा ८"
                               class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="examDate" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Exam Date <span class="font-normal text-slate-400">(Optional)</span></label>
                            <button type="button" id="clearExamDateBtn" onclick="clearExamDate()" class="hidden text-[11px] text-slate-500 hover:text-red-600 dark:text-slate-400 dark:hover:text-red-400 font-medium">Clear</button>
                        </div>
                        <input type="date" id="examDate" oninput="handleMetaChange()" onchange="handleMetaChange()"
                               class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>
                    <div>
                        <label for="timeAllowed" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Time Allowed</label>
                        <input type="text" id="timeAllowed" oninput="handleMetaChange()" placeholder="e.g. 3 Hours / ३ घंटे"
                               class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label for="manualMaxMarks" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Maximum Marks</label>
                            <label class="inline-flex items-center gap-1.5 text-[11px] font-medium text-violet-600 dark:text-violet-400 cursor-pointer">
                                <input type="checkbox" id="manualMarksToggle" onchange="toggleManualMarks()" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                <span>Manual override</span>
                            </label>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="number" id="manualMaxMarks" min="0" oninput="handleMetaChange()" disabled
                                   class="w-full px-3.5 py-2.5 rounded-xl bg-slate-100 dark:bg-slate-900/60 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500 disabled:opacity-60"
                                   value="0">
                            <span id="autoMarksBadge" class="px-2.5 py-2 rounded-xl bg-violet-50 dark:bg-violet-950/60 border border-violet-200 dark:border-violet-800 text-violet-700 dark:text-violet-300 text-xs font-bold whitespace-nowrap">Auto</span>
                        </div>
                    </div>
                </div>

                <!-- General Instructions & Template/Language Options -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-3 border-t border-slate-100 dark:border-slate-700/70">
                    <div class="lg:col-span-5">
                        <div class="flex items-center justify-between mb-1">
                            <label for="instructions" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">General Instructions (one per line)</label>
                            <button type="button" onclick="resetDefaultInstructions()" class="text-[11px] text-blue-600 dark:text-blue-400 hover:underline font-medium">Reset default</button>
                        </div>
                        <textarea id="instructions" rows="3" oninput="handleMetaChange()"
                                  class="qp-text-field w-full px-3.5 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500"></textarea>
                    </div>

                    <div class="lg:col-span-7 bg-slate-50 dark:bg-slate-900/50 rounded-xl p-3.5 border border-slate-200 dark:border-slate-700 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Template &amp; Paper Layout</span>
                            <span class="text-[11px] text-slate-400">Preview &amp; exports follow this template</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                            <div class="col-span-2 sm:col-span-1">
                                <label for="templateSetting" class="block text-[11px] text-slate-500 dark:text-slate-400 mb-0.5">Paper Template</label>
                                <select id="templateSetting" onchange="handleMetaChange()" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-semibold">
                                    <?php foreach ($paperTemplates as $tplKey => $tplInfo): ?>
                                        <option value="<?= e($tplKey) ?>"><?= e($tplInfo['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="languageSetting" class="block text-[11px] text-slate-500 dark:text-slate-400 mb-0.5">Paper Language</label>
                                <select id="languageSetting" onchange="handleLanguageChange()" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-semibold">
                                    <option value="en">English</option>
                                    <option value="hi">Hindi (हिन्दी)</option>
                                </select>
                            </div>
                            <div>
                                <label for="numberingStyle" class="block text-[11px] text-slate-500 dark:text-slate-400 mb-0.5">Numbering</label>
                                <select id="numberingStyle" onchange="handleMetaChange()" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                    <option value="continuous">Continuous (Q1, Q2...)</option>
                                    <option value="section">Per Group (Q1, Q2...)</option>
                                </select>
                            </div>
                            <div>
                                <label for="fontSizeSetting" class="block text-[11px] text-slate-500 dark:text-slate-400 mb-0.5">Font Size</label>
                                <select id="fontSizeSetting" onchange="handleMetaChange()" class="w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                    <option value="compact">Compact</option>
                                    <option value="standard" selected>Standard</option>
                                    <option value="large">Large</option>
                                </select>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-x-5 gap-y-1.5 pt-1 text-xs">
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" id="showMarks" checked onchange="handleMetaChange()" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                <span>Question Marks</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" id="showSectionMarks" checked onchange="handleMetaChange()" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                <span>Heading Total Marks</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                <input type="checkbox" id="showStudentInfo" onchange="handleMetaChange()" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                <span>Name / Roll No. Line</span>
                            </label>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- STEP 2 & 3: Composer + Arranged Questions -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left 5 Cols: Question Composer -->
            <section class="lg:col-span-5 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
                <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-violet-600 text-white text-xs font-bold flex items-center justify-center">2</span>
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white" id="composerHeading">Add Question</h2>
                    </div>
                    <div class="inline-flex rounded-lg bg-slate-200 dark:bg-slate-800 p-0.5 text-xs">
                        <button type="button" id="modeSingleBtn" onclick="setComposerMode('single')" class="px-2.5 py-1 rounded-md font-semibold bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm transition">Single</button>
                        <button type="button" id="modeBulkBtn" onclick="setComposerMode('bulk')" class="px-2.5 py-1 rounded-md font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition">Quick Bulk</button>
                    </div>
                </div>

                <div class="p-5 space-y-4">
                    <!-- Question Type Picker -->
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Question Type</label>
                            <button type="button" onclick="toggleMathPalette()" id="mathToggleBtn"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 hover:bg-blue-100 transition">
                                <span>∑ Math Symbols</span>
                            </button>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-2 gap-1.5" id="typeSelectorGrid">
                            <?php foreach ($typeMeta as $tKey => $tInfo): ?>
                                <button type="button" data-qtype="<?= e($tKey) ?>" onclick="selectQuestionType('<?= e($tKey) ?>')"
                                        class="qtype-btn text-left px-3 py-2 rounded-xl border text-xs font-semibold transition flex items-center justify-between gap-1.5">
                                    <span class="truncate"><?= e($tInfo['label']) ?></span>
                                    <span class="qtype-marks-pill text-[10px] opacity-80 shrink-0" data-marks-pill="<?= e($tKey) ?>"><?= $tInfo['default_marks'] ?>m</span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Math & Science Symbols Palette -->
                    <div id="mathSymbolsPanel" class="hidden bg-blue-50/70 dark:bg-slate-900/80 border border-blue-200 dark:border-blue-800/70 rounded-xl p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex flex-wrap gap-1" id="mathCategoryTabs"></div>
                            <button type="button" onclick="toggleMathPalette(false)" class="text-slate-400 hover:text-slate-600 p-0.5">
                                <i data-lucide="x" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                        <div id="mathSymbolButtons" class="flex flex-wrap gap-1"></div>
                        <p class="text-[10px] text-slate-500 dark:text-slate-400">Click any symbol to insert at cursor in the active text field.</p>
                    </div>

                    <!-- Single Question Form -->
                    <div id="singleQuestionPanel" class="space-y-3.5">
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label for="qTextInput" class="block text-xs font-semibold text-slate-700 dark:text-slate-300" id="qTextLabel">Write Question <span class="text-red-500">*</span></label>
                                <button type="button" id="insertBlankBtn" onclick="insertBlankAtCursor()" class="hidden text-[11px] font-semibold px-2 py-0.5 rounded bg-violet-100 dark:bg-violet-900/50 text-violet-700 dark:text-violet-300 hover:bg-violet-200 transition">
                                    + Insert Blank (_____)
                                </button>
                            </div>
                            <textarea id="qTextInput" rows="3" placeholder="Write your question here... We will arrange it cleanly under its question heading."
                                      class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500"></textarea>
                            <p id="qTypeHelperText" class="text-[11px] text-slate-500 dark:text-slate-400 mt-1"></p>
                        </div>

                        <!-- Per-Question Image Attachment -->
                        <div class="bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <label class="text-xs font-semibold text-slate-700 dark:text-slate-300 flex items-center gap-1.5">
                                    <i data-lucide="image" class="w-3.5 h-3.5 text-emerald-500"></i>
                                    <span>Question Image / Diagram (Optional)</span>
                                </label>
                                <label class="cursor-pointer px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 hover:bg-slate-100 text-[11px] font-semibold transition">
                                    <span>Choose Image</span>
                                    <input type="file" id="qImageInput" accept="image/png,image/jpeg,image/webp,image/gif" onchange="handleQuestionImageSelect(this)" class="hidden">
                                </label>
                            </div>
                            <div id="qImagePreviewWrap" class="hidden space-y-2 pt-1">
                                <div class="flex items-start gap-3">
                                    <img id="qImagePreviewThumb" src="" alt="Preview" class="h-20 w-auto rounded-lg border border-slate-300 dark:border-slate-600 bg-white object-contain">
                                    <div class="flex-1 space-y-1.5">
                                        <div class="flex items-center gap-2">
                                            <select id="qImageSize" class="px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                                <option value="small">Small (160px)</option>
                                                <option value="medium" selected>Medium (280px)</option>
                                                <option value="large">Large (420px)</option>
                                            </select>
                                            <button type="button" onclick="clearQuestionImage()" class="px-2 py-1 rounded-lg bg-red-50 hover:bg-red-100 dark:bg-red-950/60 text-red-600 dark:text-red-400 text-xs font-semibold">Remove</button>
                                        </div>
                                        <input type="text" id="qImageCaption" placeholder="Optional caption (e.g. Fig 1: Circuit)"
                                               class="qp-text-field w-full px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- MCQ Options Box -->
                        <div id="mcqOptionsBox" class="space-y-2.5 bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">MCQ Options</span>
                                <div class="flex flex-wrap items-center gap-3">
                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-700 dark:text-slate-300 cursor-pointer select-none" title="Show a printable tick box in front of each option (remembered for next MCQ)">
                                        <input type="checkbox" id="mcqOptionBoxToggle" onchange="handleMcqOptionBoxChange()" class="rounded border-slate-300 text-violet-600 focus:ring-violet-500">
                                        <span>Tick Box (☐)</span>
                                    </label>
                                    <div class="flex items-center gap-1.5">
                                        <label for="mcqLayoutSelect" class="text-[11px] text-slate-500 dark:text-slate-400">Layout:</label>
                                        <select id="mcqLayoutSelect" onchange="handleMcqLayoutChange()" class="px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-[11px] font-semibold">
                                            <option value="two_line">Two Lines (2×2)</option>
                                            <option value="single_line">Single Line (All in 1 row)</option>
                                            <option value="vertical">Vertical (1 per line)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-500 w-5">(a)</span>
                                    <input type="text" id="mcqOptA" placeholder="Option A" class="qp-text-field w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-500 w-5">(b)</span>
                                    <input type="text" id="mcqOptB" placeholder="Option B" class="qp-text-field w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-500 w-5">(c)</span>
                                    <input type="text" id="mcqOptC" placeholder="Option C" class="qp-text-field w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <span class="text-xs font-bold text-slate-500 w-5">(d)</span>
                                    <input type="text" id="mcqOptD" placeholder="Option D" class="qp-text-field w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
                                </div>
                            </div>
                        </div>

                        <!-- Match the Following Pairs Box -->
                        <div id="matchPairsBox" class="hidden space-y-2 bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Column A &amp; Column B Pairs</span>
                                <button type="button" onclick="addMatchPairRow()" class="text-xs font-semibold text-violet-600 dark:text-violet-400 hover:underline">+ Add Row</button>
                            </div>
                            <div id="matchPairsContainer" class="space-y-1.5"></div>
                        </div>

                        <!-- Long Answer Optional OR Question -->
                        <div id="longOrBox" class="hidden">
                            <label for="qOrInput" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Alternative "OR" Question (Optional)</label>
                            <textarea id="qOrInput" rows="2" placeholder="Optional internal choice question..."
                                      class="qp-text-field w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500"></textarea>
                        </div>

                        <!-- Unseen Passage Paragraph & Sub-Questions Box -->
                        <div id="unseenPassageBox" class="hidden space-y-3 bg-slate-50 dark:bg-slate-900/50 p-3 rounded-xl border border-slate-200 dark:border-slate-700">
                            <div>
                                <label for="qPassageInput" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Unseen Passage Text <span class="text-red-500">*</span></label>
                                <textarea id="qPassageInput" rows="5" placeholder="Paste or type the unseen passage / paragraph(s) here..."
                                          class="qp-text-field w-full px-3 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500"></textarea>
                            </div>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Questions Based on Passage</span>
                                    <button type="button" onclick="addPassageSubQuestionRow()" class="text-xs font-semibold text-violet-600 dark:text-violet-400 hover:underline">+ Add Question</button>
                                </div>
                                <div id="passageSubQuestionsContainer" class="space-y-1.5"></div>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400">Each sub-question renders as (i), (ii), (iii)... Leave marks at 0 if using only overall passage marks.</p>
                            </div>
                        </div>

                        <!-- Marks & Add Button -->
                        <div class="flex items-end gap-3 pt-1">
                            <div class="w-32">
                                <label for="qMarksInput" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Marks (saved per type)</label>
                                <input type="number" id="qMarksInput" min="0" step="0.5" value="1" oninput="handleTypeMarksChange(this.value)"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm font-semibold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                            </div>
                            <div class="flex-1 flex gap-2">
                                <button type="button" onclick="submitSingleQuestion()" id="addQuestionBtn"
                                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-bold bg-violet-600 hover:bg-violet-500 text-white shadow-sm transition">
                                    <i data-lucide="plus-circle" class="w-4 h-4"></i>
                                    <span id="addQuestionBtnLabel">Add Question</span>
                                </button>
                                <button type="button" onclick="cancelEditQuestion()" id="cancelEditBtn"
                                        class="hidden px-3 py-2.5 rounded-xl text-xs font-semibold bg-slate-200 hover:bg-slate-300 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 transition">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Bulk Add Panel -->
                    <div id="bulkQuestionPanel" class="hidden space-y-3">
                        <div>
                            <label for="bulkTextInput" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Paste Multiple Questions (one per line)</label>
                            <textarea id="bulkTextInput" rows="6" placeholder="Write or paste one question per line...&#10;For MCQ, separate options with | like:&#10;What is H2O? | Water | Oxygen | Gold | Salt"
                                      class="qp-text-field w-full px-3.5 py-2.5 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500"></textarea>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">Each non-empty line becomes a separate question under the selected type.</p>
                        </div>
                        <div class="flex items-end gap-3">
                            <div class="w-32">
                                <label for="bulkMarksInput" class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Marks Each</label>
                                <input type="number" id="bulkMarksInput" min="0" step="0.5" value="1" oninput="handleTypeMarksChange(this.value)"
                                       class="w-full px-3 py-2 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-300 dark:border-slate-700 text-sm font-semibold text-slate-900 dark:text-white">
                            </div>
                            <button type="button" onclick="submitBulkQuestions()"
                                    class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl text-sm font-bold bg-violet-600 hover:bg-violet-500 text-white shadow-sm transition">
                                <i data-lucide="list-plus" class="w-4 h-4"></i>
                                <span>Add All to Paper</span>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Right 7 Cols: Arranged Questions & Customizable Headings -->
            <section class="lg:col-span-7 space-y-4">
                <div class="bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm overflow-hidden">
                    <div class="px-5 py-3.5 bg-slate-50 dark:bg-slate-900/50 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center">3</span>
                            <h2 class="text-sm sm:text-base font-bold text-slate-900 dark:text-white">Arranged Questions &amp; Custom Headings</h2>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-2.5 py-1 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold" id="summaryStatsBadge">0 Groups &bull; 0 Questions &bull; 0 Marks</span>
                        </div>
                    </div>

                    <div id="arrangedOutlineContainer" class="p-5 space-y-4 max-h-[680px] overflow-y-auto">
                        <!-- Dynamically populated -->
                    </div>

                    <!-- Bottom Preview & Download Action Bar -->
                    <div class="px-5 py-4 bg-slate-50 dark:bg-slate-900/60 border-t border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                        <button type="button" onclick="showPaperPreview()" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-bold bg-violet-600 hover:bg-violet-500 text-white shadow-sm transition">
                            <i data-lucide="eye" class="w-4 h-4"></i>
                            <span>Show Preview</span>
                        </button>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="downloadPaper('pdf')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-red-600 hover:bg-red-500 text-white shadow-sm transition">
                                <i data-lucide="file-down" class="w-4 h-4"></i>
                                <span>Download PDF</span>
                            </button>
                            <button type="button" onclick="downloadPaper('docx')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-600 hover:bg-blue-500 text-white shadow-sm transition">
                                <i data-lucide="file-text" class="w-4 h-4"></i>
                                <span>Download Word (.docx)</span>
                            </button>
                            <div class="relative inline-block">
                                <button type="button" onclick="toggleMenu('outlineMoreMenu')" class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition">
                                    <span>More</span>
                                    <i data-lucide="chevron-down" class="w-3.5 h-3.5"></i>
                                </button>
                                <div id="outlineMoreMenu" class="hidden absolute right-0 bottom-full mb-2 w-48 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-lg py-1.5 z-20 text-xs font-semibold">
                                    <button type="button" onclick="downloadPaper('html'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center gap-2">
                                        <i data-lucide="globe" class="w-4 h-4 text-emerald-500"></i> Printable HTML (.html)
                                    </button>
                                    <button type="button" onclick="downloadPaper('txt'); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center gap-2">
                                        <i data-lucide="align-left" class="w-4 h-4 text-slate-500"></i> Plain Text (.txt)
                                    </button>
                                    <button type="button" onclick="printPaperDirectly(); closeAllMenus();" class="w-full text-left px-3.5 py-2 hover:bg-slate-100 dark:hover:bg-slate-700 flex items-center gap-2">
                                        <i data-lucide="printer" class="w-4 h-4 text-cyan-500"></i> Print (Clean A4)
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

        </div>
    </main>

    <!-- PREVIEW MODAL -->
    <div id="previewModal" class="hidden fixed inset-0 z-50 bg-slate-950/75 backdrop-blur-sm flex flex-col">
        <!-- Preview Toolbar -->
        <div class="bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800 px-4 sm:px-6 py-3 flex flex-wrap items-center justify-between gap-3 shrink-0 shadow-sm">
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex items-center gap-1.5 text-sm font-bold text-slate-900 dark:text-white">
                    <i data-lucide="file-check-2" class="w-5 h-5 text-violet-600"></i>
                    <span>Question Paper Preview</span>
                </span>
                <select id="previewTemplateSelect" onchange="switchTemplateFromPreview(this.value)" class="px-2.5 py-1.5 rounded-lg bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-semibold">
                    <?php foreach ($paperTemplates as $tplKey => $tplInfo): ?>
                        <option value="<?= e($tplKey) ?>"><?= e($tplInfo['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <span id="previewMetaBadge" class="hidden sm:inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-violet-100 dark:bg-violet-950 text-violet-700 dark:text-violet-300"></span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="printPaperDirectly()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-cyan-600 hover:bg-cyan-500 text-white transition shadow-sm">
                    <i data-lucide="printer" class="w-4 h-4"></i>
                    <span>Print</span>
                </button>
                <button type="button" onclick="downloadPaper('pdf')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-red-600 hover:bg-red-500 text-white transition shadow-sm">
                    <i data-lucide="file-down" class="w-4 h-4"></i>
                    <span>PDF</span>
                </button>
                <button type="button" onclick="downloadPaper('docx')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold bg-blue-600 hover:bg-blue-500 text-white transition shadow-sm">
                    <i data-lucide="file-text" class="w-4 h-4"></i>
                    <span>Word (.docx)</span>
                </button>
                <button type="button" onclick="downloadPaper('html')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-emerald-600 hover:bg-emerald-500 text-white transition shadow-sm">
                    <i data-lucide="globe" class="w-4 h-4"></i>
                    <span>HTML</span>
                </button>
                <button type="button" onclick="downloadPaper('txt')" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-700 hover:bg-slate-600 text-white transition shadow-sm">
                    <i data-lucide="align-left" class="w-4 h-4"></i>
                    <span>TXT</span>
                </button>
                <button type="button" onclick="closePaperPreview()" class="inline-flex items-center gap-1 px-3 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-slate-200 hover:bg-slate-300 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-800 dark:text-slate-200 transition">
                    <i data-lucide="x" class="w-4 h-4"></i>
                    <span>Close</span>
                </button>
            </div>
        </div>

        <!-- Scrollable A4 Paper Preview Area -->
        <div class="flex-1 overflow-y-auto p-4 sm:p-8 bg-slate-200/80 dark:bg-slate-950/90">
            <div id="a4PreviewSheet" class="a4-paper tpl-classic size-standard">
                <!-- Rendered by JS -->
            </div>
        </div>
    </div>

    <!-- SAVED PAPERS MODAL -->
    <div id="savedModal" class="hidden fixed inset-0 z-50 bg-slate-950/70 backdrop-blur-sm flex items-center justify-center p-4">
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl max-w-2xl w-full max-h-[85vh] flex flex-col shadow-xl overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <i data-lucide="folder-open" class="w-5 h-5 text-amber-500"></i>
                    <span>Saved Question Papers</span>
                </h3>
                <button type="button" onclick="closeSavedModal()" class="p-1.5 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-500">
                    <i data-lucide="x" class="w-4 h-4"></i>
                </button>
            </div>
            <div id="savedPapersList" class="p-5 overflow-y-auto space-y-3 flex-1">
                <!-- Rendered by JS -->
            </div>
        </div>
    </div>

    <footer class="bg-white dark:bg-slate-950 border-t border-slate-200 dark:border-slate-800 text-center py-4 text-xs text-slate-500 transition-colors duration-150">
        <?= e($centerName) ?> &bull; Question Paper Maker
    </footer>
</div>

<!-- Dedicated top-level Print Mount (outside #appShell & #previewModal so ONLY ONE copy prints cleanly!) -->
<div id="printMount"></div>

<script>
    const CSRF_TOKEN = <?= json_encode($csrfToken) ?>;
    const TYPE_META = <?= json_encode($typeMeta) ?>;
    const TYPE_ORDER = Object.keys(TYPE_META);
    const PAPER_LABELS = {
        en: <?= json_encode($labelsEn) ?>,
        hi: <?= json_encode($labelsHi) ?>
    };
    const INITIAL_SAVED_PAPERS = <?= json_encode($savedPapers) ?>;

    const DEFAULT_INSTRUCTIONS_EN = [
        'All questions are compulsory.',
        'Read each question carefully before writing the answer.',
        'Marks allotted to each question are indicated against it.'
    ].join('\n');

    const DEFAULT_INSTRUCTIONS_HI = [
        'सभी प्रश्न अनिवार्य हैं।',
        'उत्तर लिखने से पहले प्रत्येक प्रश्न को ध्यानपूर्वक पढ़ें।',
        'प्रत्येक प्रश्न के निर्धारित अंक उसके सामने दिए गए हैं।'
    ].join('\n');

    function defaultTypeMarksMap() {
        const map = {};
        TYPE_ORDER.forEach(t => { map[t] = TYPE_META[t].default_marks; });
        return map;
    }

    let savedPapers = Array.isArray(INITIAL_SAVED_PAPERS) ? INITIAL_SAVED_PAPERS : [];
    let activePaperId = 0;
    let selectedType = 'mcq';
    let composerMode = 'single';
    let editingQuestionId = null;
    let pendingQuestionImage = null; // { dataUrl, size, caption }
    let hindiTypingEnabled = false;
    let hindiTypingMode = (function () {
        try {
            return localStorage.getItem('csc_hindi_typing_mode') === 'krutidev' ? 'krutidev' : 'barahkhadi';
        } catch (e) {
            return 'barahkhadi';
        }
    })();
    let lastFocusedTextEl = null;
    let activeMathCat = 'algebra';

    function getRememberedMcqOptionBox() {
        try {
            return localStorage.getItem('csc_qp_mcq_option_box') === '1';
        } catch (e) {
            return false;
        }
    }

    function setRememberedMcqOptionBox(enabled) {
        try {
            localStorage.setItem('csc_qp_mcq_option_box', enabled ? '1' : '0');
        } catch (e) {}
    }

    let paperState = {
        schoolName: '',
        schoolSubtitle: '',
        examTitle: '',
        subject: '',
        classGrade: '',
        examDate: '',
        timeAllowed: '3 Hours',
        marksMode: 'auto',
        manualMaxMarks: 0,
        instructions: DEFAULT_INSTRUCTIONS_EN,
        typeMarks: defaultTypeMarksMap(),
        groupOrder: [...TYPE_ORDER],
        groupMeta: {},
        settings: {
            template: 'classic',
            language: 'en',
            numberingStyle: 'continuous',
            fontSize: 'standard',
            defaultMcqLayout: 'two_line',
            defaultMcqOptionBox: getRememberedMcqOptionBox(),
            showMarks: true,
            showSectionMarks: true,
            showStudentInfo: false
        },
        questions: []
    };

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function generateId() {
        return 'q_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 7);
    }

    function showToast(msg, type = 'success') {
        const el = document.getElementById('statusToast');
        const msgEl = document.getElementById('statusToastMsg');
        const iconEl = document.getElementById('statusToastIcon');

        el.className = 'p-3.5 rounded-xl text-xs sm:text-sm flex items-center justify-between gap-3 shadow-sm border';
        if (type === 'error') {
            el.classList.add('bg-red-50', 'border-red-200', 'text-red-800', 'dark:bg-red-950/70', 'dark:border-red-800', 'dark:text-red-300');
            iconEl.setAttribute('data-lucide', 'alert-circle');
        } else if (type === 'info') {
            el.classList.add('bg-blue-50', 'border-blue-200', 'text-blue-800', 'dark:bg-blue-950/70', 'dark:border-blue-800', 'dark:text-blue-300');
            iconEl.setAttribute('data-lucide', 'info');
        } else {
            el.classList.add('bg-emerald-50', 'border-emerald-200', 'text-emerald-800', 'dark:bg-emerald-950/70', 'dark:border-emerald-800', 'dark:text-emerald-300');
            iconEl.setAttribute('data-lucide', 'check-circle');
        }
        msgEl.textContent = msg;
        el.classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
        clearTimeout(window._toastTimer);
        window._toastTimer = setTimeout(() => el.classList.add('hidden'), 4500);
    }

    function hideToast() {
        document.getElementById('statusToast').classList.add('hidden');
    }

    function persistToLocalStorage() {
        try {
            localStorage.setItem('csc_question_paper_draft_v2', JSON.stringify({
                activePaperId,
                paperState
            }));
        } catch (e) {}
    }

    function loadFromLocalStorage() {
        try {
            const raw = localStorage.getItem('csc_question_paper_draft_v2');
            if (!raw) return false;
            const parsed = JSON.parse(raw);
            if (parsed && parsed.paperState) {
                activePaperId = parsed.activePaperId || 0;
                paperState = Object.assign({}, paperState, parsed.paperState);
                paperState.settings = Object.assign({
                    template: 'classic',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'standard',
                    defaultMcqLayout: 'two_line',
                    defaultMcqOptionBox: getRememberedMcqOptionBox(),
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: false
                }, parsed.paperState.settings || {});
                paperState.typeMarks = Object.assign(defaultTypeMarksMap(), parsed.paperState.typeMarks || {});
                if (!Array.isArray(paperState.groupOrder) || paperState.groupOrder.length === 0) {
                    paperState.groupOrder = [...TYPE_ORDER];
                }
                if (!paperState.groupMeta || typeof paperState.groupMeta !== 'object') {
                    paperState.groupMeta = {};
                }
                if (!Array.isArray(paperState.questions)) {
                    paperState.questions = [];
                }
                return true;
            }
        } catch (e) {}
        return false;
    }

    function syncInputsFromState() {
        document.getElementById('schoolName').value = paperState.schoolName || '';
        document.getElementById('schoolSubtitle').value = paperState.schoolSubtitle || '';
        document.getElementById('examTitle').value = paperState.examTitle || '';
        document.getElementById('subject').value = paperState.subject || '';
        document.getElementById('classGrade').value = paperState.classGrade || '';
        document.getElementById('examDate').value = paperState.examDate || '';
        updateExamDateClearBtn();
        document.getElementById('timeAllowed').value = paperState.timeAllowed || '';
        document.getElementById('instructions').value = paperState.instructions ?? DEFAULT_INSTRUCTIONS_EN;

        const isManual = paperState.marksMode === 'manual';
        document.getElementById('manualMarksToggle').checked = isManual;
        document.getElementById('manualMaxMarks').disabled = !isManual;
        if (isManual) {
            document.getElementById('manualMaxMarks').value = paperState.manualMaxMarks || 0;
        }

        document.getElementById('templateSetting').value = paperState.settings.template || 'classic';
        document.getElementById('previewTemplateSelect').value = paperState.settings.template || 'classic';
        document.getElementById('languageSetting').value = paperState.settings.language || 'en';
        document.getElementById('numberingStyle').value = paperState.settings.numberingStyle || 'continuous';
        document.getElementById('fontSizeSetting').value = paperState.settings.fontSize || 'standard';
        document.getElementById('mcqLayoutSelect').value = paperState.settings.defaultMcqLayout || 'two_line';
        document.getElementById('mcqOptionBoxToggle').checked = !!paperState.settings.defaultMcqOptionBox;
        document.getElementById('showMarks').checked = paperState.settings.showMarks !== false;
        document.getElementById('showSectionMarks').checked = paperState.settings.showSectionMarks !== false;
        document.getElementById('showStudentInfo').checked = !!paperState.settings.showStudentInfo;

        refreshTypeMarksPills();
    }

    function refreshTypeMarksPills() {
        TYPE_ORDER.forEach(t => {
            const pill = document.querySelector(`[data-marks-pill="${t}"]`);
            if (pill) {
                pill.textContent = (paperState.typeMarks[t] ?? TYPE_META[t].default_marks) + 'm';
            }
        });
    }

    function handleMetaChange() {
        paperState.schoolName = document.getElementById('schoolName').value;
        paperState.schoolSubtitle = document.getElementById('schoolSubtitle').value;
        paperState.examTitle = document.getElementById('examTitle').value;
        paperState.subject = document.getElementById('subject').value;
        paperState.classGrade = document.getElementById('classGrade').value;
        paperState.examDate = document.getElementById('examDate').value;
        updateExamDateClearBtn();
        paperState.timeAllowed = document.getElementById('timeAllowed').value;
        paperState.instructions = document.getElementById('instructions').value;
        paperState.marksMode = document.getElementById('manualMarksToggle').checked ? 'manual' : 'auto';
        paperState.manualMaxMarks = parseInt(document.getElementById('manualMaxMarks').value || '0', 10) || 0;

        paperState.settings.template = document.getElementById('templateSetting').value;
        paperState.settings.language = document.getElementById('languageSetting').value;
        paperState.settings.numberingStyle = document.getElementById('numberingStyle').value;
        paperState.settings.fontSize = document.getElementById('fontSizeSetting').value;
        paperState.settings.showMarks = document.getElementById('showMarks').checked;
        paperState.settings.showSectionMarks = document.getElementById('showSectionMarks').checked;
        paperState.settings.showStudentInfo = document.getElementById('showStudentInfo').checked;

        document.getElementById('previewTemplateSelect').value = paperState.settings.template;
        renderOutline();
        persistToLocalStorage();
    }

    function updateExamDateClearBtn() {
        const btn = document.getElementById('clearExamDateBtn');
        const input = document.getElementById('examDate');
        if (!btn || !input) return;
        btn.classList.toggle('hidden', !input.value);
    }

    function clearExamDate() {
        const input = document.getElementById('examDate');
        if (!input) return;
        input.value = '';
        handleMetaChange();
    }

    function handleLanguageChange() {
        const lang = document.getElementById('languageSetting').value;
        const curInst = document.getElementById('instructions').value.trim();
        if (lang === 'hi') {
            if (curInst === '' || curInst === DEFAULT_INSTRUCTIONS_EN) {
                document.getElementById('instructions').value = DEFAULT_INSTRUCTIONS_HI;
            }
            if (!hindiTypingEnabled) {
                toggleHindiTyping(true);
            }
        } else {
            if (curInst === '' || curInst === DEFAULT_INSTRUCTIONS_HI) {
                document.getElementById('instructions').value = DEFAULT_INSTRUCTIONS_EN;
            }
        }
        handleMetaChange();
    }

    function switchTemplateFromPreview(tpl) {
        document.getElementById('templateSetting').value = tpl;
        handleMetaChange();
        renderPreviewSheet();
    }

    function handleMcqLayoutChange() {
        paperState.settings.defaultMcqLayout = document.getElementById('mcqLayoutSelect').value;
        persistToLocalStorage();
    }

    function handleMcqOptionBoxChange() {
        const enabled = document.getElementById('mcqOptionBoxToggle').checked;
        paperState.settings.defaultMcqOptionBox = enabled;
        setRememberedMcqOptionBox(enabled);
        persistToLocalStorage();
    }

    function handleTypeMarksChange(val) {
        const num = Math.max(0, parseFloat(val || '0') || 0);
        paperState.typeMarks[selectedType] = num;
        document.getElementById('qMarksInput').value = num;
        document.getElementById('bulkMarksInput').value = num;
        refreshTypeMarksPills();
        persistToLocalStorage();
    }

    function toggleManualMarks() {
        const isManual = document.getElementById('manualMarksToggle').checked;
        const input = document.getElementById('manualMaxMarks');
        input.disabled = !isManual;
        if (isManual && (!input.value || input.value === '0')) {
            const arranged = arrangePaperClient();
            input.value = arranged.calculatedMarks;
        }
        handleMetaChange();
    }

    function resetDefaultInstructions() {
        const lang = document.getElementById('languageSetting').value;
        document.getElementById('instructions').value = lang === 'hi' ? DEFAULT_INSTRUCTIONS_HI : DEFAULT_INSTRUCTIONS_EN;
        handleMetaChange();
    }

    // -------------------------------------------------------------------------
    // Hindi Typing Integration (Barahkhadi Phonetic + Kruti Dev 010 Direct)
    // -------------------------------------------------------------------------
    function updateHindiModeUi() {
        const bBtn = document.getElementById('hindiModeBarahkhadiBtn');
        const kBtn = document.getElementById('hindiModeKrutidevBtn');
        const hintEl = document.getElementById('hindiModeHint');
        const label = document.getElementById('hindiTypingLabel');
        const activeCls = 'px-2.5 py-1 rounded-md text-[11px] font-bold transition bg-orange-600 text-white shadow-sm';
        const idleCls = 'px-2.5 py-1 rounded-md text-[11px] font-bold transition text-orange-800 dark:text-orange-200 hover:bg-orange-200/60 dark:hover:bg-orange-800/50';

        if (bBtn && kBtn) {
            bBtn.className = hindiTypingMode === 'barahkhadi' ? activeCls : idleCls;
            kBtn.className = hindiTypingMode === 'krutidev' ? activeCls : idleCls;
        }
        if (hintEl) {
            hintEl.innerHTML = hindiTypingMode === 'krutidev'
                ? 'Type with Kruti Dev 010 keys (e.g. <code>okjk.klh</code> → वाराणसी, <code>fgUnh</code> → हिन्दी, <code>iz\'u</code> → प्रश्न) &amp; press <strong>Space</strong>, or paste Kruti Dev text &amp; click <strong>Convert Box Now</strong>.'
                : 'Type in English (e.g. <code>varanasi</code>, <code>bharat</code>, <code>prashn</code>) &amp; press <strong>Space</strong>, or use <strong>↑↓</strong> to pick suggestions (<strong>Esc</strong> keeps English).';
        }
        if (hindiTypingEnabled && label) {
            label.textContent = hindiTypingMode === 'krutidev'
                ? 'Hindi Typing (Kruti Dev 010): ON'
                : 'Hindi Typing (Barahkhadi): ON';
        }
    }

    function setHindiTypingMode(mode) {
        hindiTypingMode = (mode === 'krutidev') ? 'krutidev' : 'barahkhadi';
        try {
            localStorage.setItem('csc_hindi_typing_mode', hindiTypingMode);
        } catch (e) {}
        barahkhadiState.dismissedKey = null;
        updateHindiModeUi();
        if (lastFocusedTextEl && hindiTypingEnabled) {
            refreshBarahkhadiForElement(lastFocusedTextEl);
        } else {
            hideBarahkhadiSuggestions();
        }
    }

    function toggleHindiTyping(forceState = null) {
        hindiTypingEnabled = (forceState !== null) ? !!forceState : !hindiTypingEnabled;
        const btn = document.getElementById('hindiTypingToggleBtn');
        const label = document.getElementById('hindiTypingLabel');
        const helperBar = document.getElementById('hindiHelperBar');

        if (hindiTypingEnabled) {
            btn.className = 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold border transition shadow-sm bg-orange-600 border-orange-600 text-white';
            helperBar.classList.remove('hidden');
            updateHindiModeUi();
            renderHindiQuickChars();
        } else {
            btn.className = 'inline-flex items-center gap-1.5 px-3 py-2 rounded-xl text-xs sm:text-sm font-bold border transition shadow-sm bg-white dark:bg-slate-800 border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-50';
            label.textContent = 'Hindi Typing: OFF';
            helperBar.classList.add('hidden');
            hideBarahkhadiSuggestions();
        }
    }

    function renderHindiQuickChars() {
        const container = document.getElementById('hindiQuickChars');
        if (!window.HindiBarahkhadi || container.children.length > 0) return;
        const allChars = [
            ...HindiBarahkhadi.HELPER_CHARS.swar,
            ...HindiBarahkhadi.HELPER_CHARS.matra,
            ...HindiBarahkhadi.HELPER_CHARS.extra.slice(0, 14)
        ];
        container.innerHTML = allChars.map(ch =>
            `<button type="button" onmousedown="event.preventDefault()" onclick="insertTextIntoActiveField('${ch}')" class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-orange-200 dark:border-orange-700 hover:bg-orange-100 dark:hover:bg-orange-900/40 font-semibold text-slate-800 dark:text-slate-100">${ch}</button>`
        ).join('');
    }

    function insertTextIntoActiveField(txt) {
        const target = lastFocusedTextEl || document.getElementById('qTextInput');
        if (window.MathSymbolsHelper) {
            window.MathSymbolsHelper.insertAtCursor(target, txt);
        }
    }

    function convertFocusedInputToHindi() {
        const target = lastFocusedTextEl || document.getElementById('qTextInput');
        if (!target || typeof target.value !== 'string') return;
        if (hindiTypingMode === 'krutidev' && window.HindiKrutiDev) {
            target.value = window.HindiKrutiDev.krutiDevToUnicode(target.value);
        } else if (window.HindiBarahkhadi) {
            target.value = window.HindiBarahkhadi.transliterateText(target.value);
        } else {
            return;
        }
        target.dispatchEvent(new Event('input', { bubbles: true }));
        hideBarahkhadiSuggestions();
        target.focus();
    }

    let barahkhadiState = {
        targetEl: null,
        token: '',
        tokenStart: 0,
        tokenEnd: 0,
        candidates: [],
        selectedIdx: 0,
        dismissedKey: null
    };

    function ensureBarahkhadiPopupEl() {
        let popup = document.getElementById('barahkhadiPopup');
        if (!popup) {
            popup = document.createElement('div');
            popup.id = 'barahkhadiPopup';
            popup.className = 'hidden fixed z-[70] max-w-sm rounded-xl bg-white dark:bg-slate-900 border border-orange-300 dark:border-orange-700 shadow-xl p-2 space-y-1.5';
            document.body.appendChild(popup);
        }
        return popup;
    }

    function hideBarahkhadiSuggestions() {
        barahkhadiState.candidates = [];
        barahkhadiState.token = '';
        barahkhadiState.selectedIdx = 0;
        document.getElementById('barahkhadiLivePreview')?.classList.add('hidden');
        document.getElementById('barahkhadiPopup')?.classList.add('hidden');
    }

    function renderBarahkhadiSuggestions() {
        const previewPill = document.getElementById('barahkhadiLivePreview');
        const popup = ensureBarahkhadiPopupEl();
        const { targetEl, token, candidates, selectedIdx } = barahkhadiState;

        if (!hindiTypingEnabled || !targetEl || !token || candidates.length === 0) {
            hideBarahkhadiSuggestions();
            return;
        }

        // 1. Update inline helper bar pills
        if (previewPill) {
            const pillsHtml = candidates.map((cand, idx) => {
                const active = idx === selectedIdx;
                return `<button type="button" onmousedown="event.preventDefault()" onclick="commitBarahkhadiCandidate(${idx}, '')" class="px-1.5 py-0.5 rounded text-xs font-bold transition ${active ? 'bg-orange-600 text-white' : 'bg-orange-50 dark:bg-slate-700 text-slate-800 dark:text-slate-100 hover:bg-orange-100'}">${idx + 1}. ${escapeHtml(cand)}</button>`;
            }).join('');
            previewPill.innerHTML = `<span class="text-[11px] text-orange-700 dark:text-orange-300 mr-1">${escapeHtml(token)} →</span>${pillsHtml}`;
            previewPill.classList.remove('hidden');
        }

        // 2. Render floating popup near active input
        const keepActive = selectedIdx === candidates.length;
        const buttonsHtml = candidates.map((cand, idx) => {
            const active = idx === selectedIdx;
            return `<button type="button" onmousedown="event.preventDefault()" onclick="commitBarahkhadiCandidate(${idx}, ' ')" class="px-2 py-1 rounded-lg text-xs font-bold transition ${active ? 'bg-orange-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-800 text-slate-800 dark:text-slate-100 hover:bg-orange-100 dark:hover:bg-orange-900/40'}"><span class="opacity-70 mr-1">${idx + 1}.</span>${escapeHtml(cand)}</button>`;
        }).join('') + `<button type="button" onmousedown="event.preventDefault()" onclick="commitBarahkhadiCandidate(${candidates.length}, ' ')" class="px-2 py-1 rounded-lg text-[11px] font-semibold transition ${keepActive ? 'bg-slate-700 text-white' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 hover:bg-slate-200'}">Esc: ${escapeHtml(token)}</button>`;

        const hintText = (hindiTypingMode === 'krutidev')
            ? 'Kruti Dev → Space/Enter convert &bull; Esc: raw'
            : '↑↓ pick &bull; Space/Enter &bull; Esc: English';
        popup.innerHTML = `
            <div class="flex items-center justify-between gap-2 text-[10px] text-slate-500 dark:text-slate-400 px-0.5">
                <span><strong>${escapeHtml(token)}</strong></span>
                <span>${hintText}</span>
            </div>
            <div class="flex flex-wrap gap-1">${buttonsHtml}</div>
        `;
        popup.classList.remove('hidden');

        // Position near the target input/textarea within viewport bounds
        const rect = targetEl.getBoundingClientRect();
        const popRect = popup.getBoundingClientRect();
        const spaceBelow = window.innerHeight - rect.bottom;
        const top = (spaceBelow >= popRect.height + 10)
            ? (rect.bottom + 4)
            : Math.max(8, rect.top - popRect.height - 4);
        const left = Math.max(8, Math.min(rect.left, window.innerWidth - popRect.width - 12));
        popup.style.top = top + 'px';
        popup.style.left = left + 'px';
    }

    function commitBarahkhadiCandidate(idx, suffix = '') {
        const { targetEl, token, tokenStart, tokenEnd, candidates } = barahkhadiState;
        if (!targetEl || !token) return;

        const isKeepEnglish = idx >= candidates.length;
        const chosenWord = isKeepEnglish ? token : (candidates[idx] || token);

        if (hindiTypingMode === 'barahkhadi' && !isKeepEnglish && idx > 0 && window.HindiBarahkhadi?.learnWord) {
            window.HindiBarahkhadi.learnWord(token, chosenWord);
        }

        const actualSuffix = (hindiTypingMode === 'barahkhadi' && suffix === '.' && !isKeepEnglish) ? '।' : suffix;
        const val = targetEl.value;
        const beforeToken = val.slice(0, tokenStart);
        const afterToken = val.slice(tokenEnd);
        targetEl.value = beforeToken + chosenWord + actualSuffix + afterToken;

        const nextCaret = beforeToken.length + chosenWord.length + actualSuffix.length;
        targetEl.focus();
        targetEl.setSelectionRange(nextCaret, nextCaret);
        barahkhadiState.dismissedKey = null;
        hideBarahkhadiSuggestions();
        targetEl.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function getHindiTokenBeforeCaret(before) {
        if (hindiTypingMode === 'krutidev' && window.HindiKrutiDev) {
            return before.match(window.HindiKrutiDev.TOKEN_BEFORE_CARET_RE);
        }
        return before.match(/([A-Za-z~]+)$/);
    }

    function getHindiCandidatesForToken(token) {
        if (hindiTypingMode === 'krutidev' && window.HindiKrutiDev) {
            const converted = window.HindiKrutiDev.krutiDevToUnicode(token);
            return converted ? [converted] : [];
        }
        if (!window.HindiBarahkhadi) return [];
        return window.HindiBarahkhadi.getCandidates
            ? window.HindiBarahkhadi.getCandidates(token, 6)
            : [window.HindiBarahkhadi.transliterateWord(token)];
    }

    function refreshBarahkhadiForElement(el) {
        if (!hindiTypingEnabled || !el) return;
        if (el.tagName !== 'TEXTAREA' && !(el.tagName === 'INPUT' && el.type === 'text')) return;
        if (el.dataset.skipBarahkhadi === 'true') return;

        const pos = el.selectionStart ?? el.value.length;
        const endPos = el.selectionEnd ?? pos;
        if (pos !== endPos) {
            hideBarahkhadiSuggestions();
            return;
        }
        const before = el.value.slice(0, pos);
        const m = getHindiTokenBeforeCaret(before);
        if (m && m[1]) {
            const token = m[1];
            const tokenStart = pos - token.length;
            const dismissedKey = tokenStart + ':' + token;
            if (barahkhadiState.dismissedKey === dismissedKey) {
                hideBarahkhadiSuggestions();
                return;
            }
            barahkhadiState.dismissedKey = null;
            barahkhadiState.targetEl = el;
            barahkhadiState.token = token;
            barahkhadiState.tokenStart = tokenStart;
            barahkhadiState.tokenEnd = pos;
            barahkhadiState.candidates = getHindiCandidatesForToken(token);
            barahkhadiState.selectedIdx = 0;
            renderBarahkhadiSuggestions();
        } else {
            barahkhadiState.dismissedKey = null;
            hideBarahkhadiSuggestions();
        }
    }

    function setupBarahkhadiListeners() {
        document.addEventListener('focusin', function (e) {
            const el = e.target;
            if (el && (el.tagName === 'TEXTAREA' || (el.tagName === 'INPUT' && (el.type === 'text' || el.type === 'search')))) {
                lastFocusedTextEl = el;
                if (hindiTypingEnabled) {
                    refreshBarahkhadiForElement(el);
                }
            }
        });

        document.addEventListener('focusout', function (e) {
            if (!e.relatedTarget || !e.relatedTarget.closest('#barahkhadiPopup')) {
                setTimeout(() => {
                    if (!document.activeElement || !document.activeElement.closest('#barahkhadiPopup')) {
                        if (document.activeElement !== barahkhadiState.targetEl) {
                            document.getElementById('barahkhadiPopup')?.classList.add('hidden');
                        }
                    }
                }, 80);
            }
        });

        document.addEventListener('input', function (e) {
            if (!hindiTypingEnabled) return;
            refreshBarahkhadiForElement(e.target);
        });

        document.addEventListener('keydown', function (e) {
            if (!hindiTypingEnabled) return;
            const el = e.target;
            if (!el || (el.tagName !== 'TEXTAREA' && !(el.tagName === 'INPUT' && el.type === 'text'))) return;
            if (el.dataset.skipBarahkhadi === 'true') return;

            const pos = el.selectionStart ?? el.value.length;
            const endPos = el.selectionEnd ?? pos;
            const before = el.value.slice(0, pos);
            const m = getHindiTokenBeforeCaret(before);
            if (!m || !m[1] || pos !== endPos) return;

            const token = m[1];
            const tokenStart = pos - token.length;
            const isPopupActive = barahkhadiState.targetEl === el
                && barahkhadiState.token === token
                && barahkhadiState.candidates.length > 0;

            if (isPopupActive && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
                e.preventDefault();
                const total = barahkhadiState.candidates.length + 1; // +1 for "Keep English"
                barahkhadiState.selectedIdx = (e.key === 'ArrowDown')
                    ? (barahkhadiState.selectedIdx + 1) % total
                    : (barahkhadiState.selectedIdx - 1 + total) % total;
                renderBarahkhadiSuggestions();
                return;
            }

            if (isPopupActive && e.key === 'Escape') {
                e.preventDefault();
                barahkhadiState.dismissedKey = tokenStart + ':' + token;
                hideBarahkhadiSuggestions();
                return;
            }

            if (isPopupActive && e.key === 'Tab') {
                e.preventDefault();
                commitBarahkhadiCandidate(barahkhadiState.selectedIdx, '');
                return;
            }

            const triggerKeys = (hindiTypingMode === 'krutidev')
                ? [' ', 'Enter']
                : [' ', 'Enter', ',', '.', '?', '!', ':', ';', ')'];
            if (!triggerKeys.includes(e.key)) return;

            // If user dismissed popup via Esc for this exact token, let them keep English!
            if (barahkhadiState.dismissedKey === (tokenStart + ':' + token)) {
                barahkhadiState.dismissedKey = null;
                return;
            }

            e.preventDefault();
            if (!isPopupActive) {
                refreshBarahkhadiForElement(el);
            }
            const suffix = (e.key === 'Enter') ? '\n' : e.key;
            commitBarahkhadiCandidate(barahkhadiState.selectedIdx || 0, suffix);
        });
    }

    // -------------------------------------------------------------------------
    // Math Symbols Palette
    // -------------------------------------------------------------------------
    function toggleMathPalette(force = null) {
        const panel = document.getElementById('mathSymbolsPanel');
        const show = (force !== null) ? force : panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !show);
        if (show) {
            renderMathPalette();
        }
    }

    function renderMathPalette() {
        if (!window.MathSymbolsHelper) return;
        const cats = window.MathSymbolsHelper.SYMBOL_CATEGORIES;
        const tabsEl = document.getElementById('mathCategoryTabs');
        const btnsEl = document.getElementById('mathSymbolButtons');

        tabsEl.innerHTML = Object.keys(cats).map(key => {
            const active = key === activeMathCat;
            return `<button type="button" onmousedown="event.preventDefault()" onclick="activeMathCat='${key}'; renderMathPalette();" class="px-2 py-0.5 rounded-md text-[11px] font-bold transition ${active ? 'bg-blue-600 text-white' : 'bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700'}">${escapeHtml(cats[key].label)}</button>`;
        }).join('');

        const syms = cats[activeMathCat]?.symbols || [];
        btnsEl.innerHTML = syms.map(sym =>
            `<button type="button" onmousedown="event.preventDefault()" onclick="insertTextIntoActiveField('${sym}')" class="min-w-[28px] h-7 px-1.5 rounded-md bg-white dark:bg-slate-800 border border-blue-200 dark:border-slate-700 hover:bg-blue-100 dark:hover:bg-blue-900/50 text-sm font-semibold text-slate-900 dark:text-white transition">${escapeHtml(sym)}</button>`
        ).join('');
    }

    // -------------------------------------------------------------------------
    // Per-Question Image Attachment
    // -------------------------------------------------------------------------
    function handleQuestionImageSelect(input) {
        const file = input.files && input.files[0];
        if (!file) return;
        if (!/^image\/(png|jpeg|jpg|webp|gif)$/i.test(file.type)) {
            showToast('Please select a PNG, JPG, WEBP, or GIF image.', 'error');
            input.value = '';
            return;
        }
        const reader = new FileReader();
        reader.onload = function (ev) {
            const img = new Image();
            img.onload = function () {
                const maxW = 900;
                let w = img.naturalWidth || img.width;
                let h = img.naturalHeight || img.height;
                if (w > maxW) {
                    h = Math.round(h * (maxW / w));
                    w = maxW;
                }
                const canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                // Preserve PNG for PNG/GIF diagrams, JPEG for photos
                const isPng = /png|gif/i.test(file.type);
                if (!isPng) {
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                }
                ctx.drawImage(img, 0, 0, w, h);
                const dataUrl = isPng ? canvas.toDataURL('image/png') : canvas.toDataURL('image/jpeg', 0.86);

                pendingQuestionImage = {
                    dataUrl,
                    size: document.getElementById('qImageSize').value || 'medium',
                    caption: document.getElementById('qImageCaption').value.trim()
                };
                showQuestionImagePreview();
            };
            img.src = ev.target.result;
        };
        reader.readAsDataURL(file);
    }

    function showQuestionImagePreview() {
        const wrap = document.getElementById('qImagePreviewWrap');
        const thumb = document.getElementById('qImagePreviewThumb');
        if (pendingQuestionImage && pendingQuestionImage.dataUrl) {
            thumb.src = pendingQuestionImage.dataUrl;
            document.getElementById('qImageSize').value = pendingQuestionImage.size || 'medium';
            document.getElementById('qImageCaption').value = pendingQuestionImage.caption || '';
            wrap.classList.remove('hidden');
        } else {
            thumb.src = '';
            wrap.classList.add('hidden');
        }
    }

    function clearQuestionImage() {
        pendingQuestionImage = null;
        document.getElementById('qImageInput').value = '';
        document.getElementById('qImageCaption').value = '';
        document.getElementById('qImageSize').value = 'medium';
        showQuestionImagePreview();
    }

    // -------------------------------------------------------------------------
    // Question Composer
    // -------------------------------------------------------------------------
    function setComposerMode(mode) {
        composerMode = mode === 'bulk' ? 'bulk' : 'single';
        const singleBtn = document.getElementById('modeSingleBtn');
        const bulkBtn = document.getElementById('modeBulkBtn');
        const singlePanel = document.getElementById('singleQuestionPanel');
        const bulkPanel = document.getElementById('bulkQuestionPanel');

        if (composerMode === 'single') {
            singleBtn.className = 'px-2.5 py-1 rounded-md font-semibold bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm transition';
            bulkBtn.className = 'px-2.5 py-1 rounded-md font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition';
            singlePanel.classList.remove('hidden');
            bulkPanel.classList.add('hidden');
        } else {
            bulkBtn.className = 'px-2.5 py-1 rounded-md font-semibold bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-sm transition';
            singleBtn.className = 'px-2.5 py-1 rounded-md font-semibold text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white transition';
            bulkPanel.classList.remove('hidden');
            singlePanel.classList.add('hidden');
            if (editingQuestionId) {
                cancelEditQuestion();
            }
        }
    }

    function selectQuestionType(type) {
        if (!TYPE_META[type]) type = 'short';
        selectedType = type;

        document.querySelectorAll('.qtype-btn').forEach(btn => {
            const active = btn.dataset.qtype === type;
            btn.className = active
                ? 'qtype-btn text-left px-3 py-2 rounded-xl border text-xs font-bold transition flex items-center justify-between gap-1.5 bg-violet-600 border-violet-600 text-white shadow-sm'
                : 'qtype-btn text-left px-3 py-2 rounded-xl border text-xs font-semibold transition flex items-center justify-between gap-1.5 bg-slate-50 dark:bg-slate-900/60 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-violet-400';
        });

        document.getElementById('mcqOptionsBox').classList.toggle('hidden', type !== 'mcq');
        document.getElementById('matchPairsBox').classList.toggle('hidden', type !== 'match');
        document.getElementById('longOrBox').classList.toggle('hidden', type !== 'long');
        document.getElementById('unseenPassageBox').classList.toggle('hidden', type !== 'unseen_passage');
        document.getElementById('insertBlankBtn').classList.toggle('hidden', type !== 'fill_blank');

        const helpers = {
            mcq: 'Write the question and options. Choose Layout or Tick Box (☐) — remembered for the next MCQ.',
            fill_blank: 'Write the sentence and use _____ or [blank] where the blank should appear.',
            true_false: 'Just write the statement — [ True / False ] is added automatically.',
            match: 'Enter Column A and Column B pairs — rendered as a clean two-column table.',
            very_short: 'Write a one-word / one-sentence question.',
            short: 'Write a brief answer question.',
            long: 'Write a detailed/essay question (plus optional OR choice).',
            unseen_passage: 'Write the passage text and add comprehension sub-questions below it.'
        };
        document.getElementById('qTypeHelperText').textContent = helpers[type] || '';

        const labelMap = {
            match: 'Heading / Instruction (e.g. Match the following:)',
            true_false: 'Statement',
            fill_blank: 'Sentence with Blank',
            unseen_passage: 'Passage Heading / Instruction'
        };
        document.getElementById('qTextLabel').innerHTML = (labelMap[type] || 'Write Question') + ' <span class="text-red-500">*</span>';

        const bulkInput = document.getElementById('bulkTextInput');
        if (bulkInput) {
            bulkInput.placeholder = (type === 'unseen_passage')
                ? "Paste passage first, then --- on a new line, then sub-questions (one per line):\nSolar energy comes from the sun...\n---\nWhat is solar energy?\nName two uses of solar energy."
                : "Write or paste one question per line...\nFor MCQ, separate options with | like:\nWhat is H2O? | Water | Oxygen | Gold | Salt";
        }

        if (!editingQuestionId) {
            const rememberedMarks = paperState.typeMarks[type] ?? TYPE_META[type].default_marks;
            document.getElementById('qMarksInput').value = rememberedMarks;
            document.getElementById('bulkMarksInput').value = rememberedMarks;
            if (type === 'mcq') {
                document.getElementById('mcqLayoutSelect').value = paperState.settings.defaultMcqLayout || 'two_line';
                document.getElementById('mcqOptionBoxToggle').checked = !!paperState.settings.defaultMcqOptionBox;
            }
        }

        if (type === 'match' && document.getElementById('matchPairsContainer').children.length === 0) {
            initDefaultMatchRows();
        }
        if (type === 'unseen_passage' && document.getElementById('passageSubQuestionsContainer').children.length === 0) {
            initDefaultPassageSubQuestions();
        }

        const curText = document.getElementById('qTextInput').value.trim();
        const matchDefEn = 'Match Column A with Column B:';
        const matchDefHi = 'निम्नलिखित का मिलान कीजिए:';
        const passDefEn = 'Read the following passage carefully and answer the questions below:';
        const passDefHi = 'निम्नलिखित गद्यांश को ध्यानपूर्वक पढ़कर प्रश्नों के उत्तर लिखिए:';
        const isAutoPrompt = [matchDefEn, matchDefHi, passDefEn, passDefHi].includes(curText);

        if (type === 'match' && (curText === '' || isAutoPrompt)) {
            document.getElementById('qTextInput').value = paperState.settings.language === 'hi' ? matchDefHi : matchDefEn;
        } else if (type === 'unseen_passage' && (curText === '' || isAutoPrompt)) {
            document.getElementById('qTextInput').value = paperState.settings.language === 'hi' ? passDefHi : passDefEn;
        } else if (type !== 'match' && type !== 'unseen_passage' && isAutoPrompt) {
            document.getElementById('qTextInput').value = '';
        }
    }

    function insertBlankAtCursor() {
        const textarea = document.getElementById('qTextInput');
        if (window.MathSymbolsHelper) {
            window.MathSymbolsHelper.insertAtCursor(textarea, '__________');
        }
    }

    function addMatchPairRow(leftVal = '', rightVal = '') {
        const container = document.getElementById('matchPairsContainer');
        const row = document.createElement('div');
        row.className = 'match-pair-row flex items-center gap-1.5';
        row.innerHTML = `
            <input type="text" placeholder="Column A item" value="${escapeHtml(leftVal)}" class="qp-text-field pair-left w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
            <span class="text-slate-400 text-xs">&harr;</span>
            <input type="text" placeholder="Column B item" value="${escapeHtml(rightVal)}" class="qp-text-field pair-right w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
            <button type="button" onclick="this.parentElement.remove()" class="p-1 text-slate-400 hover:text-red-500" title="Remove row">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        `;
        container.appendChild(row);
        if (window.lucide) lucide.createIcons();
    }

    function initDefaultMatchRows() {
        const container = document.getElementById('matchPairsContainer');
        container.innerHTML = '';
        for (let i = 0; i < 4; i++) addMatchPairRow();
    }

    function addPassageSubQuestionRow(qVal = '', marksVal = '1') {
        const container = document.getElementById('passageSubQuestionsContainer');
        const row = document.createElement('div');
        row.className = 'passage-sq-row flex items-center gap-1.5';
        row.innerHTML = `
            <input type="text" placeholder="Sub-question based on passage..." value="${escapeHtml(qVal)}" class="qp-text-field passage-sq-text flex-1 px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs">
            <input type="number" min="0" step="0.5" value="${escapeHtml(marksVal)}" title="Sub-question marks" oninput="recalcPassageMarksFromSubQuestions()" class="passage-sq-marks w-16 px-2 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-semibold text-center">
            <button type="button" onclick="this.parentElement.remove(); recalcPassageMarksFromSubQuestions();" class="p-1 text-slate-400 hover:text-red-500" title="Remove question">
                <i data-lucide="x" class="w-3.5 h-3.5"></i>
            </button>
        `;
        container.appendChild(row);
        if (window.lucide) lucide.createIcons();
    }

    function initDefaultPassageSubQuestions() {
        const container = document.getElementById('passageSubQuestionsContainer');
        container.innerHTML = '';
        for (let i = 0; i < 3; i++) addPassageSubQuestionRow('', '1');
    }

    function recalcPassageMarksFromSubQuestions() {
        if (selectedType !== 'unseen_passage') return;
        const rows = document.querySelectorAll('#passageSubQuestionsContainer .passage-sq-row');
        let filledSum = 0;
        let hasFilled = false;
        let allSum = 0;
        rows.forEach(row => {
            const txt = row.querySelector('.passage-sq-text').value.trim();
            const m = Math.max(0, parseFloat(row.querySelector('.passage-sq-marks').value || '0') || 0);
            allSum += m;
            if (txt !== '') {
                hasFilled = true;
                filledSum += m;
            }
        });
        const total = hasFilled ? filledSum : allSum;
        if (total > 0) {
            document.getElementById('qMarksInput').value = Number.isInteger(total) ? total : Number(total.toFixed(1));
        }
    }

    function clearSingleQuestionInputs() {
        const isMatch = selectedType === 'match';
        const isPassage = selectedType === 'unseen_passage';
        if (isMatch) {
            document.getElementById('qTextInput').value = paperState.settings.language === 'hi' ? 'निम्नलिखित का मिलान कीजिए:' : 'Match Column A with Column B:';
        } else if (isPassage) {
            document.getElementById('qTextInput').value = paperState.settings.language === 'hi'
                ? 'निम्नलिखित गद्यांश को ध्यानपूर्वक पढ़कर प्रश्नों के उत्तर लिखिए:'
                : 'Read the following passage carefully and answer the questions below:';
        } else {
            document.getElementById('qTextInput').value = '';
        }
        document.getElementById('mcqOptA').value = '';
        document.getElementById('mcqOptB').value = '';
        document.getElementById('mcqOptC').value = '';
        document.getElementById('mcqOptD').value = '';
        document.getElementById('qOrInput').value = '';
        document.getElementById('qPassageInput').value = '';
        clearQuestionImage();
        initDefaultMatchRows();
        initDefaultPassageSubQuestions();
        // Keep the user's updated marks for this question type!
        const rememberedMarks = paperState.typeMarks[selectedType] ?? TYPE_META[selectedType].default_marks;
        document.getElementById('qMarksInput').value = rememberedMarks;
        document.getElementById('mcqLayoutSelect').value = paperState.settings.defaultMcqLayout || 'two_line';
        document.getElementById('mcqOptionBoxToggle').checked = !!paperState.settings.defaultMcqOptionBox;
    }

    function submitSingleQuestion() {
        const text = document.getElementById('qTextInput').value.trim();
        const marks = Math.max(0, parseFloat(document.getElementById('qMarksInput').value || '0') || 0);
        paperState.typeMarks[selectedType] = marks;
        refreshTypeMarksPills();

        let newQ = {
            id: editingQuestionId || generateId(),
            type: selectedType,
            text,
            marks
        };

        if (pendingQuestionImage && pendingQuestionImage.dataUrl) {
            newQ.image = {
                dataUrl: pendingQuestionImage.dataUrl,
                size: document.getElementById('qImageSize').value || 'medium',
                caption: document.getElementById('qImageCaption').value.trim()
            };
        }

        if (selectedType === 'match') {
            const pairs = [];
            document.querySelectorAll('#matchPairsContainer .match-pair-row').forEach(row => {
                const left = row.querySelector('.pair-left').value.trim();
                const right = row.querySelector('.pair-right').value.trim();
                if (left || right) pairs.push({ left, right });
            });
            if (pairs.length === 0 && !newQ.image) {
                showToast('Please add at least one Column A / Column B pair.', 'error');
                return;
            }
            newQ.text = text || (paperState.settings.language === 'hi' ? 'निम्नलिखित का मिलान कीजिए:' : 'Match Column A with Column B:');
            newQ.pairs = pairs;
        } else if (selectedType === 'unseen_passage') {
            const passage = document.getElementById('qPassageInput').value.trim();
            const subQuestions = [];
            document.querySelectorAll('#passageSubQuestionsContainer .passage-sq-row').forEach(row => {
                const sqText = row.querySelector('.passage-sq-text').value.trim();
                const sqMarks = Math.max(0, parseFloat(row.querySelector('.passage-sq-marks').value || '0') || 0);
                if (sqText) {
                    subQuestions.push({
                        text: sqText,
                        marks: Number.isInteger(sqMarks) ? sqMarks : Number(sqMarks.toFixed(1))
                    });
                }
            });
            if (!passage && subQuestions.length === 0 && !newQ.image) {
                showToast('Please enter the unseen passage text or add at least one sub-question.', 'error');
                document.getElementById('qPassageInput').focus();
                return;
            }
            newQ.text = text || (paperState.settings.language === 'hi'
                ? 'निम्नलिखित गद्यांश को ध्यानपूर्वक पढ़कर प्रश्नों के उत्तर लिखिए:'
                : 'Read the following passage carefully and answer the questions below:');
            newQ.passage = passage;
            newQ.subQuestions = subQuestions;
        } else {
            if (!text && !newQ.image) {
                showToast('Please write the question text or attach an image.', 'error');
                document.getElementById('qTextInput').focus();
                return;
            }
        }

        if (selectedType === 'mcq') {
            const options = [
                document.getElementById('mcqOptA').value.trim(),
                document.getElementById('mcqOptB').value.trim(),
                document.getElementById('mcqOptC').value.trim(),
                document.getElementById('mcqOptD').value.trim()
            ].filter(v => v !== '');
            if (options.length < 2) {
                showToast('Please enter at least 2 options for an MCQ question.', 'error');
                document.getElementById('mcqOptA').focus();
                return;
            }
            newQ.options = options;
            newQ.optionLayout = document.getElementById('mcqLayoutSelect').value || 'two_line';
            newQ.showOptionBox = document.getElementById('mcqOptionBoxToggle').checked;
            paperState.settings.defaultMcqLayout = newQ.optionLayout;
            paperState.settings.defaultMcqOptionBox = newQ.showOptionBox;
            setRememberedMcqOptionBox(newQ.showOptionBox);
        }

        if (selectedType === 'long') {
            const orVal = document.getElementById('qOrInput').value.trim();
            if (orVal) newQ.orQuestion = orVal;
        }

        if (editingQuestionId) {
            const idx = paperState.questions.findIndex(q => q.id === editingQuestionId);
            if (idx !== -1) paperState.questions[idx] = newQ;
            showToast('Question updated.');
            cancelEditQuestion();
        } else {
            paperState.questions.push(newQ);
            clearSingleQuestionInputs();
            showToast('Question added under ' + getEffectiveGroupHeading(selectedType) + '.');
        }

        renderOutline();
        persistToLocalStorage();
    }

    function submitBulkQuestions() {
        const raw = document.getElementById('bulkTextInput').value;
        const lines = raw.split(/\r?\n/).map(l => l.trim()).filter(Boolean);
        if (lines.length === 0) {
            showToast('Please enter at least one question line.', 'error');
            return;
        }
        const marks = Math.max(0, parseFloat(document.getElementById('bulkMarksInput').value || '0') || 0);
        paperState.typeMarks[selectedType] = marks;
        refreshTypeMarksPills();

        if (selectedType === 'match') {
            const pairs = [];
            lines.forEach(line => {
                const parts = line.split(/\s*(?:\||->|=>|=)\s*/);
                if (parts.length >= 2) {
                    pairs.push({ left: parts[0].trim(), right: parts.slice(1).join(' ').trim() });
                }
            });
            if (pairs.length === 0) {
                showToast('For Match the Following bulk add, use format: Left Item | Right Item', 'error');
                return;
            }
            paperState.questions.push({
                id: generateId(),
                type: 'match',
                text: paperState.settings.language === 'hi' ? 'निम्नलिखित का मिलान कीजिए:' : 'Match Column A with Column B:',
                marks,
                pairs
            });
            document.getElementById('bulkTextInput').value = '';
            renderOutline();
            persistToLocalStorage();
            showToast(`Added Match the Following table with ${pairs.length} pairs.`);
            return;
        }

        if (selectedType === 'unseen_passage') {
            const sections = raw.split(/\r?\n\s*---+\s*\r?\n/);
            let passageText = '';
            let sqLines = [];
            if (sections.length >= 2) {
                passageText = sections[0].trim();
                sqLines = sections.slice(1).join('\n').split(/\r?\n/).map(l => l.trim()).filter(Boolean);
            } else {
                const paraSplit = raw.trim().split(/\r?\n\s*\r?\n/);
                if (paraSplit.length >= 2) {
                    passageText = paraSplit[0].trim();
                    sqLines = paraSplit.slice(1).join('\n').split(/\r?\n/).map(l => l.trim()).filter(Boolean);
                } else {
                    passageText = raw.trim();
                }
            }
            const subQuestions = sqLines.map(l => ({
                text: l.replace(/^(?:Q\.?\s*\d+[\.\):]|प्र\.?\s*\d+[\.\):]|\([ivx]+\)|\([a-z]\)|\d+[\.\)])\s*/i, '').trim(),
                marks: 0
            })).filter(sq => sq.text !== '');

            paperState.questions.push({
                id: generateId(),
                type: 'unseen_passage',
                text: paperState.settings.language === 'hi'
                    ? 'निम्नलिखित गद्यांश को ध्यानपूर्वक पढ़कर प्रश्नों के उत्तर लिखिए:'
                    : 'Read the following passage carefully and answer the questions below:',
                marks,
                passage: passageText,
                subQuestions
            });
            document.getElementById('bulkTextInput').value = '';
            renderOutline();
            persistToLocalStorage();
            showToast(`Added Unseen Passage with ${subQuestions.length} sub-question(s).`);
            return;
        }

        let added = 0;
        const defaultLayout = paperState.settings.defaultMcqLayout || 'two_line';
        const defaultOptionBox = !!paperState.settings.defaultMcqOptionBox;
        lines.forEach(line => {
            let cleaned = line.replace(/^(?:Q\.?\s*\d+[\.\):]|प्र\.?\s*\d+[\.\):]|\d+[\.\)])\s*/i, '').trim();
            if (!cleaned) return;
            if (selectedType === 'mcq') {
                const parts = cleaned.split('|').map(p => p.trim()).filter(Boolean);
                paperState.questions.push({
                    id: generateId(),
                    type: 'mcq',
                    text: parts[0],
                    marks,
                    optionLayout: defaultLayout,
                    showOptionBox: defaultOptionBox,
                    options: parts.length >= 3 ? parts.slice(1) : ['Option A', 'Option B', 'Option C', 'Option D']
                });
                added++;
            } else {
                paperState.questions.push({
                    id: generateId(),
                    type: selectedType,
                    text: cleaned,
                    marks
                });
                added++;
            }
        });

        if (added > 0) {
            document.getElementById('bulkTextInput').value = '';
            renderOutline();
            persistToLocalStorage();
            showToast(`Added ${added} question(s).`);
        }
    }

    function editQuestion(id) {
        const q = paperState.questions.find(item => item.id === id);
        if (!q) return;

        setComposerMode('single');
        editingQuestionId = id;
        selectQuestionType(q.type);

        document.getElementById('composerHeading').textContent = 'Edit Question';
        document.getElementById('addQuestionBtnLabel').textContent = 'Update Question';
        document.getElementById('cancelEditBtn').classList.remove('hidden');

        document.getElementById('qTextInput').value = q.text || '';
        document.getElementById('qMarksInput').value = q.marks ?? 1;

        if (q.image && q.image.dataUrl) {
            pendingQuestionImage = Object.assign({}, q.image);
            showQuestionImagePreview();
        } else {
            clearQuestionImage();
        }

        if (q.type === 'mcq') {
            const opts = q.options || [];
            document.getElementById('mcqOptA').value = opts[0] || '';
            document.getElementById('mcqOptB').value = opts[1] || '';
            document.getElementById('mcqOptC').value = opts[2] || '';
            document.getElementById('mcqOptD').value = opts[3] || '';
            document.getElementById('mcqLayoutSelect').value = q.optionLayout || 'two_line';
            document.getElementById('mcqOptionBoxToggle').checked = !!q.showOptionBox;
        } else if (q.type === 'match') {
            const container = document.getElementById('matchPairsContainer');
            container.innerHTML = '';
            (q.pairs || []).forEach(p => addMatchPairRow(p.left, p.right));
            if (container.children.length === 0) initDefaultMatchRows();
        } else if (q.type === 'long') {
            document.getElementById('qOrInput').value = q.orQuestion || '';
        } else if (q.type === 'unseen_passage') {
            document.getElementById('qPassageInput').value = q.passage || '';
            const sqContainer = document.getElementById('passageSubQuestionsContainer');
            sqContainer.innerHTML = '';
            (q.subQuestions || []).forEach(sq => addPassageSubQuestionRow(sq.text || '', sq.marks ?? 0));
            if (sqContainer.children.length === 0) initDefaultPassageSubQuestions();
        }

        document.getElementById('qTextInput').focus();
        document.getElementById('composerHeading').scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function cancelEditQuestion() {
        editingQuestionId = null;
        document.getElementById('composerHeading').textContent = 'Add Question';
        document.getElementById('addQuestionBtnLabel').textContent = 'Add Question';
        document.getElementById('cancelEditBtn').classList.add('hidden');
        clearSingleQuestionInputs();
    }

    function deleteQuestion(id) {
        paperState.questions = paperState.questions.filter(q => q.id !== id);
        if (editingQuestionId === id) cancelEditQuestion();
        renderOutline();
        persistToLocalStorage();
    }

    function moveQuestionWithinGroup(id, direction) {
        const q = paperState.questions.find(item => item.id === id);
        if (!q) return;
        const sameTypeIndices = [];
        paperState.questions.forEach((item, idx) => {
            if (item.type === q.type) sameTypeIndices.push(idx);
        });
        const currentPos = paperState.questions.findIndex(item => item.id === id);
        const posInGroup = sameTypeIndices.indexOf(currentPos);
        const targetGroupPos = posInGroup + direction;
        if (targetGroupPos < 0 || targetGroupPos >= sameTypeIndices.length) return;

        const swapIdx = sameTypeIndices[targetGroupPos];
        const temp = paperState.questions[currentPos];
        paperState.questions[currentPos] = paperState.questions[swapIdx];
        paperState.questions[swapIdx] = temp;

        renderOutline();
        persistToLocalStorage();
    }

    // -------------------------------------------------------------------------
    // Custom Group Headings, Instructions & Group Ordering (No forced SECTION!)
    // -------------------------------------------------------------------------
    function getDefaultGroupHeading(typeKey) {
        const meta = TYPE_META[typeKey];
        if (!meta) return '';
        return (paperState.settings.language === 'hi') ? meta.hi_title : meta.section_title;
    }

    function getDefaultGroupInstruction(typeKey) {
        const meta = TYPE_META[typeKey];
        if (!meta) return '';
        return (paperState.settings.language === 'hi') ? meta.hi_instruction : meta.instruction;
    }

    function getEffectiveGroupHeading(typeKey) {
        const custom = paperState.groupMeta?.[typeKey];
        if (custom && typeof custom.heading === 'string') {
            return custom.heading.trim() || getDefaultGroupHeading(typeKey);
        }
        return getDefaultGroupHeading(typeKey);
    }

    function updateGroupCustomMeta(typeKey, field, value) {
        if (!paperState.groupMeta[typeKey]) {
            paperState.groupMeta[typeKey] = {
                heading: getDefaultGroupHeading(typeKey),
                instruction: getDefaultGroupInstruction(typeKey),
                customMarksLabel: ''
            };
        }
        paperState.groupMeta[typeKey][field] = value;
        persistToLocalStorage();
        // Update summary badge without blowing away active input focus
        const arranged = arrangePaperClient();
        document.getElementById('summaryStatsBadge').textContent = `${arranged.groups.length} Group(s) • ${arranged.totalQuestions} Question(s) • ${arranged.maxMarks} Marks`;
    }

    function applyInstructionPhrase(typeKey, phrase) {
        if (!paperState.groupMeta[typeKey]) {
            paperState.groupMeta[typeKey] = {
                heading: getDefaultGroupHeading(typeKey),
                instruction: getDefaultGroupInstruction(typeKey),
                customMarksLabel: ''
            };
        }
        paperState.groupMeta[typeKey].instruction = phrase;
        renderOutline();
        persistToLocalStorage();
    }

    function moveGroupOrder(typeKey, direction) {
        const activeTypes = arrangePaperClient().groups.map(g => g.type);
        const idxInActive = activeTypes.indexOf(typeKey);
        const targetActiveIdx = idxInActive + direction;
        if (targetActiveIdx < 0 || targetActiveIdx >= activeTypes.length) return;

        const swapType = activeTypes[targetActiveIdx];
        const order = [...(paperState.groupOrder || TYPE_ORDER)];
        const i1 = order.indexOf(typeKey);
        const i2 = order.indexOf(swapType);
        if (i1 !== -1 && i2 !== -1) {
            order[i1] = swapType;
            order[i2] = typeKey;
            paperState.groupOrder = order;
            renderOutline();
            persistToLocalStorage();
        }
    }

    function normalizeBlankText(text) {
        return String(text || '')
            .replace(/\[blank\]|\(blank\)|____|___/gi, '__________')
            .replace(/_{4,}/g, '__________');
    }

    function formatDateReadable(raw) {
        if (!raw) return '';
        if (/^\d{4}-\d{2}-\d{2}$/.test(raw)) {
            const [y, m, d] = raw.split('-').map(Number);
            const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            return `${String(d).padStart(2, '0')} ${months[m - 1] || ''} ${y}`;
        }
        return raw;
    }

    function arrangePaperClient() {
        const grouped = {};
        TYPE_ORDER.forEach(t => grouped[t] = []);
        paperState.questions.forEach(q => {
            const t = TYPE_META[q.type] ? q.type : 'short';
            grouped[t].push(q);
        });

        const order = [];
        (paperState.groupOrder || TYPE_ORDER).forEach(t => {
            if (TYPE_META[t] && !order.includes(t)) order.push(t);
        });
        TYPE_ORDER.forEach(t => {
            if (!order.includes(t)) order.push(t);
        });

        const lang = paperState.settings.language === 'hi' ? 'hi' : 'en';
        const labels = PAPER_LABELS[lang];

        let globalQNum = 1;
        let calculatedMarks = 0;
        let totalQuestions = 0;
        const groups = [];

        order.forEach(typeKey => {
            const list = grouped[typeKey];
            if (!list || list.length === 0) return;

            const custom = paperState.groupMeta?.[typeKey] || {};
            const heading = ('heading' in custom) ? String(custom.heading).trim() : getDefaultGroupHeading(typeKey);
            const instruction = ('instruction' in custom) ? String(custom.instruction).trim() : getDefaultGroupInstruction(typeKey);
            const customMarksLabel = String(custom.customMarksLabel || '').trim();

            let groupMarks = 0;
            let localQNum = 1;
            const items = list.map(q => {
                const num = paperState.settings.numberingStyle === 'section' ? localQNum : globalQNum;
                localQNum++;
                globalQNum++;
                totalQuestions++;
                const m = Number(q.marks) || 0;
                groupMarks += m;
                return Object.assign({}, q, {
                    number: num,
                    displayText: typeKey === 'fill_blank' ? normalizeBlankText(q.text) : q.text
                });
            });

            calculatedMarks += groupMarks;
            groups.push({
                type: typeKey,
                title: heading || getDefaultGroupHeading(typeKey),
                instruction,
                customMarksLabel,
                totalMarks: Number.isInteger(groupMarks) ? groupMarks : Number(groupMarks.toFixed(1)),
                questions: items
            });
        });

        const maxMarks = (paperState.marksMode === 'manual' && paperState.manualMaxMarks > 0)
            ? paperState.manualMaxMarks
            : calculatedMarks;

        const instrLines = String(paperState.instructions || '')
            .split(/\r?\n/)
            .map(s => s.trim())
            .filter(Boolean);

        return {
            schoolName: (paperState.schoolName || '').trim() || 'School / Institution Name',
            schoolSubtitle: (paperState.schoolSubtitle || '').trim(),
            examTitle: (paperState.examTitle || '').trim() || 'Examination Question Paper',
            subject: (paperState.subject || '').trim(),
            classGrade: (paperState.classGrade || '').trim(),
            examDate: formatDateReadable(paperState.examDate),
            timeAllowed: (paperState.timeAllowed || '').trim(),
            maxMarks,
            calculatedMarks,
            totalQuestions,
            instructions: instrLines,
            labels,
            groups
        };
    }

    function renderOutline() {
        const arranged = arrangePaperClient();
        const container = document.getElementById('arrangedOutlineContainer');
        const statsBadge = document.getElementById('summaryStatsBadge');
        const autoMarksBadge = document.getElementById('autoMarksBadge');
        const manualMarksInput = document.getElementById('manualMaxMarks');

        statsBadge.textContent = `${arranged.groups.length} Group(s) • ${arranged.totalQuestions} Question(s) • ${arranged.maxMarks} Marks`;
        if (paperState.marksMode !== 'manual') {
            manualMarksInput.value = arranged.calculatedMarks;
            autoMarksBadge.textContent = 'Auto';
        } else {
            autoMarksBadge.textContent = `Calc: ${arranged.calculatedMarks}`;
        }

        if (arranged.totalQuestions === 0) {
            container.innerHTML = `
                <div class="text-center py-12 px-4 text-slate-400">
                    <i data-lucide="file-plus-2" class="w-12 h-12 mx-auto mb-3 opacity-50"></i>
                    <h3 class="text-base font-bold text-slate-700 dark:text-slate-300">No Questions Added Yet</h3>
                    <p class="text-xs text-slate-500 mt-1 max-w-sm mx-auto">
                        Select a question type on the left and write your question. You can customize every group's heading (like "Do any 4"), attach images, use Math symbols, or type Hindi using Barahkhadi.
                    </p>
                    <div class="mt-4 flex flex-wrap justify-center gap-2">
                        <button type="button" onclick="loadSamplePaper('classic')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-violet-50 dark:bg-violet-950/60 text-violet-700 dark:text-violet-300 border border-violet-200 dark:border-violet-800 hover:bg-violet-100 transition">Classic (Science)</button>
                        <button type="button" onclick="loadSamplePaper('modern')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800 hover:bg-blue-100 transition">Modern (Maths)</button>
                        <button type="button" onclick="loadSamplePaper('boxed')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-300 dark:border-slate-600 hover:bg-slate-200 transition">Boxed (Social Sci)</button>
                        <button type="button" onclick="loadSamplePaper('compact')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-cyan-50 dark:bg-cyan-950/60 text-cyan-700 dark:text-cyan-300 border border-cyan-200 dark:border-cyan-800 hover:bg-cyan-100 transition">Compact (Unit Test)</button>
                        <button type="button" onclick="loadSamplePaper('primary')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 border border-teal-200 dark:border-teal-800 hover:bg-teal-100 transition">Primary (Kids)</button>
                        <button type="button" onclick="loadSamplePaper('english')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 hover:bg-emerald-100 transition">English Passage</button>
                        <button type="button" onclick="loadSamplePaper('hindi')" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-semibold bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800 hover:bg-orange-100 transition">Hindi Paper</button>
                    </div>
                </div>
            `;
            if (window.lucide) lucide.createIcons();
            return;
        }

        const isHi = paperState.settings.language === 'hi';
        const optLetters = isHi ? ['अ', 'ब', 'स', 'द', 'इ', 'फ'] : ['a', 'b', 'c', 'd', 'e', 'f'];
        const romans = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];
        const quickPhrases = isHi
            ? ['किन्हीं 4 प्रश्नों के उत्तर दीजिए।', 'किन्हीं 5 प्रश्नों को हल कीजिए।', 'सभी प्रश्न अनिवार्य हैं।']
            : ['Do any 4 questions.', 'Attempt any 5.', 'Answer all questions.'];

        let html = '';
        arranged.groups.forEach((grp, grpIdx) => {
            html += `
                <div class="rounded-xl border border-slate-200 dark:border-slate-700 overflow-hidden">
                    <div class="p-3.5 bg-slate-100 dark:bg-slate-900/70 border-b border-slate-200 dark:border-slate-700 space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex-1 min-w-[200px] flex items-center gap-2">
                                <input type="text" value="${escapeHtml(grp.title)}"
                                       oninput="updateGroupCustomMeta('${grp.type}', 'heading', this.value)"
                                       placeholder="Custom heading line..."
                                       class="qp-text-field w-full px-2.5 py-1.5 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs sm:text-sm font-bold text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-violet-500">
                            </div>
                            <div class="flex items-center gap-1.5">
                                <input type="text" value="${escapeHtml(grp.customMarksLabel)}"
                                       oninput="updateGroupCustomMeta('${grp.type}', 'customMarksLabel', this.value)"
                                       placeholder="${grp.totalMarks} ${escapeHtml(arranged.labels.marks)}"
                                       title="Optional custom marks label (e.g. 4 x 2 = 8)"
                                       class="w-24 px-2 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-xs font-semibold text-center text-violet-700 dark:text-violet-300">
                                <button type="button" onclick="moveGroupOrder('${grp.type}', -1)" ${grpIdx === 0 ? 'disabled' : ''} class="p-1 rounded hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-500 disabled:opacity-30" title="Move Group Up">
                                    <i data-lucide="chevrons-up" class="w-4 h-4"></i>
                                </button>
                                <button type="button" onclick="moveGroupOrder('${grp.type}', 1)" ${grpIdx === arranged.groups.length - 1 ? 'disabled' : ''} class="p-1 rounded hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-500 disabled:opacity-30" title="Move Group Down">
                                    <i data-lucide="chevrons-down" class="w-4 h-4"></i>
                                </button>
                            </div>
                        </div>
                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                            <input type="text" value="${escapeHtml(grp.instruction)}"
                                   oninput="updateGroupCustomMeta('${grp.type}', 'instruction', this.value)"
                                   placeholder="Sub-heading / instruction (e.g. Do any 4 questions...)"
                                   class="qp-text-field flex-1 px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-[11px] sm:text-xs italic text-slate-600 dark:text-slate-300">
                            <div class="flex flex-wrap gap-1 shrink-0">
                                ${quickPhrases.map(ph => `<button type="button" onclick="applyInstructionPhrase('${grp.type}', '${escapeHtml(ph)}')" class="px-2 py-0.5 rounded bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:border-violet-400 text-[10px] font-semibold text-slate-600 dark:text-slate-300">+ ${escapeHtml(ph.replace(/\.$/, ''))}</button>`).join('')}
                            </div>
                        </div>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/60 bg-white dark:bg-slate-800/40">
            `;

            grp.questions.forEach((q, idxInSec) => {
                let subHtml = '';
                if (q.image && q.image.dataUrl) {
                    subHtml += `<div class="mt-2 pl-6"><img src="${escapeHtml(q.image.dataUrl)}" alt="Question figure" class="max-h-24 rounded-lg border border-slate-200 dark:border-slate-700 bg-white object-contain">${q.image.caption ? `<div class="text-[11px] italic text-slate-500 mt-0.5">${escapeHtml(q.image.caption)}</div>` : ''}</div>`;
                }
                if (q.type === 'mcq' && Array.isArray(q.options) && q.options.length > 0) {
                    const layoutLabel = q.optionLayout === 'single_line' ? '1-line' : (q.optionLayout === 'vertical' ? 'vertical' : '2-line');
                    const gridCls = q.optionLayout === 'single_line' ? 'flex flex-wrap gap-x-4 gap-y-1' : (q.optionLayout === 'vertical' ? 'flex flex-col gap-0.5' : 'grid grid-cols-1 sm:grid-cols-2 gap-1');
                    const boxOutlineHtml = q.showOptionBox
                        ? `<span class="inline-block w-2.5 h-2.5 border border-slate-500 dark:border-slate-400 rounded-[2px] align-middle mr-1"></span>`
                        : '';
                    subHtml += `<div class="${gridCls} mt-1.5 pl-6 text-xs text-slate-600 dark:text-slate-300">`
                        + q.options.map((o, oi) => `<div>${boxOutlineHtml}<span class="font-semibold">(${optLetters[oi] || (oi + 1)})</span> ${escapeHtml(o)}</div>`).join('')
                        + `</div><div class="pl-6 mt-0.5 text-[10px] text-slate-400">MCQ layout: ${layoutLabel}${q.showOptionBox ? ' • Tick Box' : ''}</div>`;
                } else if (q.type === 'true_false') {
                    subHtml += `<div class="pl-6 mt-1"><span class="inline-block px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-[11px] font-semibold text-slate-600 dark:text-slate-300">[ ${escapeHtml(arranged.labels.true_false)} ]</span></div>`;
                } else if (q.type === 'match' && Array.isArray(q.pairs)) {
                    subHtml += `<div class="mt-2 pl-6 grid grid-cols-2 gap-1.5 text-xs text-slate-600 dark:text-slate-300">`
                        + q.pairs.map((p, pi) => `<div class="bg-slate-50 dark:bg-slate-900/50 px-2 py-1 rounded border border-slate-200 dark:border-slate-700">${romans[pi] || (pi + 1)}. ${escapeHtml(p.left)}</div><div class="bg-slate-50 dark:bg-slate-900/50 px-2 py-1 rounded border border-slate-200 dark:border-slate-700">(${optLetters[pi] || (pi + 1)}) ${escapeHtml(p.right)}</div>`).join('')
                        + `</div>`;
                } else if (q.type === 'long' && q.orQuestion) {
                    subHtml += `<div class="pl-6 mt-1.5 text-xs text-slate-500 dark:text-slate-400"><span class="font-bold">${escapeHtml(arranged.labels.or)}:</span> ${escapeHtml(q.orQuestion)}</div>`;
                } else if (q.type === 'unseen_passage') {
                    if (q.passage) {
                        subHtml += `<div class="ml-6 mt-2 p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 border-l-4 border-l-violet-500 text-xs text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">${escapeHtml(q.passage)}</div>`;
                    }
                    if (Array.isArray(q.subQuestions) && q.subQuestions.length > 0) {
                        subHtml += `<div class="pl-6 mt-2 space-y-1 text-xs text-slate-700 dark:text-slate-200">`
                            + q.subQuestions.map((sq, sqIdx) => `<div class="flex items-start justify-between gap-2"><span><span class="font-semibold">(${romans[sqIdx] || (sqIdx + 1)})</span> ${escapeHtml(sq.text)}</span>${sq.marks ? `<span class="text-[11px] font-semibold text-slate-500 shrink-0">[${sq.marks}]</span>` : ''}</div>`).join('')
                            + `</div>`;
                    }
                }

                html += `
                    <div class="p-3.5 hover:bg-slate-50 dark:hover:bg-slate-800/80 transition flex items-start justify-between gap-3">
                        <div class="flex-1 min-w-0">
                            <div class="text-xs sm:text-sm text-slate-900 dark:text-white leading-snug">
                                <span class="font-bold text-violet-700 dark:text-violet-400 mr-1">${escapeHtml(arranged.labels.q_prefix)}${q.number}.</span>
                                <span>${escapeHtml(q.displayText)}</span>
                            </div>
                            ${subHtml}
                        </div>
                        <div class="flex items-center gap-1 shrink-0">
                            <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-[11px] font-bold text-slate-700 dark:text-slate-200 mr-1">[${q.marks}]</span>
                            <button type="button" onclick="moveQuestionWithinGroup('${q.id}', -1)" ${idxInSec === 0 ? 'disabled' : ''} class="p-1 rounded hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-500 disabled:opacity-30" title="Move Up">
                                <i data-lucide="arrow-up" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" onclick="moveQuestionWithinGroup('${q.id}', 1)" ${idxInSec === grp.questions.length - 1 ? 'disabled' : ''} class="p-1 rounded hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-500 disabled:opacity-30" title="Move Down">
                                <i data-lucide="arrow-down" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" onclick="editQuestion('${q.id}')" class="p-1 rounded hover:bg-blue-100 dark:hover:bg-blue-900/40 text-blue-600 dark:text-blue-400" title="Edit">
                                <i data-lucide="edit-3" class="w-3.5 h-3.5"></i>
                            </button>
                            <button type="button" onclick="deleteQuestion('${q.id}')" class="p-1 rounded hover:bg-red-100 dark:hover:bg-red-900/40 text-red-600 dark:text-red-400" title="Delete">
                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                            </button>
                        </div>
                    </div>
                `;
            });

            html += `</div></div>`;
        });

        container.innerHTML = html;
        if (window.lucide) lucide.createIcons();
    }

    /**
     * Build the inner formatted paper HTML matching the selected template.
     */
    function buildPaperInnerHtml(arranged) {
        const tpl = paperState.settings.template || 'classic';
        const isHi = paperState.settings.language === 'hi';
        const labels = arranged.labels;
        const optLetters = isHi ? ['अ', 'ब', 'स', 'द', 'इ', 'फ'] : ['a', 'b', 'c', 'd', 'e', 'f'];
        const romans = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii', 'ix', 'x'];

        const accentColor = (tpl === 'modern') ? '#312e81' : ((tpl === 'primary') ? '#0f766e' : '#0f172a');
        const grpBg = (tpl === 'modern') ? '#eef2ff' : ((tpl === 'primary') ? '#f0fdfa' : '#f1f5f9');
        const grpBorder = (tpl === 'modern') ? '#4338ca' : ((tpl === 'primary') ? '#0d9488' : '#334155');
        const headerStyle = (tpl === 'modern')
            ? 'text-align:left; border-left:4px solid #3730a3; padding-left:12px; margin-bottom:10px;'
            : (tpl === 'primary'
                ? 'text-align:center; background:#f0fdfa; border:1px solid #99f6e4; border-radius:10px; padding:10px 14px; margin-bottom:10px;'
                : 'text-align:center; margin-bottom:10px;');
        const metaStyle = (tpl === 'boxed')
            ? 'border:1px solid #334155; padding:6px 10px; margin:10px 0 12px; font-weight:bold; font-size:0.9em;'
            : 'border-top:2px solid #0f172a; border-bottom:2px solid #0f172a; padding:6px 0; margin:10px 0 12px; font-weight:bold; font-size:0.9em;';
        const outerWrapperStyle = (tpl === 'boxed') ? 'border:1.5px solid #1e293b; padding:14px 16px;' : '';
        const qGap = (tpl === 'compact') ? '5px' : '9px';
        const grpGap = (tpl === 'compact') ? '10px' : '16px';

        const metaRow1Items = [
            arranged.classGrade ? `<span>${escapeHtml(labels.class)}: ${escapeHtml(arranged.classGrade)}</span>` : '',
            arranged.subject ? `<span>${escapeHtml(labels.subject)}: ${escapeHtml(arranged.subject)}</span>` : '',
            arranged.examDate ? `<span>${escapeHtml(labels.date)}: ${escapeHtml(arranged.examDate)}</span>` : ''
        ].filter(Boolean);

        let html = `<div class="sheet-inner" style="${outerWrapperStyle}">`;
        html += `
            <div style="${headerStyle}">
                <div style="font-size:1.45em; font-weight:bold; ${isHi ? '' : 'text-transform:uppercase;'} letter-spacing:0.4px; color:${accentColor};">${escapeHtml(arranged.schoolName)}</div>
                ${arranged.schoolSubtitle ? `<div style="font-size:0.86em; color:#475569; margin-top:2px;">${escapeHtml(arranged.schoolSubtitle)}</div>` : ''}
                <div style="font-size:1.12em; font-weight:bold; margin-top:4px;">${escapeHtml(arranged.examTitle)}</div>
            </div>

            <div style="${metaStyle}">
                ${metaRow1Items.length > 0 ? `
                    <div style="display:flex; justify-content:space-between; gap:10px; margin-bottom:3px; flex-wrap:wrap;">
                        ${metaRow1Items.join('')}
                    </div>
                ` : ''}
                <div style="display:flex; justify-content:space-between; gap:10px; flex-wrap:wrap;">
                    <span>${arranged.timeAllowed ? escapeHtml(labels.time) + ': ' + escapeHtml(arranged.timeAllowed) : ''}</span>
                    <span>${escapeHtml(labels.max_marks)}: ${escapeHtml(arranged.maxMarks)}</span>
                </div>
            </div>
        `;

        if (paperState.settings.showStudentInfo) {
            html += `
                <div style="display:flex; justify-content:space-between; gap:12px; margin:10px 0; font-size:0.9em; color:#334155;">
                    <span>${escapeHtml(labels.student_name)}: ___________________________</span>
                    <span>${escapeHtml(labels.roll_no)}: ______________</span>
                </div>
            `;
        }

        if (arranged.instructions.length > 0) {
            html += `
                <div style="border-bottom:1px solid #cbd5e1; padding-bottom:8px; margin-bottom:14px;">
                    <div style="font-weight:bold; font-size:0.94em; margin-bottom:3px; color:${accentColor};">${escapeHtml(labels.instructions)}:</div>
                    <ol style="margin:0; padding-left:20px; font-size:0.88em; color:#334155; font-style:italic;">
                        ${arranged.instructions.map(inst => `<li>${escapeHtml(inst.replace(/^\d+[\.\)]\s*/, ''))}</li>`).join('')}
                    </ol>
                </div>
            `;
        }

        arranged.groups.forEach(grp => {
            const marksLabel = grp.customMarksLabel ? `[${grp.customMarksLabel}]` : `[${grp.totalMarks} ${labels.marks}]`;
            html += `
                <div style="margin-bottom:${grpGap};">
                    <div style="display:flex; justify-content:space-between; align-items:center; background:${grpBg}; border-bottom:1.5px solid ${grpBorder}; padding:4px 8px; font-weight:bold; margin-bottom:5px; color:${accentColor}; break-after:avoid; page-break-after:avoid;">
                        <span>${escapeHtml(grp.title)}</span>
                        ${paperState.settings.showSectionMarks ? `<span>${escapeHtml(marksLabel)}</span>` : ''}
                    </div>
                    ${grp.instruction ? `<div style="font-style:italic; font-size:0.88em; color:#475569; margin-bottom:7px; break-after:avoid; page-break-after:avoid;">${escapeHtml(grp.instruction)}</div>` : ''}
            `;

            grp.questions.forEach(q => {
                const marksText = paperState.settings.showMarks ? `[${q.marks}]` : '';
                const rightCol = q.type === 'true_false'
                    ? `[ ${escapeHtml(labels.true_false)} ]${marksText ? ' &nbsp;' + marksText : ''}`
                    : marksText;

                const qBreakStyle = q.type === 'unseen_passage'
                    ? 'break-inside:auto; page-break-inside:auto;'
                    : 'break-inside:avoid; page-break-inside:avoid;';

                html += `
                    <div class="q-block" style="margin-bottom:${qGap}; ${qBreakStyle}">
                        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px;">
                            <div style="flex:1;"><strong>${escapeHtml(labels.q_prefix)}${q.number}.</strong> ${escapeHtml(q.displayText)}</div>
                            ${rightCol ? `<div style="font-weight:bold; white-space:nowrap; font-size:0.9em; color:#334155;">${rightCol}</div>` : ''}
                        </div>
                `;

                if (q.image && q.image.dataUrl) {
                    const imgW = q.image.size === 'small' ? '160px' : (q.image.size === 'large' ? '420px' : '280px');
                    html += `
                        <div style="margin:6px 0 6px 24px;">
                            <img src="${escapeHtml(q.image.dataUrl)}" alt="Question diagram" style="display:block; max-width:${imgW}; width:100%; height:auto; border:1px solid #e2e8f0; border-radius:4px;">
                            ${q.image.caption ? `<div style="font-size:0.82em; font-style:italic; color:#475569; margin-top:2px;">${escapeHtml(q.image.caption)}</div>` : ''}
                        </div>
                    `;
                }

                if (q.type === 'mcq' && Array.isArray(q.options) && q.options.length > 0) {
                    const layout = q.optionLayout || 'two_line';
                    const tickBoxHtml = q.showOptionBox
                        ? `<span style="display:inline-block; width:10px; height:10px; border:1.2px solid #334155; border-radius:1.5px; margin-right:5px; vertical-align:-1px;"></span>`
                        : '';
                    if (layout === 'single_line') {
                        html += `
                            <div style="display:flex; flex-wrap:wrap; gap:4px 20px; margin:4px 0 6px 24px; font-size:0.93em;">
                                ${q.options.map((opt, idx) => `<span>${tickBoxHtml}(${optLetters[idx] || (idx + 1)}) ${escapeHtml(opt)}</span>`).join('')}
                            </div>
                        `;
                    } else if (layout === 'vertical') {
                        html += `
                            <div style="display:flex; flex-direction:column; gap:2px; margin:4px 0 6px 24px; font-size:0.93em;">
                                ${q.options.map((opt, idx) => `<div>${tickBoxHtml}(${optLetters[idx] || (idx + 1)}) ${escapeHtml(opt)}</div>`).join('')}
                            </div>
                        `;
                    } else {
                        html += `
                            <div style="display:grid; grid-template-columns:repeat(2, minmax(0, 1fr)); gap:3px 18px; margin:4px 0 6px 24px; font-size:0.93em;">
                                ${q.options.map((opt, idx) => `<div>${tickBoxHtml}(${optLetters[idx] || (idx + 1)}) ${escapeHtml(opt)}</div>`).join('')}
                            </div>
                        `;
                    }
                }

                if (q.type === 'match' && Array.isArray(q.pairs) && q.pairs.length > 0) {
                    html += `
                        <table class="match-table" style="width:calc(100% - 24px); margin:6px 0 8px 24px; border-collapse:collapse; font-size:0.9em;">
                            <thead>
                                <tr>
                                    <th style="border:1px solid #94a3b8; background:#f8fafc; padding:4px 10px; text-align:left; width:50%;">${escapeHtml(labels.col_a)}</th>
                                    <th style="border:1px solid #94a3b8; background:#f8fafc; padding:4px 10px; text-align:left; width:50%;">${escapeHtml(labels.col_b)}</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${q.pairs.map((p, idx) => `
                                    <tr>
                                        <td style="border:1px solid #94a3b8; padding:4px 10px;">${romans[idx] || (idx + 1)}. ${escapeHtml(p.left)}</td>
                                        <td style="border:1px solid #94a3b8; padding:4px 10px;">(${optLetters[idx] || (idx + 1)}) ${escapeHtml(p.right)}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    `;
                }

                if (q.type === 'long' && q.orQuestion) {
                    html += `
                        <div style="text-align:center; font-weight:bold; font-size:0.85em; color:#475569; margin:3px 0;">— ${escapeHtml(labels.or)} —</div>
                        <div style="margin-left:24px;">${escapeHtml(q.orQuestion)}</div>
                    `;
                }

                if (q.type === 'unseen_passage') {
                    if (q.passage) {
                        html += `<div style="margin:6px 0 8px 24px; padding:8px 12px; background:#f8fafc; border:1px solid #cbd5e1; border-left:3px solid ${grpBorder}; border-radius:4px; line-height:1.5; white-space:pre-line;">${escapeHtml(q.passage)}</div>`;
                    }
                    if (Array.isArray(q.subQuestions) && q.subQuestions.length > 0) {
                        html += `<div style="margin:4px 0 4px 24px; display:flex; flex-direction:column; gap:4px;">`;
                        q.subQuestions.forEach((sq, sqIdx) => {
                            const sqMarksHtml = (paperState.settings.showMarks && Number(sq.marks) > 0)
                                ? `<div style="font-weight:bold; white-space:nowrap; font-size:0.9em; color:#334155;">[${escapeHtml(sq.marks)}]</div>`
                                : '';
                            html += `
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:12px; break-inside:avoid; page-break-inside:avoid;">
                                    <div style="flex:1;">(${escapeHtml(romans[sqIdx] || (sqIdx + 1))}) ${escapeHtml(sq.text)}</div>
                                    ${sqMarksHtml}
                                </div>
                            `;
                        });
                        html += `</div>`;
                    }
                }

                html += `</div>`;
            });

            html += `</div>`;
        });

        html += `<div style="text-align:center; font-style:italic; font-weight:bold; color:#475569; margin-top:20px;">${escapeHtml(labels.end_paper)}</div>`;
        html += `</div>`;
        return html;
    }

    function renderPreviewSheet() {
        const arranged = arrangePaperClient();
        const sheet = document.getElementById('a4PreviewSheet');
        const tpl = paperState.settings.template || 'classic';
        const sizeClass = 'size-' + (paperState.settings.fontSize || 'standard');
        sheet.className = `a4-paper tpl-${tpl} ${sizeClass}`;
        sheet.innerHTML = buildPaperInnerHtml(arranged);
        document.getElementById('previewMetaBadge').textContent = `${arranged.totalQuestions} Questions • ${arranged.maxMarks} Marks`;
    }

    function validateBeforeExport() {
        if (!paperState.schoolName.trim()) {
            showToast('Please enter the School / Institute Name in Step 1.', 'error');
            document.getElementById('schoolName').focus();
            return false;
        }
        if (!paperState.examTitle.trim()) {
            showToast('Please enter the Exam Name / Title in Step 1.', 'error');
            document.getElementById('examTitle').focus();
            return false;
        }
        if (paperState.questions.length === 0) {
            showToast('Please add at least one question before previewing or downloading.', 'error');
            return false;
        }
        return true;
    }

    function showPaperPreview() {
        handleMetaChange();
        if (!validateBeforeExport()) return;
        renderPreviewSheet();
        document.getElementById('previewModal').classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        if (window.lucide) lucide.createIcons();
    }

    function closePaperPreview() {
        document.getElementById('previewModal').classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    function populatePrintMount() {
        const arranged = arrangePaperClient();
        const tpl = paperState.settings.template || 'classic';
        const sizeClass = 'size-' + (paperState.settings.fontSize || 'standard');
        const mount = document.getElementById('printMount');
        mount.innerHTML = `
            <div class="a4-paper tpl-${tpl} ${sizeClass}">
                <table class="print-layout-table">
                    <thead class="print-spacer-top"><tr><td class="print-spacer-cell"></td></tr></thead>
                    <tfoot class="print-spacer-bottom"><tr><td class="print-spacer-cell"></td></tr></tfoot>
                    <tbody><tr><td>${buildPaperInnerHtml(arranged)}</td></tr></tbody>
                </table>
            </div>
        `;
    }

    function printPaperDirectly() {
        handleMetaChange();
        if (!validateBeforeExport()) return;
        populatePrintMount();
        setTimeout(() => {
            window.print();
        }, 60);
    }

    function needsRichPdfRenderer() {
        const str = JSON.stringify(paperState);
        // Use html2pdf when images, non-ASCII Unicode (Hindi/Math symbols), or rich templates are present
        if (paperState.questions.some(q => q.image && q.image.dataUrl)) return true;
        if (/[^\x00-\x7F]/.test(str)) return true;
        if ((paperState.settings.template || 'classic') !== 'classic') return true;
        return false;
    }

    async function downloadPaper(format) {
        handleMetaChange();
        if (!validateBeforeExport()) return;

        if (format === 'pdf' && typeof window.html2pdf === 'function' && needsRichPdfRenderer()) {
            const arranged = arrangePaperClient();
            const tpl = paperState.settings.template || 'classic';
            const sizeClass = 'size-' + (paperState.settings.fontSize || 'standard');
            const safeBase = ((paperState.schoolName + '_' + paperState.subject + '_' + paperState.examTitle)
                .replace(/[^A-Za-z0-9_\-]+/g, '_').replace(/^_+|_+$/g, '') || 'Question_Paper').slice(0, 75);

            const exportHost = document.createElement('div');
            exportHost.style.position = 'fixed';
            exportHost.style.left = '-99999px';
            exportHost.style.top = '0';
            exportHost.style.width = '186mm';
            exportHost.style.background = '#ffffff';
            exportHost.innerHTML = `<div class="a4-paper tpl-${tpl} ${sizeClass}" style="box-shadow:none; padding:0; max-width:none;">${buildPaperInnerHtml(arranged)}</div>`;
            document.body.appendChild(exportHost);

            showToast('Generating PDF...', 'info');
            try {
                await window.html2pdf().set({
                    margin: [12, 12, 12, 12],
                    filename: safeBase + '.pdf',
                    image: { type: 'jpeg', quality: 0.96 },
                    html2canvas: { scale: 2, useCORS: true, logging: false },
                    jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
                    pagebreak: { mode: ['css', 'legacy'], avoid: ['.q-block', '.match-table', 'tr'] }
                }).from(exportHost.firstElementChild).save();
                showToast('PDF downloaded successfully!');
                return;
            } catch (e) {
                // Fall back to server PDF
            } finally {
                exportHost.remove();
            }
        }

        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('action', 'export');
        formData.append('format', format);
        formData.append('paper_data', JSON.stringify(paperState));

        showToast(`Preparing ${format.toUpperCase()} download...`, 'info');
        try {
            const resp = await fetch('question_paper_export.php', {
                method: 'POST',
                body: formData
            });
            if (!resp.ok) {
                const errText = await resp.text();
                showToast(errText || 'Failed to generate download.', 'error');
                return;
            }
            const blob = await resp.blob();
            const cd = resp.headers.get('Content-Disposition') || '';
            const match = cd.match(/filename="?([^"]+)"?/i);
            const filename = match ? match[1] : ('Question_Paper.' + format);

            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            a.remove();
            setTimeout(() => URL.revokeObjectURL(url), 1500);
            showToast(`Downloaded ${filename}`);
        } catch (err) {
            showToast('Network error while generating file.', 'error');
        }
    }

    async function savePaperDraft() {
        handleMetaChange();
        if (!validateBeforeExport()) return;

        const btn = document.getElementById('saveDraftBtn');
        btn.disabled = true;
        btn.classList.add('opacity-70');

        try {
            const formData = new FormData();
            formData.append('csrf_token', CSRF_TOKEN);
            formData.append('action', 'save_draft');
            formData.append('paper_id', String(activePaperId || 0));
            formData.append('paper_data', JSON.stringify(paperState));

            const resp = await fetch('question_paper_export.php', {
                method: 'POST',
                body: formData
            });
            const data = await resp.json();
            if (!resp.ok || !data.success) {
                showToast(data.message || 'Could not save question paper.', 'error');
                return;
            }
            activePaperId = data.paper_id;
            persistToLocalStorage();

            const arranged = arrangePaperClient();
            const entry = {
                id: activePaperId,
                school_name: arranged.schoolName,
                exam_title: arranged.examTitle,
                subject: arranged.subject,
                class_grade: arranged.classGrade,
                exam_date: paperState.examDate,
                time_allowed: arranged.timeAllowed,
                max_marks: arranged.maxMarks,
                paper_json: JSON.stringify(paperState),
                updated_at: new Date().toISOString().slice(0, 19).replace('T', ' ')
            };
            const existingIdx = savedPapers.findIndex(p => Number(p.id) === Number(activePaperId));
            if (existingIdx !== -1) savedPapers[existingIdx] = entry;
            else savedPapers.unshift(entry);
            document.getElementById('savedCountBadge').textContent = savedPapers.length;
            showToast('Question paper saved to database!');
        } catch (e) {
            showToast('Failed to save question paper.', 'error');
        } finally {
            btn.disabled = false;
            btn.classList.remove('opacity-70');
        }
    }

    function openSavedModal() {
        renderSavedPapersList();
        document.getElementById('savedModal').classList.remove('hidden');
        if (window.lucide) lucide.createIcons();
    }

    function closeSavedModal() {
        document.getElementById('savedModal').classList.add('hidden');
    }

    function renderSavedPapersList() {
        const container = document.getElementById('savedPapersList');
        if (!savedPapers || savedPapers.length === 0) {
            container.innerHTML = `
                <div class="text-center py-8 text-slate-400">
                    <i data-lucide="folder-x" class="w-10 h-10 mx-auto mb-2 opacity-50"></i>
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-300">No Saved Papers Yet</p>
                    <p class="text-xs mt-1">Click "Save Draft" anytime to store a paper for future editing or reprinting.</p>
                </div>
            `;
            return;
        }
        container.innerHTML = savedPapers.map(item => `
            <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <div class="font-bold text-sm text-slate-900 dark:text-white">${escapeHtml(item.exam_title)}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        ${escapeHtml(item.school_name)}
                        ${item.subject ? ' &bull; ' + escapeHtml(item.subject) : ''}
                        ${item.class_grade ? ' &bull; ' + escapeHtml(item.class_grade) : ''}
                        &bull; <strong>${escapeHtml(item.max_marks)} Marks</strong>
                    </div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button type="button" onclick="loadSavedPaper(${item.id})" class="px-3 py-1.5 rounded-lg bg-violet-600 hover:bg-violet-500 text-white text-xs font-semibold transition">Load</button>
                    <button type="button" onclick="deleteSavedPaper(${item.id})" class="p-1.5 rounded-lg bg-red-50 hover:bg-red-100 dark:bg-red-950/60 dark:hover:bg-red-900 text-red-600 dark:text-red-400 transition" title="Delete">
                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                    </button>
                </div>
            </div>
        `).join('');
    }

    function loadSavedPaper(id) {
        const found = savedPapers.find(p => Number(p.id) === Number(id));
        if (!found) return;
        try {
            const parsed = JSON.parse(found.paper_json);
            activePaperId = Number(found.id);
            paperState = Object.assign({}, paperState, parsed);
            paperState.settings = Object.assign({
                template: 'classic',
                language: 'en',
                numberingStyle: 'continuous',
                fontSize: 'standard',
                defaultMcqLayout: 'two_line',
                defaultMcqOptionBox: getRememberedMcqOptionBox(),
                showMarks: true,
                showSectionMarks: true,
                showStudentInfo: false
            }, parsed.settings || {});
            paperState.typeMarks = Object.assign(defaultTypeMarksMap(), parsed.typeMarks || {});
            syncInputsFromState();
            renderOutline();
            persistToLocalStorage();
            closeSavedModal();
            showToast('Loaded saved paper: ' + found.exam_title);
        } catch (e) {
            showToast('Could not parse saved paper data.', 'error');
        }
    }

    async function deleteSavedPaper(id) {
        if (!confirm('Delete this saved question paper?')) return;
        const formData = new FormData();
        formData.append('csrf_token', CSRF_TOKEN);
        formData.append('action', 'delete_draft');
        formData.append('paper_id', String(id));
        try {
            const resp = await fetch('question_paper_export.php', { method: 'POST', body: formData });
            const data = await resp.json();
            if (data.success) {
                savedPapers = savedPapers.filter(p => Number(p.id) !== Number(id));
                if (Number(activePaperId) === Number(id)) activePaperId = 0;
                document.getElementById('savedCountBadge').textContent = savedPapers.length;
                renderSavedPapersList();
                if (window.lucide) lucide.createIcons();
                showToast('Saved paper deleted.');
            }
        } catch (e) {
            showToast('Error deleting saved paper.', 'error');
        }
    }

    function makeSampleDiagramDataUrl() {
        const c = document.createElement('canvas');
        c.width = 360;
        c.height = 170;
        const ctx = c.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, 360, 170);
        ctx.strokeStyle = '#0f172a';
        ctx.lineWidth = 2;
        ctx.beginPath();
        ctx.moveTo(60, 140);
        ctx.lineTo(300, 140);
        ctx.lineTo(60, 30);
        ctx.closePath();
        ctx.stroke();
        ctx.strokeRect(60, 122, 18, 18);
        ctx.fillStyle = '#0f172a';
        ctx.font = 'bold 14px Georgia';
        ctx.fillText('A', 44, 34);
        ctx.fillText('B (90°)', 22, 152);
        ctx.fillText('C', 306, 150);
        ctx.font = '13px Georgia';
        ctx.fillText('3 cm', 20, 92);
        ctx.fillText('4 cm', 165, 158);
        ctx.fillText('5 cm', 185, 78);
        return c.toDataURL('image/png');
    }

    function loadSamplePaper(preset = 'classic') {
        if (paperState.questions.length > 0 && !confirm('Replace current questions with a sample paper?')) {
            return;
        }
        activePaperId = 0;
        const diagUrl = makeSampleDiagramDataUrl();
        const rememberedBox = getRememberedMcqOptionBox();

        if (preset === 'hindi') {
            paperState = {
                schoolName: 'आदर्श विद्या मंदिर उच्च माध्यमिक विद्यालय',
                schoolSubtitle: 'माध्यमिक शिक्षा मंडल से संबद्ध | मुख्य बाजार मार्ग',
                examTitle: 'अर्द्धवार्षिक परीक्षा 2026-27',
                subject: 'हिन्दी',
                classGrade: '८ (अष्टम)',
                examDate: new Date().toISOString().slice(0, 10),
                timeAllowed: '२ घंटे ३० मिनट',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: DEFAULT_INSTRUCTIONS_HI,
                typeMarks: defaultTypeMarksMap(),
                groupOrder: [...TYPE_ORDER],
                groupMeta: {
                    short: {
                        heading: 'लघु उत्तरीय प्रश्न',
                        instruction: 'निम्नलिखित में से किन्हीं २ प्रश्नों के उत्तर लिखिए। (Do any 2)',
                        customMarksLabel: ''
                    }
                },
                settings: {
                    template: 'classic',
                    language: 'hi',
                    numberingStyle: 'continuous',
                    fontSize: 'standard',
                    defaultMcqLayout: 'single_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    { id: generateId(), type: 'mcq', text: 'भारत की राजधानी कहाँ है?', marks: 1, optionLayout: 'single_line', options: ['मुंबई', 'नई दिल्ली', 'कोलकाता', 'चेन्नई'] },
                    { id: generateId(), type: 'mcq', text: '“सूर्य” का पर्यायवाची शब्द है:', marks: 1, optionLayout: 'two_line', options: ['चन्द्रमा', 'दिनकर', 'पवन', 'जल'] },
                    { id: generateId(), type: 'fill_blank', text: 'हिमालय भारत के __________ में स्थित है।', marks: 1 },
                    { id: generateId(), type: 'true_false', text: 'गंगा भारत की सबसे पवित्र नदियों में से एक है।', marks: 1 },
                    { id: generateId(), type: 'short', text: 'संज्ञा की परिभाषा उदाहरण सहित लिखिए।', marks: 2 },
                    { id: generateId(), type: 'short', text: 'पर्यावरण संरक्षण क्यों आवश्यक है?', marks: 2 },
                    { id: generateId(), type: 'long', text: '“स्वच्छ भारत अभियान” विषय पर संक्षिप्त निबंध लिखिए।', marks: 5, orQuestion: 'अपने विद्यालय के प्राचार्य को दो दिन के अवकाश हेतु प्रार्थना पत्र लिखिए।' }
                ]
            };
        } else if (preset === 'english') {
            paperState = {
                schoolName: 'St. Xavier Senior Secondary School',
                schoolSubtitle: 'Affiliated to CBSE, New Delhi | Station Road',
                examTitle: 'Mid-Term English Assessment 2026-27',
                subject: 'English',
                classGrade: 'Class VIII',
                examDate: '',
                timeAllowed: '2 Hours 30 Mins',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: DEFAULT_INSTRUCTIONS_EN,
                typeMarks: defaultTypeMarksMap(),
                groupOrder: ['unseen_passage', ...TYPE_ORDER.filter(t => t !== 'unseen_passage')],
                groupMeta: {
                    unseen_passage: {
                        heading: 'Reading Comprehension (Unseen Passage)',
                        instruction: 'Read the passage carefully and answer all questions that follow.',
                        customMarksLabel: ''
                    }
                },
                settings: {
                    template: 'classic',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'standard',
                    defaultMcqLayout: 'single_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    {
                        id: generateId(),
                        type: 'unseen_passage',
                        text: 'Read the following passage carefully and answer the questions below:',
                        marks: 5,
                        passage: 'Trees are among the most valuable gifts of nature to humanity. They purify the air we breathe by absorbing carbon dioxide and releasing oxygen. Their roots hold the soil together, preventing soil erosion and reducing the impact of floods.\n\nBeyond environmental benefits, trees provide shade, fruits, timber, and shelter for countless birds and animals. Planting and protecting trees is one of the simplest yet most effective steps we can take to build a healthier planet for future generations.',
                        subQuestions: [
                            { text: 'How do trees purify the air we breathe?', marks: 1 },
                            { text: 'How do tree roots help protect the soil?', marks: 1 },
                            { text: 'Mention any three useful things or benefits trees provide.', marks: 2 },
                            { text: 'Give a suitable title to the passage.', marks: 1 }
                        ]
                    },
                    { id: generateId(), type: 'fill_blank', text: 'She __________ (write) a letter to her grandmother yesterday.', marks: 1 },
                    { id: generateId(), type: 'short', text: 'Why is regular reading considered a good habit for students?', marks: 2 },
                    { id: generateId(), type: 'long', text: 'Write a paragraph on "Importance of Time Management for Students".', marks: 5, orQuestion: 'Write an application to your Principal requesting three days of leave for attending a family wedding.' }
                ]
            };
        } else if (preset === 'boxed') {
            paperState = {
                schoolName: 'Kendriya Model Senior Secondary School',
                schoolSubtitle: 'Recognized by State Board | Institutional Campus, Sector 4',
                examTitle: 'Annual Board Practice Examination 2026-27',
                subject: 'Social Science',
                classGrade: 'Class X',
                examDate: '',
                timeAllowed: '3 Hours',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: [
                    'All sections are compulsory.',
                    'Marks are indicated against each question.',
                    'Write answers neatly and support long answers with relevant points.'
                ].join('\n'),
                typeMarks: Object.assign(defaultTypeMarksMap(), { mcq: 1, short: 3, long: 5 }),
                groupOrder: [...TYPE_ORDER],
                groupMeta: {
                    short: {
                        heading: 'Short Answer Questions',
                        instruction: 'Attempt any 2 questions in 60–80 words each:',
                        customMarksLabel: ''
                    }
                },
                settings: {
                    template: 'boxed',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'standard',
                    defaultMcqLayout: 'two_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    { id: generateId(), type: 'mcq', text: 'In which year did the Dandi Salt March begin?', marks: 1, optionLayout: 'single_line', options: ['1928', '1930', '1932', '1942'] },
                    { id: generateId(), type: 'mcq', text: 'Which type of soil is ideal for growing cotton in India?', marks: 1, optionLayout: 'two_line', options: ['Alluvial Soil', 'Black Soil', 'Laterite Soil', 'Desert Soil'] },
                    { id: generateId(), type: 'fill_blank', text: 'The Constitution of India came into force on __________.', marks: 1 },
                    { id: generateId(), type: 'match', text: 'Match the leaders/terms in Column A with Column B:', marks: 4, pairs: [{ left: 'Chipko Movement', right: 'Forest Conservation' }, { left: 'Reserve Bank of India', right: 'Central Bank' }, { left: 'Panchayati Raj', right: 'Local Self-Government' }, { left: 'Bhakra Nangal', right: 'Multipurpose Dam' }] },
                    { id: generateId(), type: 'short', text: 'Explain any three causes of the Non-Cooperation Movement.', marks: 3 },
                    { id: generateId(), type: 'short', text: 'Distinguish between renewable and non-renewable resources with examples.', marks: 3 },
                    { id: generateId(), type: 'long', text: 'Describe the main features of federal government in India.', marks: 5, orQuestion: 'Explain the role of Self-Help Groups (SHGs) in rural credit and women empowerment.' }
                ]
            };
        } else if (preset === 'compact') {
            paperState = {
                schoolName: 'Apex Career Coaching & High School',
                schoolSubtitle: 'Weekly Evaluation Series | Wing B',
                examTitle: 'Weekly Unit Test — Computer Science',
                subject: 'Computer Science',
                classGrade: 'Class IX',
                examDate: '',
                timeAllowed: '45 Mins',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: 'All questions are compulsory. Attempt neatly in the space provided.',
                typeMarks: Object.assign(defaultTypeMarksMap(), { mcq: 1, fill_blank: 1, true_false: 1, very_short: 2 }),
                groupOrder: [...TYPE_ORDER],
                groupMeta: {},
                settings: {
                    template: 'compact',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'compact',
                    defaultMcqLayout: 'single_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    { id: generateId(), type: 'mcq', text: 'Which of the following is volatile memory?', marks: 1, optionLayout: 'single_line', options: ['ROM', 'RAM', 'SSD', 'DVD'] },
                    { id: generateId(), type: 'mcq', text: '1 Kilobyte (KB) equals:', marks: 1, optionLayout: 'single_line', options: ['1000 bits', '1024 bytes', '512 bytes', '2048 bytes'] },
                    { id: generateId(), type: 'mcq', text: 'HTML stands for:', marks: 1, optionLayout: 'two_line', options: ['HyperText Markup Language', 'HighText Machine Language', 'Hyperlink Text Mode', 'Home Tool Markup Language'] },
                    { id: generateId(), type: 'fill_blank', text: 'The brain of the computer is the __________.', marks: 1 },
                    { id: generateId(), type: 'fill_blank', text: 'Shortcut key to copy selected text is __________.', marks: 1 },
                    { id: generateId(), type: 'true_false', text: 'Linux is an open-source operating system.', marks: 1 },
                    { id: generateId(), type: 'true_false', text: 'A printer is an input device.', marks: 1 },
                    { id: generateId(), type: 'very_short', text: 'Define an operating system with one example.', marks: 2 },
                    { id: generateId(), type: 'very_short', text: 'What is the difference between LAN and WAN?', marks: 2 }
                ]
            };
        } else if (preset === 'primary') {
            paperState = {
                schoolName: 'Little Blossom Primary School',
                schoolSubtitle: 'Playgroup to Class V | Joyful Learning Campus',
                examTitle: 'First Term Fun Assessment 2026-27',
                subject: 'EVS & General Knowledge',
                classGrade: 'Class III',
                examDate: '',
                timeAllowed: '1 Hour 30 Mins',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: [
                    'Tick (✓) the correct box in MCQ questions.',
                    'Write neatly in pencil.'
                ].join('\n'),
                typeMarks: Object.assign(defaultTypeMarksMap(), { mcq: 1, fill_blank: 1, true_false: 1, match: 4, very_short: 2 }),
                groupOrder: [...TYPE_ORDER],
                groupMeta: {
                    mcq: {
                        heading: 'Tick (✓) the Correct Answer',
                        instruction: 'Put a tick mark inside the box of the right option.',
                        customMarksLabel: ''
                    }
                },
                settings: {
                    template: 'primary',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'large',
                    defaultMcqLayout: 'two_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    { id: generateId(), type: 'mcq', text: 'Which part of the plant grows under the soil?', marks: 1, optionLayout: 'two_line', showOptionBox: true, options: ['Leaf', 'Root', 'Flower', 'Fruit'] },
                    { id: generateId(), type: 'mcq', text: 'Which animal is called the "Ship of the Desert"?', marks: 1, optionLayout: 'two_line', showOptionBox: true, options: ['Horse', 'Elephant', 'Camel', 'Giraffe'] },
                    { id: generateId(), type: 'fill_blank', text: 'The sun rises in the __________.', marks: 1 },
                    { id: generateId(), type: 'fill_blank', text: 'We breathe in __________ from the air.', marks: 1 },
                    { id: generateId(), type: 'true_false', text: 'Drinking clean water keeps us healthy.', marks: 1 },
                    { id: generateId(), type: 'match', text: 'Match the animals with their homes:', marks: 4, pairs: [{ left: 'Bird', right: 'Nest' }, { left: 'Lion', right: 'Den' }, { left: 'Dog', right: 'Kennel' }, { left: 'Bee', right: 'Hive' }] },
                    { id: generateId(), type: 'very_short', text: 'Name any two healthy fruits you like to eat.', marks: 2 }
                ]
            };
        } else if (preset === 'maths' || preset === 'modern') {
            paperState = {
                schoolName: 'National Public Academy',
                schoolSubtitle: 'Affiliated to CBSE | Science & Maths Wing',
                examTitle: 'Mid-Term Mathematics Assessment 2026',
                subject: 'Mathematics',
                classGrade: 'Class X',
                examDate: new Date().toISOString().slice(0, 10),
                timeAllowed: '3 Hours',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: DEFAULT_INSTRUCTIONS_EN,
                typeMarks: Object.assign(defaultTypeMarksMap(), { mcq: 1, short: 3, long: 5 }),
                groupOrder: [...TYPE_ORDER],
                groupMeta: {
                    short: {
                        heading: 'Short Answer Questions',
                        instruction: 'Attempt any 2 questions from the following:',
                        customMarksLabel: '2 × 3 = 6'
                    }
                },
                settings: {
                    template: 'modern',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'standard',
                    defaultMcqLayout: 'single_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    { id: generateId(), type: 'mcq', text: 'If θ = 45°, what is the value of sin²θ + cos²θ?', marks: 1, optionLayout: 'single_line', options: ['0', '½', '1', '√2'] },
                    { id: generateId(), type: 'mcq', text: 'Which of the following represents √25 × 2³ ÷ 4?', marks: 1, optionLayout: 'single_line', options: ['5', '10', '20', '25'] },
                    { id: generateId(), type: 'fill_blank', text: 'For any set A, A ∪ ∅ = __________ and A ∩ ∅ = __________.', marks: 1 },
                    { id: generateId(), type: 'true_false', text: 'If △ABC ∼ △PQR and ∠A = 60°, ∠B = 50°, then ∠R = 70°.', marks: 1 },
                    { id: generateId(), type: 'short', text: 'Look at the right-angled triangle △ABC shown below. Verify Pythagoras theorem (AB² + BC² = AC²).', marks: 3, image: { dataUrl: diagUrl, size: 'small', caption: 'Fig 1: Right Triangle △ABC' } },
                    { id: generateId(), type: 'short', text: 'Evaluate ∫ (3x² + 2x − 5) dx and check when x ≥ 0.', marks: 3 },
                    { id: generateId(), type: 'short', text: 'Find the area of a circle of radius 7 cm using π ≈ 22/7.', marks: 3 },
                    { id: generateId(), type: 'long', text: 'Prove that √2 is an irrational number. Hence show that 5 − √2 is also irrational.', marks: 5, orQuestion: 'Solve the quadratic equation x² − 5x + 6 = 0 and verify α + β = 5 and αβ = 6.' }
                ]
            };
        } else {
            paperState = {
                schoolName: 'Sunrise Public Senior Secondary School',
                schoolSubtitle: 'Affiliated to CBSE, New Delhi | Main Market Road',
                examTitle: 'Half-Yearly Examination 2026-27',
                subject: 'Science',
                classGrade: 'Class VIII',
                examDate: new Date().toISOString().slice(0, 10),
                timeAllowed: '2 Hours 30 Mins',
                marksMode: 'auto',
                manualMaxMarks: 0,
                instructions: DEFAULT_INSTRUCTIONS_EN,
                typeMarks: defaultTypeMarksMap(),
                groupOrder: [...TYPE_ORDER],
                groupMeta: {
                    short: {
                        heading: 'Short Answer Questions',
                        instruction: 'Do any 2 questions briefly:',
                        customMarksLabel: ''
                    }
                },
                settings: {
                    template: 'classic',
                    language: 'en',
                    numberingStyle: 'continuous',
                    fontSize: 'standard',
                    defaultMcqLayout: 'two_line',
                    defaultMcqOptionBox: rememberedBox,
                    showMarks: true,
                    showSectionMarks: true,
                    showStudentInfo: true
                },
                questions: [
                    { id: generateId(), type: 'mcq', text: 'Which gas is essential for photosynthesis in green plants?', marks: 1, optionLayout: 'single_line', options: ['Oxygen', 'CO₂', 'Nitrogen', 'H₂'] },
                    { id: generateId(), type: 'mcq', text: 'What is the SI unit of force?', marks: 1, optionLayout: 'two_line', options: ['Joule (J)', 'Pascal (Pa)', 'Newton (N)', 'Watt (W)'] },
                    { id: generateId(), type: 'fill_blank', text: 'The powerhouse of the cell is __________.', marks: 1 },
                    { id: generateId(), type: 'true_false', text: 'Metals are generally good conductors of heat and electricity.', marks: 1 },
                    { id: generateId(), type: 'match', text: 'Match Column A with Column B:', marks: 4, pairs: [{ left: 'Chloroplast', right: 'Controls cell activities' }, { left: 'Nucleus', right: 'Photosynthesis' }, { left: 'Ribosome', right: 'Transport of water' }, { left: 'Xylem', right: 'Protein synthesis' }] },
                    { id: generateId(), type: 'short', text: 'Using the diagram below, state the relationship between the sides of △ABC.', marks: 2, image: { dataUrl: diagUrl, size: 'small', caption: 'Fig 1: Reference Triangle' } },
                    { id: generateId(), type: 'short', text: 'Differentiate between renewable and non-renewable sources of energy.', marks: 2 },
                    { id: generateId(), type: 'long', text: 'Explain the nitrogen cycle with its major steps.', marks: 5, orQuestion: 'Describe any five methods of food preservation and explain how they prevent spoilage.' }
                ]
            };
        }

        syncInputsFromState();
        selectQuestionType(selectedType);
        renderOutline();
        persistToLocalStorage();
        showToast('Sample paper loaded! Click "Show Preview" to inspect.');
    }

    function resetPaper() {
        if (paperState.questions.length > 0 && !confirm('Clear current paper and start a fresh question paper?')) {
            return;
        }
        activePaperId = 0;
        paperState = {
            schoolName: '',
            schoolSubtitle: '',
            examTitle: '',
            subject: '',
            classGrade: '',
            examDate: '',
            timeAllowed: '3 Hours',
            marksMode: 'auto',
            manualMaxMarks: 0,
            instructions: DEFAULT_INSTRUCTIONS_EN,
            typeMarks: defaultTypeMarksMap(),
            groupOrder: [...TYPE_ORDER],
            groupMeta: {},
            settings: {
                template: 'classic',
                language: 'en',
                numberingStyle: 'continuous',
                fontSize: 'standard',
                defaultMcqLayout: 'two_line',
                defaultMcqOptionBox: getRememberedMcqOptionBox(),
                showMarks: true,
                showSectionMarks: true,
                showStudentInfo: false
            },
            questions: []
        };
        cancelEditQuestion();
        syncInputsFromState();
        selectQuestionType(selectedType);
        renderOutline();
        persistToLocalStorage();
        showToast('Started a fresh question paper.', 'info');
    }

    function toggleMenu(menuId) {
        const target = document.getElementById(menuId);
        const wasHidden = target.classList.contains('hidden');
        closeAllMenus();
        if (wasHidden) target.classList.remove('hidden');
    }

    function closeAllMenus() {
        document.getElementById('outlineMoreMenu')?.classList.add('hidden');
        document.getElementById('sampleMenu')?.classList.add('hidden');
    }

    document.addEventListener('click', function (e) {
        if (!e.target.closest('#outlineMoreMenu') && !e.target.closest('button[onclick*="outlineMoreMenu"]')
            && !e.target.closest('#sampleMenu') && !e.target.closest('button[onclick*="sampleMenu"]')) {
            closeAllMenus();
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closePaperPreview();
            closeSavedModal();
            closeAllMenus();
        }
    });

    document.addEventListener('DOMContentLoaded', function () {
        loadFromLocalStorage();
        syncInputsFromState();
        selectQuestionType('mcq');
        renderOutline();
        setupBarahkhadiListeners();
        if (window.lucide) lucide.createIcons();
    });
</script>
</body>
</html>
