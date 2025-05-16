messages_api.php

<?php
// messages_api.php
// Store and output all timestamps in UTC ISO 8601

date_default_timezone_set('UTC');

session_start();
require_once "database/db.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'not logged in']);
    exit;
}
$user_id = (int) $_SESSION['user_id'];

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

try {

    /* =========================
     * 1. FETCH FULL CONVERSATION
     * ========================= */
    if ($action === 'fetch') {
        $other = (int) ($_GET['other_id'] ?? 0);
        if (!$other) throw new Exception('missing other_id');

        // Verify the other user exists
        $stmt = $pdo->prepare("SELECT id FROM User WHERE id = :other_id");
        $stmt->execute(['other_id' => $other]);
        if (!$stmt->fetch()) {
            throw new Exception('user not found');
        }

        $stmt = $pdo->prepare(
            "SELECT id, sender, text, timeStamp
               FROM Messages
              WHERE (sender = :me AND receiver = :other)
                 OR (sender = :other AND receiver = :me)
           ORDER BY id ASC"
        );
        $stmt->execute(['me' => $user_id, 'other' => $other]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // convert to ISO 8601 UTC
        foreach ($rows as &$msg) {
            $msg['timeStamp'] = gmdate('c', strtotime($msg['timeStamp']));
        }
        echo json_encode($rows);
        exit;
    }

    /* =========================
     * 2. FETCH *NEW* MESSAGES
     * ========================= */
    if ($action === 'fetch_new') {
        $other = (int) ($_GET['other_id'] ?? 0);
        $after = (int) ($_GET['after']    ?? 0);
        if (!$other) throw new Exception('missing other_id');

        $stmt = $pdo->prepare(
            "SELECT id, sender, text, timeStamp
               FROM Messages
              WHERE ((sender = :me AND receiver = :other)
                     OR (sender = :other AND receiver = :me))
                AND id > :after
           ORDER BY id ASC"
        );
        $stmt->execute([
            'me'    => $user_id,
            'other' => $other,
            'after' => $after
        ]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // convert to ISO 8601 UTC
        foreach ($rows as &$msg) {
            $msg['timeStamp'] = gmdate('c', strtotime($msg['timeStamp']));
        }
        echo json_encode($rows);
        exit;
    }

    /* =========================
     * 3. SEND A MESSAGE
     * ========================= */
    if ($action === 'send') {
        $other = (int) ($_POST['other_id'] ?? 0);
        $text  = trim($_POST['text'] ?? '');
        if (!$other || $text === '') throw new Exception('bad data');

        // Verify the other user exists
        $stmt = $pdo->prepare("SELECT id FROM User WHERE id = :other_id");
        $stmt->execute(['other_id' => $other]);
        if (!$stmt->fetch()) {
            throw new Exception('recipient user not found');
        }

        $stmt = $pdo->prepare(
            "INSERT INTO Messages (sender, receiver, text)
                  VALUES (:me, :other, :text)"
        );
        $stmt->execute([
            'me'    => $user_id,
            'other' => $other,
            'text'  => $text
        ]);

        $newId = $pdo->lastInsertId();
        // respond with ISO 8601 UTC
        echo json_encode([
            'ok'        => 1,
            'id'        => $newId,
            'timeStamp' => gmdate('c')
        ]);
        exit;
    }

    /* =========================
     * 4. UNKNOWN ACTION
     * ========================= */
    throw new Exception('invalid action: ' . $action);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage()]);
}
