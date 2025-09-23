<?php
// models/Sale.php (Final corrected version)
require_once 'config/database.php';

class Sale {
    private $conn;
    private $table_name = "sales";

    public $id;
    public $product_id;
    public $quantity_sold;
    public $unit_price;
    public $total_amount;
    public $sale_date;
    public $customer_name;
    public $payment_method;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Record a sale
    public function create() {
        // Start transaction
        $this->conn->beginTransaction();

        try {
            // Insert sale record
            $query = "INSERT INTO " . $this->table_name . " 
                     SET product_id=:product_id, quantity_sold=:quantity_sold, 
                         unit_price=:unit_price, total_amount=:total_amount,
                         customer_name=:customer_name, payment_method=:payment_method,
                         sale_date=NOW()";

            $stmt = $this->conn->prepare($query);

            $this->product_id = htmlspecialchars(strip_tags($this->product_id));
            $this->quantity_sold = htmlspecialchars(strip_tags($this->quantity_sold));
            $this->unit_price = htmlspecialchars(strip_tags($this->unit_price));
            $this->total_amount = $this->quantity_sold * $this->unit_price;
            $this->customer_name = htmlspecialchars(strip_tags($this->customer_name));
            $this->payment_method = htmlspecialchars(strip_tags($this->payment_method));

            $stmt->bindParam(":product_id", $this->product_id);
            $stmt->bindParam(":quantity_sold", $this->quantity_sold);
            $stmt->bindParam(":unit_price", $this->unit_price);
            $stmt->bindParam(":total_amount", $this->total_amount);
            $stmt->bindParam(":customer_name", $this->customer_name);
            $stmt->bindParam(":payment_method", $this->payment_method);

            $stmt->execute();

            // Update product quantity
            $update_query = "UPDATE products SET quantity = quantity - :quantity_sold 
                           WHERE id = :product_id";
            $update_stmt = $this->conn->prepare($update_query);
            $update_stmt->bindParam(":quantity_sold", $this->quantity_sold);
            $update_stmt->bindParam(":product_id", $this->product_id);
            $update_stmt->execute();

            // Commit transaction
            $this->conn->commit();
            return true;

        } catch (Exception $e) {
            // Rollback transaction on error
            $this->conn->rollback();
            return false;
        }
    }

    // Get all sales
    public function readAll() {
        $query = "SELECT s.*, p.name as product_name, p.brand 
                 FROM " . $this->table_name . " s
                 LEFT JOIN products p ON s.product_id = p.id
                 ORDER BY s.sale_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Get sales by date range
    public function getSalesByDateRange($start_date, $end_date) {
        $query = "SELECT s.*, p.name as product_name, p.brand, s.customer_name 
                 FROM " . $this->table_name . " s
                 LEFT JOIN products p ON s.product_id = p.id
                 WHERE DATE(s.sale_date) BETWEEN :start_date AND :end_date
                 ORDER BY s.sale_date DESC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt;
    }

    // Get total sales for a period
    public function getTotalSales($start_date, $end_date) {
        $query = "SELECT SUM(total_amount) as total_sales, COUNT(*) as total_transactions
                 FROM " . $this->table_name . "
                 WHERE DATE(sale_date) BETWEEN :start_date AND :end_date";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':start_date', $start_date);
        $stmt->bindParam(':end_date', $end_date);
        $stmt->execute();
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Get today's sales
    public function getTodaySales() {
        $today = date('Y-m-d');
        return $this->getTotalSales($today, $today);
    }
}
?>