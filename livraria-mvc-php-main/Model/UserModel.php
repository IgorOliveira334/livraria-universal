<?php

    class UserModel {

        private $userDTO;
        public function __construct(UserDTO $userDTO) {
            $this->userDTO = $userDTO;
        }

        public function login($email, $password, $secret) {
            return $this->userDTO->login($email, $password, $secret);
        }
        public function register($name, $email, $password, $admin, $secret) {
            // Authentication and redirect are handled by UserController after registration.
            return $this->userDTO->register($name, $email, $password, $admin, $secret);
        }

        public function getIdByEmail($id) {
            return $this->userDTO->getIdByEmail($id);
        }

        public function makePurchase($id_book, $id_user) {
            return $this->userDTO->makePurchase($id_book, $id_user);
        }

        public function getAllUsers() {
            return $this->userDTO->getAllUsers();
        }
    }

?>
