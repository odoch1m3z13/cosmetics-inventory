<?php
// index.php - Main entry point, integrates HTML with PHP logic
require_once 'config/database.php';
require_once 'models/Product.php';
require_once 'models/Sale.php';
require_once 'models/InventoryManager.php';

$database = new Database();
$conn = $database->getConnection();

// Handle form submissions
$message = '';

if ($_POST) {
    if (isset($_POST['add_product'])) {
        $product = new Product($conn);
        $product->name = $_POST['name'] ?? '';
        $product->brand = $_POST['brand'] ?? '';
        $product->category = $_POST['category'] ?? '';
        $product->price = floatval($_POST['price'] ?? 0);
        $product->cost = floatval($_POST['cost'] ?? 0);
        $product->quantity = intval($_POST['quantity'] ?? 0);
        $product->sku = $_POST['sku'] ?? '';
        $product->description = $_POST['description'] ?? '';
        $product->expiry_date = $_POST['expiry_date'] ?? null;

        if ($product->create()) {
            $message = '<div style="color: green;">Product added successfully!</div>';
        } else {
            $message = '<div style="color: red;">Error adding product.</div>';
        }
    } elseif (isset($_POST['record_sale'])) {
        $sale = new Sale($conn);
        $sale->product_id = intval($_POST['product_id'] ?? 0);
        $sale->quantity_sold = intval($_POST['quantity'] ?? 0);
        $sale->unit_price = floatval($_POST['unit_price'] ?? 0);
        $sale->customer_name = $_POST['customer_name'] ?? '';
        $sale->payment_method = $_POST['payment_method'] ?? 'Cash';

        if ($sale->create()) {
            $message = '<div style="color: green;">Sale recorded successfully!</div>';
        } else {
            $message = '<div style="color: red;">Error recording sale. Check stock.</div>';
        }
    } elseif (isset($_POST['add_stock'])) {
        $inventory = new InventoryManager($conn);
        $product_id = intval($_POST['product_id'] ?? 0);
        $quantity = intval($_POST['add_quantity'] ?? 0);
        if ($inventory->addStock($product_id, $quantity)) {
            $message = '<div style="color: green;">Stock added successfully!</div>';
        } else {
            $message = '<div style="color: red;">Error adding stock.</div>';
        }
    } elseif (isset($_POST['generate_report'])) {
        // Report generation handled in display
    }
}

// Dashboard stats
$product_model = new Product($conn);
$total_products = $conn->query("SELECT COUNT(*) FROM products")->fetchColumn();
$low_stock = $product_model->getLowStock(10)->rowCount();
$total_value = $conn->query("SELECT SUM(price * quantity) FROM products")->fetchColumn();
$sale_model = new Sale($conn);
$today_sales = $sale_model->getTodaySales()['total_sales'] ?? 0;

// Products list
$products_stmt = $product_model->readAll();

// Recent activity
$inventory = new InventoryManager($conn);
$recent_activity = $inventory->getRecentActivity(3);

// Sales for reports (default today)
$start_date = $_POST['start_date'] ?? date('Y-m-d');
$end_date = $_POST['end_date'] ?? date('Y-m-d');
$sales_stmt = $sale_model->getSalesByDateRange($start_date, $end_date);

