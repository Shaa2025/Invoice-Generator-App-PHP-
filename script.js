// Search functionality for customers and products
document.addEventListener('DOMContentLoaded', function() {
    const searchInputs = document.querySelectorAll('#search');
    searchInputs.forEach(input => {
        input.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const table = this.closest('.card-body').querySelector('table');
            const rows = table.querySelectorAll('tbody tr');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
        });
    });

    // Edit customer modal
    const editButtons = document.querySelectorAll('.edit-btn');
    editButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('editModal'));
            document.getElementById('editId').value = this.dataset.id;
            document.getElementById('editName').value = this.dataset.name;
            document.getElementById('editEmail').value = this.dataset.email || '';
            document.getElementById('editPhone').value = this.dataset.phone || '';
            document.getElementById('editAddress').value = this.dataset.address || '';
            modal.show();
        });
    });

    // Delete customer modal
    const deleteButtons = document.querySelectorAll('.delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = new bootstrap.Modal(document.getElementById('deleteModal'));
            document.getElementById('deleteId').value = this.dataset.id;
            document.getElementById('deleteName').textContent = this.dataset.name;
            modal.show();
        });
    });

    // Invoice form functionality
    if (document.getElementById('invoiceForm')) {
        let itemIndex = 1;

        // Add item button
        document.getElementById('addItemBtn').addEventListener('click', function() {
            addItemRow();
        });

        // Product selection change
        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('product-select')) {
                updatePrice(e.target);
            }
        });

        // Quantity input change
        document.addEventListener('input', function(e) {
            if (e.target.classList.contains('quantity-input')) {
                updateTotal(e.target.closest('.item-row'));
            }
        });

        // Remove item button
        document.addEventListener('click', function(e) {
            if (e.target.classList.contains('remove-item-btn')) {
                e.target.closest('.item-row').remove();
                updateGrandTotal();
            }
        });

        function addItemRow() {
            const container = document.getElementById('itemsContainer');
            const row = document.createElement('div');
            row.className = 'item-row row mb-3';
            row.innerHTML = `
                <div class="col-md-4">
                    <select class="form-control product-select" name="items[${itemIndex}][product_id]" required>
                        <option value="">Select Product</option>
                        ${getProductOptions()}
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control quantity-input" name="items[${itemIndex}][quantity]" placeholder="Qty" min="1" value="1" required>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" class="form-control price-input" name="items[${itemIndex}][price]" placeholder="Price" readonly>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" class="form-control total-input" name="items[${itemIndex}][total]" placeholder="Total" readonly>
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-danger remove-item-btn">Remove</button>
                </div>
            `;
            container.appendChild(row);
            itemIndex++;
        }

        function getProductOptions() {
            const select = document.querySelector('.product-select');
            return select.innerHTML;
        }

        function updatePrice(select) {
            const selectedOption = select.options[select.selectedIndex];
            const price = selectedOption.getAttribute('data-price') || 0;
            const row = select.closest('.item-row');
            row.querySelector('.price-input').value = price;
            updateTotal(row);
        }

        function updateTotal(row) {
            const quantity = parseFloat(row.querySelector('.quantity-input').value) || 0;
            const price = parseFloat(row.querySelector('.price-input').value) || 0;
            const total = quantity * price;
            row.querySelector('.total-input').value = total.toFixed(2);
            updateGrandTotal();
        }

        function updateGrandTotal() {
            const totals = document.querySelectorAll('.total-input');
            let grandTotal = 0;
            totals.forEach(total => {
                grandTotal += parseFloat(total.value) || 0;
            });
            document.getElementById('grandTotal').textContent = '$' + grandTotal.toFixed(2);
        }
    }
});
