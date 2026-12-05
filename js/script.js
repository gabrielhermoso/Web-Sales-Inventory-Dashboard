const searchInput = document.getElementById('searchInput');
const productRows = document.querySelectorAll('.product-rows');

searchInput.addEventListener('input', (event)=>{
    const searchValue = event.target.value.toLowerCase();

    productRows.forEach((productRow) => {

        const productName = productRow.cells[1].textContent.toLowerCase();

        const matches = productName.includes(searchValue);

        productRow.style.display = matches ? "" : "none";
    })



})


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