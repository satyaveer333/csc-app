<?php
/**
 * Question Paper Export & Save API Endpoint (PDF, DOCX, HTML, TXT, Save/Load Drafts)
 */

define('CSC_APP', true);
require_once dirname(__DIR__) . '/includes/config.php';
require_once dirname(__DIR__) . '/includes/db.php';
require_once dirname(__DIR__) . '/includes/helpers.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/question_paper_lib.php';

requireOwnerLogin();
$pdo = getDbConnection();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method Not Allowed');
}

// Verify CSRF Token
if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    die('Security validation failed (Invalid CSRF Token). Please refresh and try again.');
}

$action = $_POST['action'] ?? 'export';

// -----------------------------------------------------------------------------
// Save Draft / Delete Saved Paper (JSON response)
// -----------------------------------------------------------------------------
if ($action === 'save_draft') {
    header('Content-Type: application/json; charset=UTF-8');
    $rawJson = $_POST['paper_data'] ?? '';
    $decoded = json_decode($rawJson, true);
    if (!is_array($decoded)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid paper payload.']);
        exit;
    }

    $arranged = arrangeQuestionPaper($decoded);
    if ($arranged['totalQuestions'] === 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Please add at least one question before saving.']);
        exit;
    }

    $paperId = (int)($_POST['paper_id'] ?? 0);
    $schoolName = mb_substr($arranged['schoolName'], 0, 255);
    $examTitle = mb_substr($arranged['examTitle'], 0, 255);
    $subject = mb_substr($arranged['subject'], 0, 150);
    $classGrade = mb_substr($arranged['classGrade'], 0, 100);
    $examDate = mb_substr((string)($decoded['examDate'] ?? ''), 0, 50);
    $timeAllowed = mb_substr($arranged['timeAllowed'], 0, 100);
    $maxMarks = (int)$arranged['maxMarks'];

    if ($paperId > 0) {
        $stmt = $pdo->prepare("
            UPDATE question_papers SET
                school_name = :school_name,
                exam_title = :exam_title,
                subject = :subject,
                class_grade = :class_grade,
                exam_date = :exam_date,
                time_allowed = :time_allowed,
                max_marks = :max_marks,
                paper_json = :paper_json,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = :id
        ");
        $stmt->execute([
            ':id' => $paperId,
            ':school_name' => $schoolName,
            ':exam_title' => $examTitle,
            ':subject' => $subject,
            ':class_grade' => $classGrade,
            ':exam_date' => $examDate,
            ':time_allowed' => $timeAllowed,
            ':max_marks' => $maxMarks,
            ':paper_json' => $rawJson
        ]);
    } else {
        $stmt = $pdo->prepare("
            INSERT INTO question_papers (
                school_name, exam_title, subject, class_grade, exam_date, time_allowed, max_marks, paper_json, created_at, updated_at
            ) VALUES (
                :school_name, :exam_title, :subject, :class_grade, :exam_date, :time_allowed, :max_marks, :paper_json, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
            )
        ");
        $stmt->execute([
            ':school_name' => $schoolName,
            ':exam_title' => $examTitle,
            ':subject' => $subject,
            ':class_grade' => $classGrade,
            ':exam_date' => $examDate,
            ':time_allowed' => $timeAllowed,
            ':max_marks' => $maxMarks,
            ':paper_json' => $rawJson
        ]);
        $paperId = (int)$pdo->lastInsertId();
    }

    echo json_encode([
        'success' => true,
        'paper_id' => $paperId,
        'message' => 'Question paper saved successfully!'
    ]);
    exit;
}

if ($action === 'delete_draft') {
    header('Content-Type: application/json; charset=UTF-8');
    $paperId = (int)($_POST['paper_id'] ?? 0);
    if ($paperId <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid paper ID.']);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM question_papers WHERE id = :id");
    $stmt->execute([':id' => $paperId]);
    echo json_encode(['success' => true, 'message' => 'Saved question paper deleted.']);
    exit;
}

// -----------------------------------------------------------------------------
// Document Export (PDF, DOCX, HTML, TXT)
// -----------------------------------------------------------------------------
$format = strtolower(trim($_POST['format'] ?? 'pdf'));
$rawJson = $_POST['paper_data'] ?? '';
$decoded = json_decode($rawJson, true);

if (!is_array($decoded)) {
    http_response_code(400);
    die('Invalid question paper data.');
}

$paper = arrangeQuestionPaper($decoded);
if ($paper['totalQuestions'] === 0) {
    http_response_code(400);
    die('Please add at least one question before downloading.');
}

$extMap = [
    'pdf'  => ['ext' => 'pdf',  'mime' => 'application/pdf'],
    'docx' => ['ext' => 'docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    'word' => ['ext' => 'docx', 'mime' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
    'html' => ['ext' => 'html', 'mime' => 'text/html; charset=UTF-8'],
    'txt'  => ['ext' => 'txt',  'mime' => 'text/plain; charset=UTF-8'],
];

if (!isset($extMap[$format])) {
    http_response_code(400);
    die('Unsupported export format.');
}

$meta = $extMap[$format];
$filename = sanitizePaperFilename($paper['schoolName'], $paper['subject'], $paper['examTitle'], $meta['ext']);

switch ($meta['ext']) {
    case 'docx':
        $output = buildQuestionPaperDocx($paper);
        break;
    case 'html':
        $output = buildQuestionPaperHtml($paper);
        break;
    case 'txt':
        $output = buildQuestionPaperText($paper);
        break;
    case 'pdf':
    default:
        $output = buildQuestionPaperPdf($paper);
        break;
}

header('Content-Type: ' . $meta['mime']);
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Content-Length: ' . strlen($output));
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

echo $output;
exit;
