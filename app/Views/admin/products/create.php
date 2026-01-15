<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Add New Product<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/products') ?>">Product Management</a></li>
<li class="breadcrumb-item active">Add New Product</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Add New Product</h4>
                        <p class="text-muted mt-1">Create a new product for your inventory</p>
                    </div>
                    <div>
                        <a href="<?= base_url('admin/products') ?>" class="btn btn-secondary">
                            <i class="mdi mdi-arrow-left"></i> Back to Products
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12 grid-margin stretch-card">
        <div class="card">
            <div class="card-body">
                <form id="productForm" enctype="multipart/form-data">
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-8">
                            <!-- Basic Information -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Basic Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" placeholder="Enter product name" required>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="4" placeholder="Enter product description"></textarea>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">SKU (Stock Keeping Unit)</label>
                                        <input type="text" name="sku" class="form-control" placeholder="Enter SKU (optional)">
                                        <small class="form-text text-muted">Leave empty to auto-generate</small>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Pricing Information -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Pricing Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="form-label">Selling Price <span class="text-danger">*</span></label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">₱</span>
                                                    </div>
                                                    <input type="number" name="price" class="form-control" step="0.01" min="0" placeholder="0.00" required>
                                                    <div class="invalid-feedback"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="form-group">
                                                <label class="form-label">Cost Price</label>
                                                <div class="input-group">
                                                    <div class="input-group-prepend">
                                                        <span class="input-group-text">₱</span>
                                                    </div>
                                                    <input type="number" name="cost_price" class="form-control" step="0.01" min="0" placeholder="0.00">
                                                    <div class="invalid-feedback"></div>
                                                </div>
                                                <small class="form-text text-muted">For profit calculations</small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-12">
                                            <div class="alert alert-info">
                                                <div class="d-flex align-items-center">
                                                    <i class="mdi mdi-information mr-2"></i>
                                                    <div>
                                                        <strong>Profit Margin:</strong> <span id="profit-margin">--</span>
                                                        <br>
                                                        <strong>Profit per Unit:</strong> <span id="profit-per-unit">--</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Inventory Information -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Inventory Information</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Initial Stock Quantity <span class="text-danger">*</span></label>
                                        <input type="number" name="stock" class="form-control" min="0" placeholder="0" required>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                </div>
                            </div>

                            <!-- Product Sizes -->
                            <div class="card">
                                <div class="card-header">
                                    <h5 class="mb-0">Product Sizes <span class="text-muted">(Optional)</span></h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <label class="form-label mb-0">Available Sizes</label>
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" id="hasSizes" onchange="toggleSizes()">
                                                <label class="form-check-label" for="hasSizes">
                                                    This product has sizes
                                                </label>
                                            </div>
                                        </div>
                                        
                                        <div id="sizesContainer" style="display: none;">
                                            <div class="alert alert-info">
                                                <i class="mdi mdi-information"></i>
                                                <strong>Size Options:</strong> Add available sizes for this product. Students will be able to select their preferred size when ordering.
                                            </div>
                                            
                                            <div class="sizes-input-container mb-3">
                                                <div class="input-group">
                                                    <input type="text" id="sizeInput" class="form-control" placeholder="Enter size (e.g., XS, Small, Medium, Large, XL)">
                                                    <div class="input-group-append">
                                                        <button type="button" class="btn btn-primary" onclick="addSize()">
                                                            <i class="mdi mdi-plus"></i> Add Size
                                                        </button>
                                                    </div>
                                                </div>
                                                <small class="form-text text-muted">Common sizes: XS, S, M, L, XL, XXL or measurements like 32, 34, 36</small>
                                            </div>
                                            
                                            <div class="sizes-display mb-3">
                                                <label class="form-label">Added Sizes:</label>
                                                <div id="sizesGrid" class="sizes-grid">
                                                    <div class="text-muted">No sizes added yet</div>
                                                </div>
                                            </div>
                                            
                                            <div class="quick-sizes mb-3">
                                                <label class="form-label">Quick Add Common Sizes:</label>
                                                <div class="btn-group-toggle" data-toggle="buttons">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addQuickSizes('clothing')">
                                                        <i class="mdi mdi-tshirt-crew"></i> Clothing (XS-XXL)
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addQuickSizes('shoes')">
                                                        <i class="mdi mdi-shoe-formal"></i> Shoes (6-12)
                                                    </button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="addQuickSizes('numeric')">
                                                        <i class="mdi mdi-numeric"></i> Numeric (28-44)
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <!-- Hidden input to store sizes JSON -->
                                        <input type="hidden" name="sizes" id="sizesData" value="">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-4">
                            <!-- Product Images -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Product Images (Up to 10)</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <div class="image-upload-container">
                                            <div id="image-preview-grid" class="row mb-3"></div>
                                            
                                            <div class="upload-drop-zone" id="upload-drop-zone">
                                                <div class="upload-placeholder text-center py-4">
                                                    <i class="mdi mdi-cloud-upload" style="font-size: 48px; color: #ccc;"></i>
                                                    <p class="text-muted mt-2 mb-2">Drag & drop images here or click to browse</p>
                                                    <p class="text-muted small">You can select multiple images at once</p>
                                                </div>
                                            </div>
                                            
                                            <input type="file" 
                                                   name="images[]" 
                                                   id="images-input" 
                                                   accept="image/*" 
                                                   multiple 
                                                   style="display: none;">
                                            
                                            <div class="upload-actions text-center mt-3">
                                                <button type="button" 
                                                        class="btn btn-outline-primary" 
                                                        id="choose-images-btn"
                                                        onclick="document.getElementById('images-input').click()">
                                                    <i class="mdi mdi-upload"></i> Choose Images (0/10)
                                                </button>
                                                <button type="button" 
                                                        class="btn btn-outline-secondary ml-2" 
                                                        id="clear-images" 
                                                        style="display: none;">
                                                    <i class="mdi mdi-close"></i> Clear All
                                                </button>
                                            </div>
                                            
                                            <div class="mt-2">
                                                <small class="form-text text-muted">
                                                    • Supported formats: JPG, PNG, GIF, WebP<br>
                                                    • Maximum file size: 5MB per image<br>
                                                    • Maximum 10 images total<br>
                                                    • First image will be the main product image<br>
                                                    • Drag & drop supported
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Category -->  
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Category</h5>
                                </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Category <span class="text-danger">*</span></label>
                                        <select name="category_id" class="form-control" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?= $category['id'] ?>"><?= $category['name'] ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="alert alert-info mt-3">
                                        <i class="mdi mdi-information-outline"></i>
                                        <strong>Auto Status Management:</strong> Product status is now automatically managed based on stock levels.
                                        <ul class="mb-0 mt-2">
                                            <li><strong>Active:</strong> When stock > 0</li>
                                            <li><strong>Inactive:</strong> When stock = 0</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary" id="submit-btn">
                                            <i class="mdi mdi-content-save"></i> Create Product
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='<?= base_url('admin/products') ?>'">
                                            <i class="mdi mdi-close"></i> Cancel
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
console.log('📝 Product Create Form loaded');

