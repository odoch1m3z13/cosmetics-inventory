<?php
require_once 'config/database.php';

class Product {
    private $conn;
    private $table_name = "products";

    public $id;
    public $name;
    public $brand;
    public $category;
    public $price;
    public $cost;
    public $quantity;
    public $sku;
    public $description;
    public $expiry_date;
    public $created_at;

    public function __construct($db) {
        $this->conn = $db;
    }

    // Create new product
    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                 SET name=:name, brand=:brand, category=:category, price=:price, 
                     cost=:cost, quantity=:quantity, sku=:sku, description=:description, 
                     expiry_date=:expiry_date, created_at=NOW()";

        $stmt = $this->conn->prepare($query);

        // Sanitize inputs
        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->brand = htmlspecialchars(strip_tags($this->brand));
        $this->category = htmlspecialchars(strip_tags($this->category));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->cost = htmlspecialchars(strip_tags($this->cost));
        $this->quantity = htmlspecialchars(strip_tags($this->quantity));
        $this->sku = htmlspecialchars(strip_tags($this->sku));
        $this->description = htmlspecialchars(strip_tags($this->description));

        // Bind parameters
        $stmt->bindParam(":name", $this->name);
        $stmt->bindParam(":brand", $this->brand);
        $stmt->bindParam(":category", $this->category);
        $stmt->bindParam(":price", $this->price);
        $stmt->bindParam(":cost", $this->cost);
        $stmt->bindParam(":quantity", $this->quantity);
        $stmt->bindParam(":sku", $this->sku);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":expiry_date", $this->expiry_date);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Read all products
    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY created_at DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    // Read single product
    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = ? LIMIT 0,1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);
        $stmt->execute();

        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if($row) {
            $this->name = $row['name'];
            $this->brand = $row['brand'];
            $this->category = $row['category'];
            $this->price = $row['price'];
            $this->cost = $row['cost'];
            $this->quantity = $row['quantity'];
            $this->sku = $row['sku'];
            $this->description = $row['description'];
            $this->expiry_date = $row['expiry_date'];
            $this->created_at = $row['created_at'];
            return true;
        }
        return false;
    }

    // Update product
    public function update() {
        $query = "UPDATE " . $this->table_name . " 
                 SET name=:name, brand=:brand, category=:category, price=:price,
                     cost=:cost, quantity=:quantity, sku=:sku, description=:description,
                     expiry_date=:expiry_date
                 WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $this->name = htmlspecialchars(strip_tags($this->name));
        $this->brand = htmlspecialchars(strip_tags($this->brand));
        $this->category = htmlspecialchars(strip_tags($this->category));
        $this->price = htmlspecialchars(strip_tags($this->price));
        $this->cost = htmlspecialchars(strip_tags($this->cost));
        $this->quantity = htmlspecialchars(strip_tags($this->quantity));
        $this->sku = htmlspecialchars(strip_tags($this->sku));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->id = htmlspecialchars(strip_tags($this->id));

        $stmt->bindParam(':name', $this->name);
        $stmt->bindParam(':brand', $this->brand);
        $stmt->bindParam(':category', $this->category);
        $stmt->bindParam(':price', $this->price);
        $stmt->bindParam(':cost', $this->cost);
        $stmt->bindParam(':quantity', $this->quantity);
        $stmt->bindParam(':sku', $this->sku);
        $stmt->bindParam(':description', $this->description);
        $stmt->bindParam(':expiry_date', $this->expiry_date);
        $stmt->bindParam(':id', $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Update quantity (for stock adjustments)
    public function updateQuantity($new_quantity) {
        $query = "UPDATE " . $this->table_name . " SET quantity = :quantity WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':quantity', $new_quantity);
        $stmt->bindParam(':id', $this->id);
        
        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Delete product
    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(1, $this->id);

        if($stmt->execute()) {
            return true;
        }
        return false;
    }

    // Search products
    public function search($keywords) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE name LIKE :keywords OR brand LIKE :keywords OR sku LIKE :keywords
                 ORDER BY name";
        
        $stmt = $this->conn->prepare($query);
        $keywords = "%{$keywords}%";
        $stmt->bindParam(':keywords', $keywords);
        $stmt->execute();
        
        return $stmt;
    }

    // Get low stock items
    public function getLowStock($threshold = 10) {
        $query = "SELECT * FROM " . $this->table_name . " 
                 WHERE quantity <= :threshold 
                 ORDER BY quantity ASC";
        
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':threshold', $threshold);
        $stmt->execute();
        
        return $stmt;
    }
}
?>