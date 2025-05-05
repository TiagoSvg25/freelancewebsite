<?php 
declare(strict_types=1);
require_once (__DIR__ . '/../database/db.php');

class Message {
    private PDO $db; 
    private array $conversations = [];

    public function __construct(){
        $this->db = Database::getInstance();
    }

    public function setUserConversations(int $user_id){
        try {
            $st = $this->db->prepare("
                WITH latest AS (
                    SELECT id,
                        CASE WHEN sender = :me THEN receiver ELSE sender END AS other_id
                    FROM Messages
                    WHERE sender = :me OR receiver = :me
                    GROUP BY other_id
                    HAVING MAX(timeStamp)
                )
                SELECT m.id, m.text, m.timeStamp, m.sender,
                    CASE WHEN m.sender = :me THEN m.receiver ELSE m.sender END AS other_user_id,
                    u.username, u.profileImage
                FROM Messages m
                JOIN latest l ON l.id = m.id
                JOIN User u ON u.id = (CASE WHEN m.sender = :me THEN m.receiver ELSE m.sender END)
                ORDER BY m.timeStamp DESC
            ");
            $st->execute(['me' => $user_id]);
            $this->conversations = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        catch (PDOException $e) {
            throw new Exception("Erro ao buscar as conversas: " . $e->getMessage());
        }
    }

    public function getConversations(): array {
        return $this->conversations;
    }

    public function getConversation(int $me, int $other){
        try{
            $stmt = $this->db->prepare(
                "SELECT id, sender, text, timeStamp
                FROM Messages
                WHERE (sender = :me AND receiver = :other)
                OR (sender = :other AND receiver = :me)
                ORDER BY id ASC"
            );
            $stmt->execute(['me' => $me, 'other' => $other]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // convert to ISO 8601 UTC
            foreach ($rows as &$msg) {
                $msg['timeStamp'] = gmdate('c', strtotime($msg['timeStamp']));
            }
            return $rows;
        }
        catch (PDOException $e) {
            throw new Exception("Erro ao buscar a conversa: " . $e->getMessage());
        }
    }

    public function getNewMessages(int $me, int $other, int $after){
        try {
            $stmt = $this->db->prepare(
                "SELECT id, sender, text, timeStamp
                   FROM Messages
                  WHERE ((sender   = :me AND receiver = :other)
                         OR (sender   = :other AND receiver = :me))
                    AND id > :after
               ORDER BY id ASC"
            );
            $stmt->execute([
                'me'    => $me,
                'other' => $other,
                'after' => $after,
            ]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            foreach ($rows as &$msg) {
                $msg['timeStamp'] = gmdate('c', strtotime($msg['timeStamp']));
            }
            return $rows;

        } catch (PDOException $e) {
            throw new Exception("Erro ao buscar novas mensagens: " . $e->getMessage());
        }
    }

    public function sendMessage(int $me, int $other, string $text){
        if (empty($text)){
            throw new Exception('Mensagem não pode ser vazia');
        }

        try{
            $stmt = $this->db->prepare(
                "INSERT INTO Messages (sender, receiver, text)
                      VALUES (:me, :other, :text)"
            );
            $stmt->execute([
                'me'    => $me,
                'other' => $other,
                'text'  => $text
            ]);
    
            $newId = $this->db->lastInsertId();
            
            return[
                'ok'        => 1,
                'id'        => $newId,
                'timeStamp' => gmdate('c')
            ];
        }
        catch (PDOException $e){
            throw new Exception("Erro ao enviar mensagem: " . $e->getMessage());
        }
    }
}
?>