document.addEventListener('DOMContentLoaded', function() {
    setupImageUpload();
    setupProfitCalculation();
    setupFormSubmission();
});

function setupImageUpload() {
    const imagesInput = document.getElementById('images-input');
    const imagePreviewGrid = document.getElementById('image-preview-grid');
    const clearBtn = document.getElementById('clear-images');
    const uploadDropZone = document.getElementById('upload-drop-zone');
    let selectedFiles = [];
    const maxImages = 10;

    // Handle file selection
    imagesInput.addEventListener('change', function(e) {
        const files = Array.from(e.target.files);
        handleFileSelection(files);
    });

    // Handle drag and drop
    uploadDropZone.addEventListener('dragover', function(e) {
        e.preventDefault();
        uploadDropZone.classList.add('drag-over');
    });

    uploadDropZone.addEventListener('dragleave', function(e) {
        e.preventDefault();
        uploadDropZone.classList.remove('drag-over');
    });

    uploadDropZone.addEventListener('drop', function(e) {
        e.preventDefault();
        uploadDropZone.classList.remove('drag-over');
        const files = Array.from(e.dataTransfer.files).filter(file => file.type.startsWith('image/'));
        if (files.length > 0) {
            handleFileSelection(files);
        }
    });

    // Handle click on drop zone
    uploadDropZone.addEventListener('click', function() {
        imagesInput.click();
    });

    // Clear all images
    clearBtn.addEventListener('click', function() {
        selectedFiles = [];
        imagesInput.value = '';
        imagePreviewGrid.innerHTML = '';
        uploadDropZone.style.display = 'block';
        clearBtn.style.display = 'none';
        updateImageCounter();
    });

    function handleFileSelection(files) {
        // Check file count limit
        if (files.length > maxImages) {
            showToast(`Maximum ${maxImages} images allowed. Only first ${maxImages} images will be selected.`, 'warning');
            files = files.slice(0, maxImages);
        }

        selectedFiles = files;
        
        // Update file input
        const dt = new DataTransfer();
        files.forEach(file => dt.items.add(file));
        imagesInput.files = dt.files;
        
        displayImagePreviews(files);
        
        if (files.length > 0) {
            uploadDropZone.style.display = 'none';
            clearBtn.style.display = 'inline-block';
        } else {
            uploadDropZone.style.display = 'block';
            clearBtn.style.display = 'none';
        }
        
        updateImageCounter();
    }

    function displayImagePreviews(files) {
        imagePreviewGrid.innerHTML = '';
        
        files.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewCard = document.createElement('div');
                previewCard.className = 'col-md-6 mb-3';
                previewCard.innerHTML = `
                    <div class="card image-card border-primary">
                        <img src="${e.target.result}" 
                             alt="Image Preview" 
                             class="card-img-top" 
                             style="height: 120px; object-fit: cover;">
                        <div class="card-body p-2 text-center">
                            <button type="button" 
                                    class="btn btn-outline-danger btn-sm remove-image" 
                                    data-index="${index}"
                                    title="Remove Image">
                                <i class="mdi mdi-delete"></i>
                            </button>
                            ${index === 0 ? '<span class="badge badge-primary ml-1">Main</span>' : ''}
                        </div>
                    </div>
                `;
                imagePreviewGrid.appendChild(previewCard);
            };
            reader.readAsDataURL(file);
        });
    }

    function updateImageCounter() {
        const count = selectedFiles.length;
        const chooseBtn = document.getElementById('choose-images-btn');
        chooseBtn.innerHTML = `<i class="mdi mdi-upload"></i> Choose Images (${count}/${maxImages})`;
        
        if (count >= maxImages) {
            chooseBtn.disabled = true;
            chooseBtn.innerHTML = `<i class="mdi mdi-block-helper"></i> Maximum ${maxImages} images reached`;
        } else {
            chooseBtn.disabled = false;
        }
    }

    // Handle individual image removal
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-image')) {
            const button = e.target.closest('.remove-image');
            const index = parseInt(button.getAttribute('data-index'));
            
            // Remove file from array
            selectedFiles.splice(index, 1);
            
            // Update file input
            const dt = new DataTransfer();
            selectedFiles.forEach(file => dt.items.add(file));
            imagesInput.files = dt.files;
            
            // Re-display previews
            if (selectedFiles.length > 0) {
                displayImagePreviews(selectedFiles);
            } else {
                imagePreviewGrid.innerHTML = '';
                uploadDropZone.style.display = 'block';
                clearBtn.style.display = 'none';
            }
            
            updateImageCounter();
        }
    });
}