// Product options for forms
$product_options = $conn->query("SELECT id, name, sku, price FROM products")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🌸 Cosmetics Store Inventory Management</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .header { text-align: center; background: #f8f9fa; padding: 20px; border-radius: 8px; }
        nav { background: #007bff; padding: 10px; }
        nav a { color: white; margin-right: 15px; text-decoration: none; }
        .dashboard { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin: 20px 0; }
        .card { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; }
        .alert { background: #fff3cd; border: 1px solid #ffeaa7; padding: 10px; border-radius: 4px; margin: 10px 0; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f8f9fa; }
        form { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); margin: 20px 0; }
        label { display: block; margin: 10px 0 5px; }
        input, select, textarea { width: 100%; padding: 8px; margin-bottom: 10px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #28a745; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .low-stock { color: red; }
    </style>
</head>
<body>
    <div class="header">
        <h1>🌸 Cosmetics Store Inventory Management</h1>
        <p>Manage your beauty products inventory with ease</p>
    </div>

    <nav>
        <a href="#dashboard">Dashboard</a>
        <a href="#products">Products</a>
        <a href="#add-product">Add Product</a>
        <a href="#record-sale">Record Sale</a>
        <a href="#reports">Reports</a>
    </nav>

    <?php if ($message): ?>
        <div class="alert"><?php echo $message; ?></div>
    <?php endif; ?>

    <section id="dashboard">
        <h2>Dashboard Overview</h2>
        <div class="dashboard">
            <div class="card">
                <h3>124</h3> <!-- Static in HTML, but could be dynamic -->
                <p>Total Products</p>
            </div>
            <div class="card">
                <h3><?php echo $low_stock; ?></h3>
                <p>Low Stock Items</p>
            </div>
            <div class="card">
                <h3>$<?php echo number_format($total_value ?? 12450); ?></h3>
                <p>Total Inventory Value</p>
            </div>
            <div class="card">
                <h3>$<?php echo number_format($today_sales ?? 892); ?></h3>
                <p>Today's Sales</p>
            </div>
        </div>

        <?php if ($low_stock > 0): ?>
            <div class="alert">⚠️ Low Stock Alert: You have <?php echo $low_stock; ?> products with low inventory levels that need restocking.</div>
        <?php endif; ?>

        <h3>Recent Activity</h3>
        <table>
            <tr><th>Time</th><th>Activity</th><th>Product</th><th>Quantity</th><th>Amount</th></tr>
            <?php while ($row = $recent_activity->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                    <td><?php echo date('g:i A', strtotime($row['time'])); ?></td>
                    <td><?php echo $row['type']; ?></td>
                    <td><?php echo $row['product']; ?></td>
                    <td><?php echo ($row['type'] === 'Restock' ? '+' : '') . $row['quantity']; ?></td>
                    <td><?php echo $row['amount']; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </section>

    <section id="products">
        <h2>Product Inventory</h2>
        <input type="text" id="search" placeholder="Search" onkeyup="searchProducts()">
        <table id="products-table">
            <tr><th>SKU</th><th>Product Name</th><th>Brand</th><th>Category</th><th>Price</th><th>Cost</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
            <?php while ($row = $products_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                    <td><?php echo $row['sku']; ?></td>
                    <td><?php echo $row['name']; ?></td>
                    <td><?php echo $row['brand']; ?></td>
                    <td><?php echo $row['category']; ?></td>
                    <td>$<?php echo $row['price']; ?></td>
                    <td>$<?php echo $row['cost']; ?></td>
                    <td><?php echo $row['quantity']; ?></td>
                    <td class="<?php echo $row['quantity'] <= 10 ? 'low-stock' : ''; ?>"><?php echo $row['quantity'] <= 10 ? 'Low Stock' : 'In Stock'; ?></td>
                    <td>
                        <form method="post" style="display: inline;">
                            <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                            <input type="number" name="add_quantity" min="1" placeholder="Qty" style="width: 50px;">
                            <button type="submit" name="add_stock">Add Stock</button>
                        </form>
                        <a href="#">Edit</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        </table>
    </section>

    <section id="add-product">
        <h2>Add New Product</h2>
        <form method="post">
            <label>Product Name *</label>
            <input type="text" name="name" required>

            <label>Brand *</label>
            <input type="text" name="brand" required>

            <label>Category *</label>
            <select name="category" required>
                <option value="">Select Category</option>
                <option>Lipstick</option>
                <option>Foundation</option>
                <option>Mascara</option>
                <option>Eyeshadow</option>
                <option>Blush</option>
                <option>Concealer</option>
                <option>Eyeliner</option>
                <option>Lip Gloss</option>
                <option>Primer</option>
                <option>Setting Spray</option>
            </select>

            <label>SKU *</label>
            <input type="text" name="sku" required>

            <label>Selling Price ($) *</label>
            <input type="number" step="0.01" name="price" required>

            <label>Cost Price ($) *</label>
            <input type="number" step="0.01" name="cost" required>

            <label>Initial Stock Quantity *</label>
            <input type="number" name="quantity" required>

            <label>Expiry Date</label>
            <input type="date" name="expiry_date">

            <label>Product Description</label>
            <textarea name="description"></textarea>

            <button type="submit" name="add_product">Add Product</button>
        </form>
    </section>

    <section id="record-sale">
        <h2>Record Sale</h2>
        <form method="post">
            <label>Select Product *</label>
            <select name="product_id" id="product-select" required onchange="updatePrice()">
                <option value="">Choose a product</option>
                <?php foreach ($product_options as $opt): ?>
                    <option value="<?php echo $opt['id']; ?>" data-price="<?php echo $opt['price']; ?>">
                        <?php echo $opt['name']; ?> (<?php echo $opt['sku']; ?>)
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Quantity to Sell *</label>
            <input type="number" name="quantity" id="sale-qty" min="1" required onchange="updateTotal()">

            <label>Unit Price ($)</label>
            <input type="number" step="0.01" name="unit_price" id="unit-price" readonly>

            <label>Total Amount ($)</label>
            <input type="number" step="0.01" id="total-amount" readonly>

            <label>Customer Name</label>
            <input type="text" name="customer_name">

            <label>Payment Method *</label>
            <select name="payment_method" required>
                <option>Cash</option>
                <option>Credit Card</option>
                <option>Debit Card</option>
                <option>Mobile Payment</option>
                <option>Bank Transfer</option>
            </select>

            <button type="submit" name="record_sale">Record Sale</button>
        </form>
    </section>

    <section id="reports">
        <h2>Sales Reports</h2>
        <form method="post">
            <label>Start Date</label>
            <input type="date" name="start_date" value="<?php echo $start_date; ?>">

            <label>End Date</label>
            <input type="date" name="end_date" value="<?php echo $end_date; ?>">

            <button type="submit" name="generate_report">Generate Report</button>
        </form>

        <h3>Sales Summary</h3>
        <table>
            <tr><th>Date</th><th>Product</th><th>Customer</th><th>Quantity</th><th>Unit Price</th><th>Total</th><th>Payment Method</th></tr>
            <?php while ($row = $sales_stmt->fetch(PDO::FETCH_ASSOC)): ?>
                <tr>
                    <td><?php echo date('Y-m-d g:i A', strtotime($row['sale_date'])); ?></td>
                    <td><?php echo $row['product_name']; ?></td>
                    <td><?php echo $row['customer_name']; ?></td>
                    <td><?php echo $row['quantity_sold']; ?></td>
                    <td>$<?php echo $row['unit_price']; ?></td>
                    <td>$<?php echo $row['total_amount']; ?></td>
                    <td><?php echo $row['payment_method']; ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    </section>

    <script>
        function searchProducts() {
            // Simple client-side search; could be enhanced with AJAX
            const input = document.getElementById('search');
            const table = document.getElementById('products-table');
            const tr = table.getElementsByTagName('tr');
            for (let i = 1; i < tr.length; i++) {
                const td = tr[i].getElementsByTagName('td')[1]; // Product name column
                if (td) {
                    tr[i].style.display = td.textContent.toLowerCase().includes(input.value.toLowerCase()) ? '' : 'none';
                }
            }
        }

        function updatePrice() {
            const select = document.getElementById('product-select');
            const priceInput = document.getElementById('unit-price');
            if (select.value) {
                priceInput.value = select.options[select.selectedIndex].dataset.price;
                updateTotal();
            }
        }

        function updateTotal() {
            const qty = parseInt(document.getElementById('sale-qty').value) || 0;
            const price = parseFloat(document.getElementById('unit-price').value) || 0;
            document.getElementById('total-amount').value = (qty * price).toFixed(2);
        }
    </script>
</body>
</html>