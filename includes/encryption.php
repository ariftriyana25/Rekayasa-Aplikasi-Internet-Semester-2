<?php
// includes/encryption.php
class Encryption {
    private $cipher = "aes-256-cbc";
    
    public function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }
    
    public function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    public function encrypt($data, $key, $iv) {
        return openssl_encrypt($data, $this->cipher, $key, 0, $iv);
    }
    
    public function decrypt($data, $key, $iv) {
        return openssl_decrypt($data, $this->cipher, $key, 0, $iv);
    }
}
?>