const $ = (id) => document.getElementById(id);
const form = $('productForm');
let page = 1;
let editId = null;

// textContent keeps user input from running as HTML
function element(tag, text = '', className = '') {
    const node = document.createElement(tag);
    node.textContent = text;
    node.className = className;
    return node;
}

function button(text, onClick, className = '') {
    const node = element('button', text, className);
    node.type = 'button';
    node.addEventListener('click', onClick);
    return node;
}

async function loadProducts() {
    const query = new URLSearchParams({ search: $('searchInput').value.trim(), filter: $('filter').value, page });
    try {
        const data = await api(`api/products.php?${query}`);
        page = data.page;
        $('totalProducts').textContent = data.stats.total_products;
        $('totalStocks').textContent = data.stats.total_stocks;
        $('lowStocks').textContent = data.stats.low_stocks;
        renderRows(data.products);
        renderPages(data.totalPages);
    } catch (error) {
        alert(error.message);
    }
}

function renderRows(products) {
    $('rows').replaceChildren(...products.map((product) => {
        const stock = Number(product.stock);
        const [label, style] = stock === 0 ? ['Out of Stock', 'out-of-stock']
            : stock <= 5 ? ['Low Stock', 'low-stock'] : ['In stock', 'in-stock'];

        const row = element('tr', '', 'product-rows');
        const status = element('td');
        status.append(element('span', label, `status ${style}`));
        const actions = element('div', '', 'actions');
        actions.append(button('Edit', () => openModal(product)), button('Delete', () => removeProduct(product)));
        const cell = element('td');
        cell.append(actions);

        const price = Number(product.price).toLocaleString('en-PH', { style: 'currency', currency: 'PHP' });
        row.append(element('td', product.productName), element('td', price), element('td', stock), status, cell);
        return row;
    }));

    if (!products.length) {
        const cell = element('td', 'No products found.');
        cell.colSpan = 5;
        const row = element('tr');
        row.append(cell);
        $('rows').append(row);
    }
}

function renderPages(total) {
    $('pagination').replaceChildren(...Array.from({ length: total }, (_, i) =>
        button(String(i + 1), () => { page = i + 1; loadProducts(); }, page === i + 1 ? 'active' : '')));
}

function openModal(product) {
    form.reset();
    editId = product ? product.id : null;
    $('message').textContent = '';
    $('message').className = '';
    $('modalTitle').textContent = product ? 'Edit Product' : 'Add Product';
    $('save').textContent = product ? 'Update Product' : 'Add Product';
    if (product) {
        form.productname.value = product.productName;
        form.price.value = product.price;
        form.stock.value = product.stock;
    }
    $('overLay').style.display = 'flex';
}

const closeModal = () => { $('overLay').style.display = 'none'; };

async function removeProduct(product) {
    if (!confirm(`Delete ${product.productName}?`)) return;
    try {
        await api(`api/products.php?id=${product.id}`, 'DELETE');
        loadProducts();
    } catch (error) {
        alert(error.message);
    }
}

form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const url = editId ? `api/products.php?id=${editId}` : 'api/products.php';
    try {
        await api(url, editId ? 'PUT' : 'POST', Object.fromEntries(new FormData(form)));
        closeModal();
        loadProducts();
    } catch (error) {
        $('message').textContent = error.message;
        $('message').className = 'alert error';
    }
});

$('addButton').addEventListener('click', () => openModal());
$('closeProduct').addEventListener('click', closeModal);
$('searchFilterForm').addEventListener('submit', (event) => { event.preventDefault(); page = 1; loadProducts(); });
$('filter').addEventListener('change', () => { page = 1; loadProducts(); });
$('logout').addEventListener('click', async () => {
    await api('api/auth.php', 'DELETE');
    location.replace('login.html');
});

startSession()
    .then((loggedIn) => loggedIn ? loadProducts() : location.replace('login.html'))
    .catch((error) => alert(error.message));
