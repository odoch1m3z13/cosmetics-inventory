<?php
// models/InventoryManager.php
require_once 'config/database.php';

class InventoryManager {
    private $conn;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Add stock (restock)
    public function addStock($product_id, $quantity, $reason = "Restock") {
        $query = "UPDATE products SET quantity = quantity + :quantity WHERE id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':product_id', $product_id);
        
        if($stmt->execute()) {
            // Log the stock movement
            $this->logStockMovement($product_id, $quantity, 'IN', $reason);
            return true;
        }
        return false;
    }

    // Remove stock (adjustments, damaged goods, etc.)
    public function removeStock($product_id, $quantity, $reason = "Adjustment") {
        $query = "UPDATE products SET quantity = quantity - :quantity WHERE id = :product_id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':product_id', $product_id);
        
        if($stmt->execute()) {
            // Log the stock movement
            $this->logStockMovement($product_id, $quantity, 'OUT', $reason);
            return true;
        }
        return false;
    }

    // Log stock movements
    private function logStockMovement($product_id, $quantity, $movement_type, $reason) {
        $query = "INSERT INTO stock_movements 
                 SET product_id=:product_id, quantity=:quantity, 
                     movement_type=:movement_type, reason=:reason, movement_date=NOW()";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':product_id', $product_id);
        $stmt->bindParam(':quantity', $quantity);
        $stmt->bindParam(':movement_type', $movement_type);
        $stmt->bindParam(':reason', $reason);
        $stmt->execute();
    }

    // Get stock movement history
    public function getStockMovements($product_id = null) {
        $query = "SELECT sm.*, p.name as product_name, p.sku
                 FROM stock_movements sm
                 LEFT JOIN products p ON sm.product_id = p.id";
        
        if ($product_id) {
            $query .= " WHERE sm.product_id = :product_id";
        }
        
        $query .= " ORDER BY sm.movement_date DESC LIMIT 10";
        
        $stmt = $this->conn->prepare($query);
        if ($product_id) {
            $stmt->bindParam(':product_id', $product_id);
        }
        $stmt->execute();
        return $stmt;
    }

    // Get recent activity (sales + stock movements)
    public function getRecentActivity($limit = 5) {
        $query = "
            SELECT 'Sale' as type, sale_date as time, p.name as product, 
                   s.quantity_sold as quantity, CONCAT('$', s.total_amount) as amount
            FROM sales s
            LEFT JOIN products p ON s.product_id = p.id
            UNION ALL
            SELECT 'Restock' as type, movement_date as time, p.name as product, 
                   sm.quantity as quantity, '-' as amount
            FROM stock_movements sm
            LEFT JOIN products p ON sm.product_id = p.id
            WHERE sm.movement_type = 'IN'
            ORDER BY time DESC LIMIT {$limit}
        ";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }
}
?>