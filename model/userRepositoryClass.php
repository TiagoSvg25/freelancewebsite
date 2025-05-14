<?php
    require_once(__DIR__ . '/../database/db.php');

    class UserRepository {
        private PDO $database;

        public function __construct(PDO $db){
            $this->database = $db;
        }

        public function getUserbyId(int $id){
            $st = $this->database->prepare('SELECT * FROM User WHERE id = :id');
            $st->execute(['id' => $id]);
            $data = $st->fetch(PDO::FETCH_ASSOC);

            return $data ? new User($data) : null;
        }

        public function setUserStatus(string $new_userStatus, string $old_userStatus, int $userID) {
            $stmt = $this->database->prepare('UPDATE User SET userStatus = REPLACE(userStatus, ?, ?) WHERE userID = ?');
            $stmt->bind_param("ssi", $old_userStatus, $new_userStatus, $userID);
            if ($stmt->execute()) {
                echo "Status atualizado com sucesso para o usuário ID: $userID";
            } else {
                echo "Erro ao atualizar: " . $stmt->error;
            }
            $stmt->close();
        }

        public function setUserInfo(array $info, int $userID){
            $stmt = $this->database->prepare('UPDATE User SET name = ?, username = ?, email = ?, country = ?, 
            phoneNumber = ? WHERE userID = ?');
        
            $name = $info['name'];
            $username = $info['username'];
            $email = $info['email'];
            $country = $info['country'];
            $phoneNumber = $info['phoneNumber'];

            $stmt->bind_param("sssssi", $name, $username, $email, $country, $phoneNumber, $userID);
            if ($stmt->execute()) {
                 echo "Informações do usuário ID $userID atualizadas com sucesso!";
            } else {
                echo "Erro ao atualizar as informações: " . $stmt->error;
            }
            $stmt->close();
        }
    }
?>