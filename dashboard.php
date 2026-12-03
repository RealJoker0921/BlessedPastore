<?php
session_start();

if (!isset($_SESSION["user_id"], $_SESSION["user_name"])) {
    header("Location: index.php");
    exit;
}

require 'dbcon.php';

$adminName = $_SESSION["user_name"];

// Dashboard statistics
$totalProducts = $pdo->query(
    "SELECT COUNT(*) FROM products"
)->fetchColumn();

$totalStock = $pdo->query(
    "SELECT COALESCE(SUM(stock), 0) FROM products"
)->fetchColumn();

$totalRevenue = $pdo->query(
    "SELECT COALESCE(SUM(total), 0) FROM sales"
)->fetchColumn();

$totalTransactions = $pdo->query(
    "SELECT COUNT(*) FROM sales"
)->fetchColumn();

// Low-stock products
$lowStock = $pdo->query(
    "SELECT * FROM products
     WHERE stock <= low_stock_threshold
     ORDER BY stock ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Recent sales
$recentSales = $pdo->query(
    "SELECT * FROM sales
     ORDER BY sold_at DESC
     LIMIT 5"
)->fetchAll(PDO::FETCH_ASSOC);

function peso($amount) {
    return "₱" . number_format((float)$amount, 2);
}

function clean($value) {
    return htmlspecialchars(
        (string)($value ?? ""),
        ENT_QUOTES,
        "UTF-8"
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>StockWise | Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="style.css?v=202612040011">
</head>

<body>

<div class="layout">

    <!-- SIDEBAR -->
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
            <a href="dashboard.php" class="active">
                <span aria-hidden="true"><i class="bi bi-speedometer2"></i></span> Dashboard
            </a>

            <a href="product.php">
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
            <div>
                <strong>System status</strong>
                <small>Database connected</small>
            </div>
        </div>

    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">

        <header class="topbar">
            <div>
                <p class="eyebrow">Blessed Pastore WORKSPACE</p>
                <h1>Dashboard</h1>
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

        <!-- WELCOME SECTION -->
        <section class="welcome">
            <div>
                <p>OVERVIEW</p>
                <h2>Welcome back, <?= clean($adminName) ?>!</h2>
                <span>
                    Here's what's happening with your store today.
                </span>
            </div>

        </section>

        <!-- STATISTICS CARDS -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-heading">
                    <span>Total Products</span>
                    <span class="icon" aria-hidden="true"><i class="bi bi-box-seam"></i></span>
                </div>

                <h2>
                    <?= number_format((int)$totalProducts) ?>
                </h2>

                <p>Products in your catalog</p>
            </div>

            <div class="stat-card">
                <div class="stat-heading">
                    <span>Units in Stock</span>
                    <span class="icon" aria-hidden="true"><i class="bi bi-boxes"></i></span>
                </div>

                <h2>
                    <?= number_format((int)$totalStock) ?>
                </h2>

                <p>Total inventory quantity</p>
            </div>

            <div class="stat-card">
                <div class="stat-heading">
                    <span>Total Sales Revenue</span>
                    <span class="icon" aria-hidden="true"><i class="bi bi-cash-stack"></i></span>
                </div>

                <h2 class="revenue">
                    <?= peso($totalRevenue) ?>
                </h2>

                <p>Revenue from recorded sales</p>
            </div>

            <div class="stat-card">
                <div class="stat-heading">
                    <span>Transactions</span>
                    <span class="icon" aria-hidden="true"><i class="bi bi-receipt"></i></span>
                </div>

                <h2>
                    <?= number_format((int)$totalTransactions) ?>
                </h2>

                <p>Recorded sales transactions</p>
            </div>

        </section>

        <!-- RECENT SALES AND STOCK ALERTS -->
        <section class="content-grid">

            <!-- RECENT SALES -->
            <div class="panel">

                <div class="panel-header">
                    <div>
                        <h3>Recent Sales</h3>
                        <p>Latest recorded transactions</p>
                    </div>

                    <a href="reports.php">View Reports <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                </div>

                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>SKU</th>
                                <th>Quantity</th>
                                <th>Total</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>
                        <?php if (empty($recentSales)): ?>

                            <tr>
                                <td colspan="5" class="empty">
                                    No sales recorded yet.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($recentSales as $sale): ?>
                                <tr>
                                    <td>
                                        <strong>
                                            <?= clean($sale["product_name"]) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= clean($sale["sku"]) ?>
                                    </td>

                                    <td>
                                        <?= (int)$sale["quantity"] ?>
                                    </td>

                                    <td class="amount">
                                        <?= peso($sale["total"]) ?>
                                    </td>

                                    <td>
                                        <?= date(
                                            "M j, Y",
                                            strtotime($sale["sold_at"])
                                        ) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

            <!-- INVENTORY ALERTS -->
            <div class="panel">

                <div class="panel-header">
                    <div>
                        <h3>Inventory Alerts</h3>
                        <p>Products needing attention</p>
                    </div>

                    <span class="alert-count">
                        <?= count($lowStock) ?>
                    </span>
                </div>

                <div class="alert-list">

                    <?php if (empty($lowStock)): ?>

                        <p class="empty">
                            All products have sufficient stock.
                        </p>

                    <?php else: ?>

                        <?php foreach (
                            array_slice($lowStock, 0, 6) as $product
                        ): ?>

                            <div class="alert-item">

                                <div class="product-icon" aria-hidden="true">
                                    <i class="bi bi-exclamation-triangle"></i>
                                </div>

                                <div class="product-details">
                                    <strong>
                                        <?= clean($product["name"]) ?>
                                    </strong>

                                    <small>
                                        <?= clean($product["sku"]) ?>
                                    </small>
                                </div>

                                <?php if ((int)$product["stock"] === 0): ?>

                                    <span class="badge out">
                                        Out of stock
                                    </span>

                                <?php else: ?>

                                    <span class="badge low">
                                        <?= (int)$product["stock"] ?>
                                        left
                                    </span>

                                <?php endif; ?>

                            </div>

                        <?php endforeach; ?>

                    <?php endif; ?>

                </div>

                <a href="product.php"
                   class="button outline-button full-button">
                    Manage Inventory
                </a>

            </div>

        </section>

    </main>

</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
  const search = document.getElementById('tableSearch');
  if (search) {
    search.addEventListener('input', () => {
      const table = document.querySelector('table[id$="Table"]');
      if (!table) return;
      const term = search.value.toLowerCase().trim();
      table.querySelectorAll('tbody tr').forEach(row => {
        row.hidden = !row.innerText.toLowerCase().includes(term);
      });
    });
  }

  const product = document.getElementById('saleProduct');
  const quantity = document.getElementById('saleQuantity');
  const priceEl = document.getElementById('salePrice');
  const stockEl = document.getElementById('saleStock');
  const totalEl = document.getElementById('saleTotal');
  const saleForm = document.getElementById('saleForm');
  const peso = n => '₱' + Number(n || 0).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});

  function updateSaleEstimate() {
    if (!product || !quantity) return;
    const option = product.options[product.selectedIndex];
    const price = Number(option?.dataset.price || 0);
    const stock = Number(option?.dataset.stock || 0);
    const qty = Math.max(0, Number(quantity.value || 0));
    priceEl.textContent = peso(price);
    stockEl.textContent = option?.value ? stock + ' units' : '—';
    totalEl.textContent = peso(price * qty);
    quantity.max = stock || 1;
    quantity.setCustomValidity(option?.value && qty > stock ? 'Quantity exceeds available stock.' : '');
  }
  if (product) {
    product.addEventListener('change', updateSaleEstimate);
    quantity.addEventListener('input', updateSaleEstimate);
    updateSaleEstimate();
  }
  if (saleForm) {
    saleForm.addEventListener('submit', event => {
      const option = product.options[product.selectedIndex];
      const stock = Number(option?.dataset.stock || 0);
      const qty = Number(quantity.value || 0);
      if (!option?.value) {
        event.preventDefault();
        alert('Please select a product.');
      } else if (qty < 1 || qty > stock) {
        event.preventDefault();
        alert(stock === 0 ? 'This product is out of stock.' : `Only ${stock} unit(s) are available.`);
      } else if (!confirm(`Record sale of ${qty} × ${option.text.split(' — ')[0]}?`)) {
        event.preventDefault();
      }
    });
  }

  document.querySelectorAll('form[data-validate]').forEach(form => {
    form.addEventListener('submit', event => {
      if (!form.checkValidity()) {
        event.preventDefault();
        form.reportValidity();
      }
    });
  });
});

function exportTableCSV(tableId, filename) {
  const table = document.getElementById(tableId);
  if (!table) return;
  const rows = [...table.querySelectorAll('tr')].filter(row => !row.hidden);
  const csv = rows.map(row => [...row.querySelectorAll('th,td')].map(cell => {
    const value = cell.innerText.trim().replace(/"/g, '""');
    return `"${value}"`;
  }).join(',')).join('\r\n');
  const blob = new Blob(['\ufeff' + csv], {type:'text/csv;charset=utf-8;'});
  const url = URL.createObjectURL(blob);
  const link = document.createElement('a');
  link.href = url;
  link.download = filename;
  document.body.appendChild(link);
  link.click();
  link.remove();
  URL.revokeObjectURL(url);
}

</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>