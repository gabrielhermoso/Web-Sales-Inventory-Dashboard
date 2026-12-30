// Dashboard: shows the totals and the products that need restocking.

// Ask the API for one group of products
function getProducts(filter) {
    return api('api/products.php?filter=' + filter);
}

function showStats(stats) {
    document.getElementById('totalProducts').textContent = stats.total_products;
    document.getElementById('totalStocks').textContent = stats.total_stocks;
    document.getElementById('lowStocks').textContent = stats.low_stocks;
    document.getElementById('totalValue').textContent = Number(stats.total_value).toLocaleString('en-PH', {
        style: 'currency',
        currency: 'PHP'
    });
}

function addCell(row, text, className) {
    const cell = row.insertCell();
    const span = document.createElement('span');
    span.textContent = text; // safe: never runs as HTML
    span.className = className || '';
    cell.appendChild(span);
}

function showRestockList(products) {
    const tableBody = document.getElementById('rows');

    if (products.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="3">All products are well stocked.</td></tr>';
        return;
    }

    for (const product of products) {
        const row = tableBody.insertRow();
        const isOut = Number(product.stock) === 0;

        addCell(row, product.productName);
        addCell(row, product.stock);
        addCell(row, isOut ? 'Out of Stock' : 'Low Stock',
            isOut ? 'status out-of-stock' : 'status low-stock');
    }
}

async function loadDashboard() {
    const loggedIn = await startSession();
    if (!loggedIn) {
        location.replace('login.html');
        return;
    }

    try {
        const user = await api('api/auth.php');
        document.getElementById('greeting').textContent = 'Welcome, ' + user.name;

        // The API returns up to 10 products for each group
        const outOfStock = await getProducts('out_of_stock');
        const lowStock = await getProducts('low_stock_product');

        showStats(outOfStock.stats);
        showRestockList(outOfStock.products.concat(lowStock.products));
    } catch (error) {
        alert(error.message);
    }
}

async function logout() {
    await api('api/auth.php', 'DELETE');
    location.replace('login.html');
}

document.getElementById('logout').addEventListener('click', logout);
loadDashboard();
