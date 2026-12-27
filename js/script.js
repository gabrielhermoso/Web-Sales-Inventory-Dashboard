
const productModal = document.getElementById('overLay');
function closeModal() {
    productModal.style.display = "none";
}


function openModal(){
    productModal.style.display = "flex";
}


function editProduct(button) {
    document.getElementById('addProduct').style.display = "none";
     document.getElementById('updateProduct').style.display = "flex";
    productModal.style.display = "flex";
    document.getElementById('modalTitle').textContent = "Edit Product";
   

    document.getElementById('productId').value = button.dataset.id;
    document.getElementById('productName').value = button.dataset.name;
    document.getElementById('price').value = button.dataset.price;
    document.getElementById('stock').value = button.dataset.stock;

    
    document.getElementById('productForm').action = 'actions/update-product.php';
    
}
function addProduct() {
    document.getElementById('productForm').reset();

    document.getElementById('productId').value = "";

    document.getElementById('modalTitle').textContent = "Add Product";

    document.getElementById('addProduct').style.display = "flex";
    document.getElementById('updateProduct').style.display = "none";

    document.getElementById('productForm').action = 'actions/create-product.php';

    productModal.style.display = "flex";
}

const searchFilterForm = document.getElementById('searchFilterForm');
const searchInput = document.getElementById('searchInput');
const filterSelect = document.getElementById('filter');

function applyFilters(){
    const params = new URLSearchParams();

    const searchValue = searchInput.value.trim();
    const filterValue = filterSelect.value;
    if(searchValue !== ''){
        params.set('search', searchValue);
    }
    if(filterValue !== ''){
        params.set('filter', filterValue);
    }

    const query = params.toString();

    window.location.href = query ? `index.php?${query}` : 'index.php';


}

searchFilterForm.addEventListener('submit', function(event){
    event.preventDefault();
    applyFilters();
});

filterSelect.addEventListener('change', applyFilters);



if (openModalAfterRedirect) {
    addProduct()
}
if (openEditModalAfterRedirect) {
    document.getElementById('addProduct').style.display = "none";
    document.getElementById('updateProduct').style.display = "flex";

    document.getElementById('modalTitle').textContent = "Edit Product";

    document.getElementById('productId').value = oldEditProduct.id;
    document.getElementById('productName').value = oldEditProduct.productname;
    document.getElementById('price').value = oldEditProduct.price;
    document.getElementById('stock').value = oldEditProduct.stock;

    document.getElementById('productForm').action = 'actions/update-product.php';

    productModal.style.display = "flex";
}

const flashMessage = document.getElementById('flashMessage');

if (flashMessage) {
    setTimeout(() => {
        flashMessage.style.display = "none";
    }, 2000);
}