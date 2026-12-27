    <?php

    require_once __DIR__ . '/includes/session.php';
    require_once __DIR__ . '/includes/inv-database.php';
    require_once __DIR__ . '/includes/flash.php';

    $flash = getFlash();

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }

    $userID = $_SESSION['user_id'];

    $filtered = $_GET['filter'] ?? '';
    $search = trim($_GET['search'] ?? '');

    $limit = 10;

    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    
    if($page < 1){
        $page = 1;
    }

    $where = "WHERE is_archived = 0 AND user_id = ?";

    $params = [$userID];

    if($filtered === 'low_stock_product'){
        $where .= " AND stock > 0 AND stock <= 5";
    }else if($filtered === 'in_stock'){
        $where .= " AND stock > 5";
    }else if($filtered === 'out_of_stock'){
        $where .= " AND stock === 0";
    }
    

    if($search !== ''){
        $where .= " AND productName LIKE ?";
        $params[] = '%' . $search . '%';
    }

    $countStmt = $conn->prepare("
        SELECT COUNT(*)
        FROM products
        $where
    ");

    $countStmt->execute($params);
    $totalProducts = (int) $countStmt->fetchColumn();
    $totalPages = (int) ceil($totalProducts / $limit);

    if($totalPages > 0 && $page > $totalPages){
        $page = $totalPages;
    }

    $offset = ($page - 1) * $limit;

    $sql = "
        SELECT * FROM
        products $where
        ORDER BY id DESC
        LIMIT $limit OFFSET $offset
    ";
    

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);



    $statStmt = $conn->prepare('
        SELECT 
            COUNT(*) AS total_products,
            COALESCE(SUM(stock), 0) AS total_stocks,
            COUNT(CASE WHEN stock <= 5 THEN 1 END) AS low_stocks
        FROM products
        WHERE is_archived = 0 and user_id = ?
    '); 

    $statStmt->execute([$userID]);

    $stats = $statStmt->fetch(PDO::FETCH_ASSOC);


    



    
    $openModal = $_SESSION['open_modal'] ?? false;
    unset($_SESSION['open_modal']);

    $openEditModal = $_SESSION['open_edit_modal'] ?? false;
    $oldEditProduct = $_SESSION['old_edit_product'] ?? [];

    unset($_SESSION['open_edit_modal']);
    unset($_SESSION['old_edit_product']);


    ?>


    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DDC Inventory</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="stylesheet" href="css/sidebar.css">
        <link rel="stylesheet" href="css/flash.css">
    </head>
    <body>

        <div class = "app-layout">
            <aside class ="sidebar">
                <div class="sidebar-brand">
                    <span class="brand-mark">D</span>
                    <span>DCC</span>
                </div>

                <nav class="sidebar-nav">
                    <a href="index.php" class="active">Products</a>
                </nav>

                 <form action="actions/logout-process.php" method="POST" class="logout-form">
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                    >
                    <button type="submit" class="logout-btn">Logout</button>
                </form>
            </aside>

        

            <main class="main-content">
                <div class="container">
                    <header>
                        <h1>DCC Inventory</h1>
                        <button class="add-btn" onclick ="openModal(); addProduct();">+ Add Product</button>
                    </header>

                    <div class="dashboard-cards">

                        <div class="stat-card">
                            <h3><img src="icons/box.png" alt="stat-image">Total Products</h3>
                            <p><?= $stats['total_products']?></p>
                        </div>

                        <div class="stat-card">
                            <h3><img src="icons/product.png" alt="stat-image">Total Stock</h3>
                            <p><?= $stats['total_stocks']?></p>
                        </div>

                        <div class="stat-card">
                            <h3><img src="icons/warning.png" alt="stat-image">Low Stock</h3>
                            <p><?= $stats['low_stocks']?></p>
                        </div>

                    </div>

                    <div class="search">
                        <form method="GET" action="index.php" id="searchFilterForm">

                            <input
                                type="text"
                                name="search"
                                id="searchInput"
                                class="search-input"
                                placeholder="Search products..."
                                value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <select name="filter" class="filter" id="filter">
                                <option value="">All</option>

                                <option value="low_stock_product"
                                    <?= $filtered === 'low_stock_product' ? 'selected' : '' ?>>
                                    Low stock
                                </option>

                                <option value="in_stock"
                                    <?= $filtered === 'in_stock' ? 'selected' : '' ?>>
                                    In stock
                                </option>

                                <option value="out_of_stock"
                                    <?= $filtered === 'out_of_stock' ? 'selected' : '' ?>>
                                    Out of stock
                                </option>
                            </select>

                            <button type="submit">Search</button>

                        </form>
                    </div>

                    <table class="product-table">
                        <thead>
                            <tr>
                        
                                <th>Product Name</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                            
                        </thead>
                        <tbody>
                            <?php if (count($products) > 0): ?>

                                <?php foreach ($products as $product): ?>
                                    <tr class = "product-rows">
                
                                        <td><?= htmlspecialchars($product['productName']) ?></td>
                                        <td>₱<?= number_format((float)$product['price'], 2) ?></td>
                                        <td><?= htmlspecialchars((string)$product['stock']) ?></td>
                                        <td>
                                            <?php $stock = (int) $product['stock']?>
                                            <?php if ($stock === 0): ?>
                                                <span class="status out-of-stock">Out of Stock</span>
                                            <?php elseif ($stock <= 5): ?>
                                                <span class="status low-stock">Low Stock</span>
                                            <?php else: ?>
                                                <span class="status in-stock">In stock</span>
                                            <?php endif ?>
                                        </td>
                                        <td>
                                            <div class="actions">
                                                <button
                                                    type="button"
                                                    onclick="editProduct(this)"
                                                    data-id="<?= htmlspecialchars((string)$product['id'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-name="<?= htmlspecialchars($product['productName'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-price="<?= htmlspecialchars((string)$product['price'], ENT_QUOTES, 'UTF-8') ?>"
                                                    data-stock="<?= htmlspecialchars((string)$product['stock'], ENT_QUOTES, 'UTF-8') ?>"
                                                >
                                                    Edit
                                                </button>

                                                <form action="actions/delete.php" method="POST">
                                                    <input
                                                        type="hidden" 
                                                        name="id" 
                                                        value="<?= htmlspecialchars($product['id']) ?>"
                                                    >   

                                                    <input
                                                        type="hidden" 
                                                        name="csrf_token" 
                                                        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                                                    >


                                                    <button type="submit" >Delete</button>
                                                </form>
                                            </div>
                                            
                                        </td>
                                    </tr>
                                <?php endforeach; ?>


                            <?php else: ?>

                            <tr>
                                <td colspan="5">No products found.</td>
                            </tr>

                            <?php endif; ?>
                        </tbody>
                    </table>

                    <div class="pagination">

                        <?php if($page > 1):?>
                            <a 
                                href="?page=<?= $page - 1?>&search=<?= urlencode($search)?>&filter=<?= urlencode($filtered) ?>"
                                class = "pagination-action"
                            >
                               <span><</span>Previous
                            </a>
                        <?php endif; ?>

                        <?php for ($i=1; $i <= $totalPages; $i++): ?>
                            <a 
                                href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&filter=<?= urlencode($filtered)?>"
                                class="<?= $page === $i ? 'active' : '' ?>"
                                id="pageNumber"
                            >
                                <?= $i ?>
                            </a>
                        <?php endfor; ?>

                        <?php if($page < $totalPages): ?>
                            <a 
                                href="?page=<?= $page + 1 ?>&search=<?= urlencode($search)?>&filter=<?= urlencode($filtered) ?>"
                                class = "pagination-action"
                            >
                                Next<span>></span>
                            </a>
                        <?php endif; ?>
                    </div>
                    <div id="overLay" class="over-lay">
                        <div class="product-modal">
                            <span id="closeProduct" onclick="closeModal()">&times</span>
                            <h2 id="modalTitle">Add Product</h2>
                            <div id ="flashMessage">
                                <?php if ($flash): ?>
                                    <div class="alert <?= htmlspecialchars($flash['type']) ?>">
                                        <?= htmlspecialchars($flash['message']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <form class="product-form" id ="productForm" action="" method="POST">
                                <input
                                    type="hidden"
                                    name="csrf_token"
                                    value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                                >
                                
                                <input type="hidden" name="id" id="productId">

                                <div class="input-box">  
                                    <input type="text" name="productname" id="productName" placeholder=" " required>
                                    <label for="productname" >Product Name</label>
                                </div>

                                <div class="input-box">
                                    <input type="number" name="price" id="price" placeholder =" " required>
                                    <label for="price" >Price</label>
                                </div>
                                
                                <div class="input-box">
                                    <input type="number" name="stock" id="stock" placeholder =" " required>
                                    <label for="stock">Stock</label>
                                </div>
                                

                                <button type="submit" id="addProduct">Add Product</button>

                                <button type="submit" id="updateProduct">Update Product</button>

                            </form>
                            
                        </div>
                    </div>
                </div>
            </main>

        </div>

        <script>
            const openModalAfterRedirect = <?= json_encode($openModal ?? false) ?>;
            const openEditModalAfterRedirect = <?= json_encode($openEditModal) ?>;
            const oldEditProduct = <?= json_encode($oldEditProduct) ?>;

            
        </script>
        
        <script src="js/script.js"></script>
        
    </body>
    </html>
