<?php
require_once 'config/Database.php';

class SupplierModel {
    private $conn;
    private $table_name = "suppliers";

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    // GET ALL suppliers
    public function getAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // GET SINGLE supplier by ID
    public function getById($id) {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        $stmt->execute();
        return $stmt;
    }

    // CREATE new supplier
    public function create($data) {
        $query = "INSERT INTO " . $this->table_name . " 
                 (company_name, contact_name, phone, email) 
                  VALUES (:company_name, :contact_name, :phone, :email)";
        
        $stmt = $this->conn->prepare($query);
        
        // Привязка параметров
        $stmt->bindParam(":company_name", $data['company_name']);
        $stmt->bindParam(":contact_name", $data['contact_name']);
        $stmt->bindParam(":phone", $data['phone']);
        $stmt->bindParam(":email", $data['email']);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        return false;
    }

    // UPDATE supplier
    public function update($id, $data) {
        $query = "UPDATE " . $this->table_name . " 
                 SET company_name = :company_name, 
                     contact_name = :contact_name, 
                     phone = :phone, 
                     email = :email 
                 WHERE id = :id";
        
        $stmt = $this->conn->prepare($query);
        
        // Привязка параметров
        $stmt->bindParam(":company_name", $data['company_name']);
        $stmt->bindParam(":contact_name", $data['contact_name']);
        $stmt->bindParam(":phone", $data['phone']);
        $stmt->bindParam(":email", $data['email']);
        $stmt->bindParam(":id", $id);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }

    // DELETE supplier
    public function delete($id) {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $id);
        
        if ($stmt->execute()) {
            return true;
        }
        return false;
    }
}
?>