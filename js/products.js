// The products page: load, show, add, edit and delete products.



let currentPage = 1;
let editingId = null; // null means we are adding a new product

const form = document.getElementById('productForm');
const modal = document.getElementById('overLay');

function getElement(id) {
    return document.getElementById(id);
}

// ---------- 1. Load products from the API ----------

async function loadProducts() {
    const query = new URLSearchParams({
        search: getElement('searchInput').value.trim(),
        filter: getElement('filter').value,
        page: currentPage
    });

    try {
        const data = await api('api/products.php?' + query);
        currentPage = data.page;
        showStats(data.stats);
        showProducts(data.products);
        showPageButtons(data.totalPages);
    } catch (error) {
        alert(error.message);
    }
}


// ---------- 2. Show the data on the page ----------

function showStats(stats) {
    getElement('totalProducts').textContent = stats.total_products;
    getElement('totalStocks').textContent = stats.total_stocks;
    getElement('lowStocks').textContent = stats.low_stocks;
}

function showProducts(products) {
    const tableBody = getElement('rows');
    tableBody.innerHTML = '';

    if (products.length === 0) {
        tableBody.innerHTML = '<tr><td colspan="6">No products found.</td></tr>';
        return;
    }

    for (const product of products) {
        tableBody.appendChild(createRow(product));
    }
}

function createRow(product) {
    const row = document.createElement('tr');

    row.appendChild(createCell(product.productName));
    row.appendChild(createCell('₱' + Number(product.price).toFixed(2)));
    row.appendChild(createCell(product.stock));
    row.appendChild(createStatusCell(Number(product.stock)));
    row.appendChild(createCell(product.category_name || '-'));
    row.appendChild(createActionCell(product));

    return row;
}

// textContent shows text safely. User input can never run as HTML.
function createCell(text) {
    const cell = document.createElement('td');
    cell.textContent = text;
    return cell;
}

function createStatusCell(stock) {
    const badge = document.createElement('span');

    if (stock === 0) {
        badge.textContent = 'Out of Stock';
        badge.className = 'status out-of-stock';
    } else if (stock <= 5) {
        badge.textContent = 'Low Stock';
        badge.className = 'status low-stock';
    } else {
        badge.textContent = 'In stock';
        badge.className = 'status in-stock';
    }

    const cell = document.createElement('td');
    cell.appendChild(badge);
    return cell;
}

function createActionCell(product) {
    const wrapper = document.createElement('div');
    wrapper.className = 'actions';
    wrapper.appendChild(createIconButton('Edit', 'edit', () => openEditForm(product)));
    wrapper.appendChild(createIconButton('Delete', 'delete', () => deleteProduct(product)));

    const cell = document.createElement('td');
    cell.appendChild(wrapper);
    return cell;
}

function createButton(text, onClick) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = text;
    button.addEventListener('click', onClick);
    return button;
}

// A button with a picture from the icons folder
function createIconButton(label, type, onClick) {
    const button = createButton('', onClick);
    button.className = 'icon-button ' + type;
    button.title = label; // shows when you hover

    const image = document.createElement('img');
    image.src = 'icons/' + type + '.png';
    image.alt = label;
    image.onerror = () => (button.textContent = label); // show text if the icon is missing

    button.appendChild(image);
    return button;
}

function showPageButtons(totalPages) {
    const pagination = getElement('pagination');
    pagination.innerHTML = '';

    for (let page = 1; page <= totalPages; page++) {
        const button = createButton(page, () => goToPage(page));
        if (page === currentPage) {
            button.className = 'active';
        }
        pagination.appendChild(button);
    }
}

function goToPage(page) {
    currentPage = page;
    loadProducts();
}

// ---------- 3. The add / edit form ----------

function openForm(title, buttonText) {
    getElement('modalTitle').textContent = title;
    getElement('save').textContent = buttonText;
    showFormError('');
    modal.style.display = 'flex';
}

function openAddForm() {
    editingId = null;
    form.reset();
    openForm('Add Product', 'Add Product');
}

function openEditForm(product) {
    editingId = product.id;
    form.elements.productname.value = product.productName;
    form.elements.price.value = product.price;
    form.elements.stock.value = product.stock;
    openForm('Edit Product', 'Update Product');
    form.elements.category_id.value = product.category_id ?? '';
}

function closeForm() {
    modal.style.display = 'none';
}

function showFormError(text) {
    const message = getElement('message');
    message.textContent = text;
    message.className = text ? 'alert error' : '';
}

async function saveProduct(event) {
    event.preventDefault(); // stop the page from reloading

    const product = Object.fromEntries(new FormData(form));

    try {
        if (editingId === null) {
            await api('api/products.php', 'POST', product);
        } else {
            await api('api/products.php?id=' + editingId, 'PUT', product);
        }
        closeForm();
        loadProducts();
    } catch (error) {
        showFormError(error.message);
    }
}

// ---------- 4. Delete and logout ----------

async function deleteProduct(product) {
    if (!confirm('Delete ' + product.productName + '?')) {
        return;
    }

    try {
        await api('api/products.php?id=' + product.id, 'DELETE');
        loadProducts();
    } catch (error) {
        alert(error.message);
    }
}

async function logout() {
    await api('api/auth.php', 'DELETE');
    location.replace('login.html');
}

// ---------- 5. Connect buttons and start ----------

function searchProducts(event) {
    event.preventDefault();
    goToPage(1);
}

async function loadCategories(){
    try{
        const data = await api('api/categories.php');

        const select = getElement('category');

        for (const category of data.categories){
            const option = document.createElement('option');
            option.value = category.id;
            option.textContent = category.category_name;

            select.appendChild(option);
        }
    }catch(error){
        alert(error.message);
    }
}

async function start() {
    const loggedIn = await startSession();

    if (loggedIn) {
        loadProducts();
        loadCategories();
    } else {
        location.replace('login.html');
    }
}

form.addEventListener('submit', saveProduct);
getElement('addButton').addEventListener('click', openAddForm);
getElement('closeProduct').addEventListener('click', closeForm);
getElement('searchFilterForm').addEventListener('submit', searchProducts);
getElement('filter').addEventListener('change', () => goToPage(1));
getElement('logout').addEventListener('click', logout);
start();
