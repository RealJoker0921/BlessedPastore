<?php
session_start();

if (!isset($_SESSION["user_id"], $_SESSION["user_name"])) {
    header("Location: index.php");
    exit;
}

require 'dbcon.php';

$adminName = $_SESSION["user_name"];

// Add or update product
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $id = $_POST["id"] ?? "";
    $name = trim($_POST["name"] ?? "");
    $sku = trim($_POST["sku"] ?? "");
    $category = trim($_POST["category"] ?? "");
    $price = (float) ($_POST["price"] ?? 0);
    $stock = (int) ($_POST["stock"] ?? 0);
    $lowStock = (int) ($_POST["low_stock_threshold"] ?? 5);

    if ($name !== "" && $sku !== "" && $price >= 0
        && $stock >= 0 && $lowStock >= 0) {
        try {
            if ($id !== "") {
                $stmt = $pdo->prepare(
                    "UPDATE products
                     SET name = ?, sku = ?, category = ?,
                         price = ?, stock = ?, low_stock_threshold = ?
                     WHERE id = ?"
                );

                $stmt->execute([
                    $name, $sku, $category, $price,
                    $stock, $lowStock, $id
                ]);
                $message = "Product updated successfully!";
            } else {
                $stmt = $pdo->prepare(
                    "INSERT INTO products
                     (name, sku, category, price, stock, low_stock_threshold)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $name, $sku, $category, $price,
                    $stock, $lowStock
                ]);
                $message = "Product added successfully!";
            }
        } catch (PDOException $e) {
            $message = "Unable to save product. Check that the SKU is unique.";
        }
    } else {
        $message = "Please enter valid product information.";
    }

    header("Location: product.php?message=" . urlencode($message));
    exit;
}

// Delete product
if (isset($_GET["delete"])) {
    $id = filter_input(INPUT_GET, "delete", FILTER_VALIDATE_INT);

    if ($id) {
        try {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Product deleted successfully!";
        } catch (PDOException $e) {
            $message = "Cannot delete this product because it may be linked to a sale.";
        }
    } else {
        $message = "Invalid product ID.";
    }

    header("Location: product.php?message=" . urlencode($message));
    exit;
}

// Load product for editing
$editProduct = null;

if (isset($_GET["edit"])) {
    $id = filter_input(INPUT_GET, "edit", FILTER_VALIDATE_INT);

    if ($id) {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $editProduct = $stmt->fetch(PDO::FETCH_ASSOC);
    }
}

// Search products
$search = trim($_GET["search"] ?? "");

