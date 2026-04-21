<?php
namespace App\Models;

use App\Core\Model;

class Customer extends Model {
    protected $table = 'customers';

    public function findActiveByEmail($email) {
        $stmt = $this->db->prepare("SELECT id, customer_name, email, password, phone, city, vehicle_info FROM {$this->table} WHERE email = :email AND status = 'active' LIMIT 1");
        $stmt->execute([':email' => $email]);
        return $stmt->fetch();
    }

    public function updateLastLogin($id) {
        return $this->update($id, ['updated_at' => date('Y-m-d H:i:s')]);
    }
}