    <?php

    require_once __DIR__ . "/includes/session.php";
    

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    if (empty($_SESSION['user_id'])) {
        header('Location: auth.php');
        exit;
    }
    $userID = $_SESSION['user_id'];

    require_once __DIR__ . '/includes/inv-database.php';


    $stmt = $conn->prepare('SELECT * FROM products WHERE is_archived = 0 and user_id=?');

    $stmt->execute([$userID]);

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


    



    ?>


    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>DDC Inventory</title>
        <link rel="stylesheet" href="css/style.css">
        <link rel="stylesheet" href="css/sidebar.css">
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
                        <button class="add-btn" onclick ="openModal(); addProduct()">+ Add Product</button>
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

                    
                    <div class="input">
                        <input
                            type="text"
                            id="searchInput"
                            class="search-input"
                            placeholder="Search products..."
                        >
                    </div>
                    

                    <table class="product-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Product Name</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Created At</th>
                                <th>Updated At</th>
                                <th>Action</th>
                            </tr>
                            
                        </thead>
                        <tbody>
                            <?php if (count($products) > 0): ?>

                                <?php foreach ($products as $product): ?>
                                    <tr class = "product-rows">
                                        <td><?= htmlspecialchars((string)$product['id']) ?></td>
                                        <td><?= htmlspecialchars($product['productName']) ?></td>
                                        <td>₱<?= number_format((float)$product['price'], 2) ?></td>
                                        <td><?= htmlspecialchars((string)$product['stock']) ?></td>
                                        <td><?= htmlspecialchars($product['created_at']) ?></td>
                                        <td><?= htmlspecialchars($product['updated_at']) ?></td>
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
                                <td colspan="7">No products found.</td>
                            </tr>

                            <?php endif; ?>
                        </tbody>
                    </table>


                    <div id="overLay" class="over-lay">
                        <div class="product-modal">
                            <span id="closeProduct" onclick="closeModal()">&times</span>
                            <h2 id="modalTitle">Add Product</h2>
                            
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
        
        <script src="js/script.js"></script>
        
    </body>
    </html>