function setupProfitCalculation() {
    const priceInput = document.querySelector('input[name="price"]');
    const costPriceInput = document.querySelector('input[name="cost_price"]');
    const profitMarginSpan = document.getElementById('profit-margin');
    const profitPerUnitSpan = document.getElementById('profit-per-unit');

    function calculateProfit() {
        const price = parseFloat(priceInput.value) || 0;
        const costPrice = parseFloat(costPriceInput.value) || 0;
        
        if (price > 0 && costPrice > 0) {
            const profitPerUnit = price - costPrice;
            const profitMargin = ((profitPerUnit / costPrice) * 100).toFixed(2);
            
            profitMarginSpan.textContent = `${profitMargin}%`;
            profitPerUnitSpan.textContent = `₱${profitPerUnit.toFixed(2)}`;
            
            // Color coding
            if (profitMargin >= 50) {
                profitMarginSpan.className = 'text-success font-weight-bold';
            } else if (profitMargin >= 20) {
                profitMarginSpan.className = 'text-info font-weight-bold';
            } else if (profitMargin > 0) {
                profitMarginSpan.className = 'text-warning font-weight-bold';
            } else {
                profitMarginSpan.className = 'text-danger font-weight-bold';
            }
        } else {
            profitMarginSpan.textContent = '--';
            profitPerUnitSpan.textContent = '--';
            profitMarginSpan.className = '';
        }
    }

    priceInput.addEventListener('input', calculateProfit);
    costPriceInput.addEventListener('input', calculateProfit);
}

function setupFormSubmission() {
    const form = document.getElementById('productForm');
    const submitBtn = document.getElementById('submit-btn');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Clear previous validation errors
        clearValidationErrors();
        
        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Creating Product...';
        
        // Create FormData object
        const formData = new FormData(form);
        
        // Submit via AJAX
        fetch('<?= base_url('admin/products/store') ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showToast('Product created successfully!', 'success');
                setTimeout(() => {
                    window.location.href = '<?= base_url('admin/products') ?>';
                }, 1500);
            } else {
                if (data.errors) {
                    showValidationErrors(data.errors);
                } else {
                    showToast(data.message || 'Failed to create product', 'error');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred while creating the product', 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="mdi mdi-content-save"></i> Create Product';
        });
    });
}

