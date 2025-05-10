<?php

    class User {
        public int $user_id;
        public string $name;
        public string $username;
        public string $email;
        public string $password;
        public string $user_status;

        public function __construct(array $data) {
            $this->user_id = (int)$data['id'];
            $this->name = $data['name'];
            $this->username = $data['username'];
            $this->email = $data['email'];
            $this->password = $data['passwordHash'];
            $this->user_status = $data['userStatus'];
        }

        public function getUserStatus(){
            return $this->user_status;
        }
    }

?>