$stmt = $pdo->query("SELECT * FROM products ORDER BY id DESC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function peso($amount) {
    return "₱" . number_format((float)$amount, 2);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Product Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css?v=202612040011">
</head>
<body>

<div class="layout">
    <aside class="sidebar">
        <div class="brand">
            <div class="brand-icon">B</div>
            <div>
                <h2>Blessed Pastore Sari-sari Store</h2>
                <small>PRODUCT MANAGEMENT</small>
            </div>
        </div>
        <p class="menu-title">WORKSPACE</p>
        <nav class="navigation">
            <a href="dashboard.php">
                <span aria-hidden="true"><i class="bi bi-speedometer2"></i></span> Dashboard
            </a>
            <a href="product.php" class="active">
                <span aria-hidden="true"><i class="bi bi-box-seam"></i></span> Products
            </a>
            <a href="suppliers.php">
                <span aria-hidden="true"><i class="bi bi-truck"></i></span> Suppliers
            </a>
            <a href="sales.php">
                <span aria-hidden="true"><i class="bi bi-graph-up-arrow"></i></span> Sales
            </a>
            <a href="reports.php">
                <span aria-hidden="true"><i class="bi bi-bar-chart-line"></i></span> Sales Reports
            </a>
        </nav>
        <div class="sidebar-footer">
            <span class="online-dot"></span>
            <div><strong>System status</strong><small>Database connected</small></div>
        </div>
    </aside>

<main class="main-content">
    <header class="topbar">
        <div>
            <h1>Product Management</h1>
            <p>Manage your store's products and inventory.</p>
        </div>

        <div class="admin">
                <div>
                    <strong><?= clean($adminName) ?></strong>
                    <small>Administrator</small>
                    <form method="post" action="logout.php">
                        <button class="logout-button" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
    </header>

    <?php if (isset($_GET["message"])): ?>
        <div class="notice">
            <?= clean($_GET["message"]) ?>
        </div>
    <?php endif; ?>

    <section class="panel">
        <h2><?= $editProduct ? "Edit Product" : "Add New Product" ?></h2>

        <form method="POST" action="product.php" class="product-form">
            <input type="hidden" name="id"
                   value="<?= clean($editProduct["id"] ?? "") ?>">

            <div class="form-group">
                <label for="name">Product Name</label>
                <input id="name" name="name" type="text"
                       placeholder="Enter product name"
                       value="<?= clean($editProduct["name"] ?? "") ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="sku">SKU</label>
                <input id="sku" name="sku" type="text"
                       placeholder="e.g. PROD-001"
                       value="<?= clean($editProduct["sku"] ?? "") ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="category">Category</label>
                <input id="category" name="category" type="text"
                       placeholder="e.g. Grocery"
                       value="<?= clean($editProduct["category"] ?? "") ?>">
            </div>

            <div class="form-group">
                <label for="price">Price (₱)</label>
                <input id="price" name="price" type="number"
                       min="0" step="0.01"
                       value="<?= clean($editProduct["price"] ?? "0.00") ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="stock">Stock Quantity</label>
                <input id="stock" name="stock" type="number" min="0"
                       value="<?= clean($editProduct["stock"] ?? "0") ?>"
                       required>
            </div>

            <div class="form-group">
                <label for="low_stock_threshold">Low-Stock Alert Level</label>
                <input id="low_stock_threshold" name="low_stock_threshold"
                       type="number" min="0"
                       value="<?= clean($editProduct["low_stock_threshold"] ?? "5") ?>"
                       required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn-primary">
                    <?= $editProduct ? "Update Product" : "Add Product" ?>
                </button>

                <?php if ($editProduct): ?>
                    <a href="product.php" class="btn-secondary">Cancel</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="panel">
        <div class="section-heading">
            <h2>Product List</h2>

            <form method="GET" action="product.php" class="search-form">
                <input id="productSearch" type="search" name="search"
                       placeholder="Search name, SKU, or category"
                       value="<?= clean($search) ?>">
                <button type="submit" class="btn-primary">Search</button>
                <a href="product.php" class="btn-secondary">Reset</a>
            </form>
        </div>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="productTableBody">
                <?php if (!$products): ?>
                    <tr>
                        <td colspan="8">No products found.</td>
                    </tr>
                <?php else: ?>
                    <?php $visibleProductCount = 0; ?>
                    <?php foreach ($products as $product): ?>
                        <?php
                        $searchableProduct = $product["name"] . " "
                            . $product["sku"] . " "
                            . $product["category"];
                        $matchesSearch = $search === ""
                            || stripos($searchableProduct, $search) !== false;
                        if ($matchesSearch) {
                            $visibleProductCount++;
                        }
                        ?>
                        <tr data-search="<?= clean(
                            $searchableProduct
                        ) ?>"<?= $matchesSearch ? "" : " hidden" ?>>
                            <td><?= clean($product["name"]) ?></td>
                            <td><?= clean($product["sku"]) ?></td>
                            <td><?= clean($product["category"]) ?></td>
                            <td><?= peso($product["price"]) ?></td>
                            <td><?= clean($product["stock"]) ?></td>
                            <td>
                                <?php if ((int)$product["stock"] === 0): ?>
                                    <span class="badge out">Out of Stock</span>
                                <?php elseif ((int)$product["stock"] <= (int)$product["low_stock_threshold"]): ?>
                                    <span class="badge low">Low Stock</span>
                                <?php else: ?>
                                    <span class="badge in">In Stock</span>
                                <?php endif; ?>
                            </td>
                            <td class="action-buttons">
                                <a class="btn-edit"
                                   href="product.php?edit=<?= (int)$product["id"] ?>">
                                    Edit
                                </a>

                                <button type="button" class="btn-delete"
                                        onclick="confirmProductDelete(
                                            <?= (int)$product["id"] ?>,
                                            <?= htmlspecialchars(
                                                json_encode(
                                                    $product["name"],
                                                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                                                ),
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>
                                        )">
                                    Delete
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="noProductMatches"<?= $visibleProductCount > 0 ? " hidden" : "" ?>>
                        <td colspan="7">No products match your search.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
<script>
function confirmProductDelete(id, name) {
    if (window.confirm(`Are you sure you want to delete product "${name}"?`)) {
        window.location.href = `product.php?delete=${encodeURIComponent(id)}`;
    }
}

const productSearch = document.getElementById("productSearch");
const noProductMatches = document.getElementById("noProductMatches");

if (productSearch && noProductMatches) {
    const productRows = Array.from(
        document.querySelectorAll("#productTableBody tr[data-search]")
    );

    productSearch.addEventListener("input", () => {
        const query = productSearch.value.trim().toLocaleLowerCase();
        let visibleRows = 0;

        productRows.forEach((row) => {
            const matches = row.dataset.search.toLocaleLowerCase().includes(query);
            row.hidden = !matches;
            if (matches) {
                visibleRows += 1;
            }
        });

        noProductMatches.hidden = visibleRows > 0;
    });
}
</script>
</body>
</html>