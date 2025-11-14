<?php
require_once 'Database.php';

class Auth {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function authenticate($apiKey) {
        if (empty($apiKey)) {
            return false;
        }

        // В реальном приложении здесь должно быть хеширование
        $query = "SELECT user_id FROM api_keys WHERE api_key = :api_key AND is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $apiKey);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }
}
?>