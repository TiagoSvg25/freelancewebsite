<?php
    require_once (__DIR__ . '/../model/messageClass.php');
    require_once (__DIR__ . '../model/authenticationClass.php');

    header('Content-Type: application/json');

    $authentication = Authentication::getInstance();

    $user_id = $authentication->getUser();
    $message = new Message();

    try{
        $action = $_GET['action'] ?? $_POST['action'] ?? null;
        if (!$action) throw new Exception('Ação não definida');

        switch ($action) {
            case 'fetch':
                $other = (int) ($_GET['other_id'] ?? 0);
                echo json_encode($message->getConversation($user_id, $other));
                break;
            case 'fetch_new':
                $other = (int) ($_GET['other_id'] ?? 0);
                $after = (int) ($_GET['after'] ?? 0);
                echo json_encode($message->getNewMessages($user_id, $other, $after));
                break;
            case 'send':
                $other = (int) ($_POST['other_id'] ?? 0);
                $text  = trim($_POST['text'] ?? '');
                echo json_encode($message->sendMessage($user_id, $other, $text));
                break;
            default:
                throw new Exception('Ação inválida: ' . $action);
        }
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['error' => $e->getMessage()]);
    }
?>