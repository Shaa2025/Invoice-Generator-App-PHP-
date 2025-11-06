<?php
include 'db.php';

// Fetch customers and products for dropdowns
$customers_sql = "SELECT id, name FROM customers ORDER BY name";
$customers_result = $conn->query($customers_sql);
$customers = $customers_result->fetch_all(MYSQLI_ASSOC);

$products_sql = "SELECT id, name, price FROM products ORDER BY name";
$products_result = $conn->query($products_sql);
$products = $products_result->fetch_all(MYSQLI_ASSOC);

// Handle invoice creation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['create_invoice'])) {
    $customer_id = $_POST['customer_id'];
    $invoice_date = $_POST['invoice_date'];
    $due_date = $_POST['due_date'];
    $invoice_number = $_POST['invoice_number'];
    $items = $_POST['items'];

    // Calculate total
    $total = 0;
    foreach ($items as $item) {
        $total += $item['quantity'] * $item['price'];
    }

    // Insert invoice
    $sql = "INSERT INTO invoices (invoice_number, customer_id, invoice_date, due_date, total) VALUES (?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sisss", $invoice_number, $customer_id, $invoice_date, $due_date, $total);
    $stmt->execute();
    $invoice_id = $stmt->insert_id;
    $stmt->close();

    // Insert invoice items
    foreach ($items as $item) {
        $sql = "INSERT INTO invoice_items (invoice_id, product_id, quantity, price, total) VALUES (?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $item_total = $item['quantity'] * $item['price'];
        $stmt->bind_param("iiidd", $invoice_id, $item['product_id'], $item['quantity'], $item['price'], $item_total);
        $stmt->execute();
        $stmt->close();
    }

    // Redirect to PDF generation
    header("Location: generate_pdf.php?id=" . $invoice_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Invoice - Invoice Generator</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="#">Invoice Generator</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="index.html">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="customers.php">Customers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="products.php">Products</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="invoice.php">Create Invoice</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h1>Create Invoice</h1>

        <form method="POST" id="invoiceForm">
            <div class="card mb-4">
                <div class="card-header">
                    <h5>Invoice Details</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="invoice_number" class="form-label">Invoice Number</label>
                                <input type="text" class="form-control" id="invoice_number" name="invoice_number"
                                    required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="customer_id" class="form-label">Customer</label>
                                <select class="form-control" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($customers as $customer): ?>
                                    <option value="<?php echo $customer['id']; ?>">
                                        <?php echo htmlspecialchars($customer['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="invoice_date" class="form-label">Invoice Date</label>
                                <input type="date" class="form-control" id="invoice_date" name="invoice_date" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="mb-3">
                                <label for="due_date" class="form-label">Due Date</label>
                                <input type="date" class="form-control" id="due_date" name="due_date">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header">
                    <h5>Invoice Items</h5>
                    <button type="button" class="btn btn-sm btn-success" id="addItemBtn">Add Item</button>
                </div>
                <div class="card-body">
                    <div id="itemsContainer">
                        <div class="item-row row mb-3">
                            <div class="col-md-4">
                                <select class="form-control product-select" name="items[0][product_id]" required>
                                    <option value="">Select Product</option>
                                    <?php foreach ($products as $product): ?>
                                    <option value="<?php echo $product['id']; ?>"
                                        data-price="<?php echo $product['price']; ?>">
                                        <?php echo htmlspecialchars($product['name']); ?> -
                                        $<?php echo number_format($product['price'], 2); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <input type="number" class="form-control quantity-input" name="items[0][quantity]"
                                    placeholder="Qty" min="1" required>
                            </div>
                            <div class="col-md-2">
                                <input type="number" step="0.01" class="form-control price-input" name="items[0][price]"
                                    placeholder="Price" readonly>
                            </div>
                            <div class="col-md-2">
                                <input type="number" step="0.01" class="form-control total-input" name="items[0][total]"
                                    placeholder="Total" readonly>
                            </div>
                            <div class="col-md-2">
                                <button type="button" class="btn btn-sm btn-danger remove-item-btn">Remove</button>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-8"></div>
                        <div class="col-md-4">
                            <div class="d-flex justify-content-between">
                                <strong>Total:</strong>
                                <strong id="grandTotal">$0.00</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <button type="submit" name="create_invoice" class="btn btn-primary">Generate PDF Invoice</button>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
</body>

</html>