function showValidationErrors(errors) {
    for (const field in errors) {
        const input = document.querySelector(`[name="${field}"]`);
        if (input) {
            input.classList.add('is-invalid');
            const feedback = input.parentNode.querySelector('.invalid-feedback');
            if (feedback) {
                feedback.textContent = errors[field];
                feedback.style.display = 'block';
            }
        }
    }
}

function clearValidationErrors() {
    const invalidInputs = document.querySelectorAll('.is-invalid');
    invalidInputs.forEach(input => {
        input.classList.remove('is-invalid');
        const feedback = input.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.style.display = 'none';
        }
    });
}

function showToast(message, type = 'info') {
    // Create toast container if it doesn't exist
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        `;
        document.body.appendChild(toastContainer);
    }

    // Create toast element
    const toast = document.createElement('div');
    const bgColor = {
        'success': '#28a745',
        'error': '#dc3545',
        'warning': '#ffc107',
        'info': '#17a2b8'
    }[type] || '#17a2b8';

    toast.style.cssText = `
        background-color: ${bgColor};
        color: white;
        padding: 12px 20px;
        margin-bottom: 10px;
        border-radius: 6px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        animation: slideInRight 0.3s ease;
        max-width: 300px;
        word-wrap: break-word;
    `;
    
    toast.textContent = message;
    toastContainer.appendChild(toast);

    // Remove toast after 5 seconds
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 300);
    }, 5000);
}

// Add CSS animations
if (!document.getElementById('toast-styles')) {
    const style = document.createElement('style');
    style.id = 'toast-styles';
    style.textContent = `
        @keyframes slideInRight {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOutRight {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);
}

console.log('✅ Product Create Form scripts loaded successfully');
</script>

<style>
        .sizes-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            min-height: 40px;
            padding: 10px;
            border: 2px dashed #dee2e6;
            border-radius: 6px;
            background-color: #f8f9fa;
        }
        
        .size-item {
            display: inline-flex;
            align-items: center;
            background: #007bff;
            color: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 500;
            position: relative;
            transition: all 0.2s ease;
        }
        
        .size-item:hover {
            background: #0056b3;
            transform: translateY(-1px);
        }
        
        .size-remove {
            margin-left: 8px;
            cursor: pointer;
            background: rgba(255,255,255,0.3);
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            transition: background-color 0.2s ease;
        }
        
        .size-remove:hover {
            background: rgba(255,255,255,0.5);
        }
        
        .quick-sizes .btn {
            margin-right: 8px;
            margin-bottom: 8px;
        }
        
        .sizes-input-container .input-group {
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            border-radius: 6px;
            overflow: hidden;
        }
        
        .card {
            transition: box-shadow 0.3s ease;
        }
        
        .card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        
        #sizesContainer {
            animation: fadeIn 0.3s ease-in-out;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
.image-upload-container {
    text-align: center;
}

.upload-drop-zone {
    border: 2px dashed #ddd;
    border-radius: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-bottom: 1rem;
}

.upload-drop-zone:hover,
.upload-drop-zone.drag-over {
    border-color: #007bff;
    background-color: #f8f9fa;
}

.upload-placeholder {
    padding: 2rem;
}

.image-card {
    transition: all 0.2s ease;
    position: relative;
}

.image-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.image-card .card-img-top {
    border-radius: 8px 8px 0 0;
}

.remove-image {
    transition: all 0.2s ease;
}

.remove-image:hover {
    transform: scale(1.05);
}

.border-primary {
    border-color: #007bff !important;
}

.upload-actions {
    margin: 1rem 0;
}

#image-preview-grid .card {
    animation: fadeInUp 0.3s ease;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.badge {
    font-size: 0.7em;
}

.drag-over {
    border-color: #28a745 !important;
    background-color: #f8fff9 !important;
}

.image-preview {
    width: 100%;
    height: 200px;
    border: 2px dashed #ddd;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: border-color 0.3s ease;
}

.image-preview:hover {
    border-color: #007bff;
}

.image-placeholder {
    text-align: center;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #e9ecef;
    padding: 0.75rem 1rem;
}

.card-header h5 {
    color: #495057;
    font-weight: 600;
}

.input-group-text {
    background-color: #e9ecef;
    border-color: #ced4da;
}

.alert-info {
    background-color: #d1ecf1;
    border-color: #bee5eb;
    color: #0c5460;
}

.d-grid {
    display: grid;
}

.gap-2 {
    gap: 0.5rem;
}
</style>
<?= $this->endSection() ?>