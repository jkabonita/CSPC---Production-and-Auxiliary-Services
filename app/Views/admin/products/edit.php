<?= $this->extend('layouts/admin/skydash_admin_layout') ?>

<?= $this->section('page_title') ?>Edit Product<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<li class="breadcrumb-item"><a href="<?= base_url('admin/products') ?>">Product Management</a></li>
<li class="breadcrumb-item active">Edit Product</li>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="row">
    <div class="col-md-12 grid-margin">
        <!-- Page Header -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="card-title mb-0">Edit Product</h4>
                        <p class="text-muted mt-1">Update product information</p>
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
                    <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                    <input type="hidden" name="images_to_remove" id="images-to-remove" value="">
                    
                    <div class="row">
                        <!-- Left Column -->
                        <div class="col-md-8">
                            <!-- Basic Information -->
                            <div class="card mb-4">
                                <div class="card-header">
                                    <h5 class="mb-0">Basic Information</h5>
                                </div>

                            <!-- Variation Information Modal -->
                            <div class="modal fade" id="variationInfoModal" tabindex="-1" role="dialog" aria-labelledby="variationInfoModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header bg-info text-white">
                                            <h5 class="modal-title" id="variationInfoModalLabel">
                                                <i class="mdi mdi-information-outline"></i> Product Variations Guide
                                            </h5>
                                            <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body">
                                            <!-- What are Variations -->
                                            <div class="info-section mb-4">
                                                <h6 class="text-primary"><i class="mdi mdi-help-circle"></i> What are Product Variations?</h6>
                                                <p class="text-muted mb-2">Product variations allow customers to choose different options for the same product, such as:</p>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <ul class="list-unstyled text-sm">
                                                            <li><i class="mdi mdi-check text-success"></i> <strong>Size:</strong> Small, Medium, Large</li>
                                                            <li><i class="mdi mdi-check text-success"></i> <strong>Color:</strong> Red, Blue, Green</li>
                                                            <li><i class="mdi mdi-check text-success"></i> <strong>Material:</strong> Cotton, Polyester</li>
                                                        </ul>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <ul class="list-unstyled text-sm">
                                                            <li><i class="mdi mdi-check text-success"></i> <strong>Format:</strong> Paperback, Hardcover</li>
                                                            <li><i class="mdi mdi-check text-success"></i> <strong>Kit Type:</strong> Basic, Premium</li>
                                                            <li><i class="mdi mdi-check text-success"></i> <strong>Storage:</strong> 256GB, 512GB</li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Field Explanations -->
                                            <div class="info-section mb-4">
                                                <h6 class="text-primary"><i class="mdi mdi-form-select"></i> Field Explanations</h6>
                                                
                                                <!-- Variation Name -->
                                                <div class="field-explanation mb-3">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-primary mr-2">Variation Name</span>
                                                        <small class="text-muted">Required</small>
                                                    </div>
                                                    <p class="text-sm mb-1">The category or type of variation (e.g., "Size", "Color", "Material")</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Examples:</strong> Size, Color, Material, Format, Kit Type, Storage Capacity
                                                    </div>
                                                </div>

                                                <!-- Required Checkbox -->
                                                <div class="field-explanation mb-3">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-warning mr-2">Required</span>
                                                        <small class="text-muted">Optional setting</small>
                                                    </div>
                                                    <p class="text-sm mb-1">Check this if customers <strong>must</strong> select this variation before adding to cart</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Example:</strong> Size is usually required, but Color might be optional
                                                    </div>
                                                </div>

                                                <!-- Option Name -->
                                                <div class="field-explanation mb-3">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-success mr-2">Option Name</span>
                                                        <small class="text-muted">Required for each option</small>
                                                    </div>
                                                    <p class="text-sm mb-1">The display name customers will see for this option</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Examples:</strong> "Small", "Navy Blue", "Cotton Blend", "Premium Kit"
                                                    </div>
                                                </div>

                                                <!-- Option Value -->
                                                <div class="field-explanation mb-3">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-info mr-2">Option Value</span>
                                                        <small class="text-muted">Optional - Additional details</small>
                                                    </div>
                                                    <p class="text-sm mb-1">Additional information, codes, or specifications for this option</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Examples:</strong><br>
                                                        • Size "Small" → Value: "Fits 5'0\"-5'3\""<br>
                                                        • Color "Navy Blue" → Value: "#1E3A8A"<br>
                                                        • Kit "Premium" → Value: "25 items included"<br>
                                                        • Storage "512GB" → Value: "Recommended for CS students"
                                                    </div>
                                                </div>

                                                <!-- Price -->
                                                <div class="field-explanation mb-3">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-secondary mr-2">Price</span>
                                                        <small class="text-muted">Optional - Variation-specific pricing</small>
                                                    </div>
                                                    <p class="text-sm mb-1">The actual price for this specific variation option</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Examples:</strong><br>
                                                        • Size "Small" → ₱480.00 (small size costs less)<br>
                                                        • Size "Large" → ₱550.00 (large size costs more)<br>
                                                        • Format "Digital" → ₱200.00 (digital version)<br>
                                                        • Kit "Premium" → ₱750.00 (premium kit price)
                                                    </div>
                                                </div>

                                                <!-- Stock -->
                                                <div class="field-explanation mb-3">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-dark mr-2">Stock</span>
                                                        <small class="text-muted">Optional - Individual inventory</small>
                                                    </div>
                                                    <p class="text-sm mb-1">Individual stock quantity for this specific option</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Example:</strong> You might have 10 Small shirts, 15 Medium, and 5 Large
                                                    </div>
                                                </div>

                                                <!-- Available Checkbox -->
                                                <div class="field-explanation">
                                                    <div class="d-flex align-items-center mb-2">
                                                        <span class="badge badge-success mr-2">Available</span>
                                                        <small class="text-muted">Default: Checked</small>
                                                    </div>
                                                    <p class="text-sm mb-1">Uncheck to temporarily disable this option without deleting it</p>
                                                    <div class="example-box bg-light p-2 rounded">
                                                        <strong>Use case:</strong> Temporarily out of stock or seasonal options
                                                    </div>
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Real Examples -->
                                            <div class="info-section mb-4">
                                                <h6 class="text-primary"><i class="mdi mdi-lightbulb-outline"></i> Real PRODAXSYS Examples</h6>
                                                
                                                <!-- School Uniform Example -->
                                                <div class="example-case mb-3">
                                                    <h6 class="text-secondary">📚 School Uniform T-Shirt</h6>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered">
                                                            <thead class="thead-light">
                                                                <tr>
                                                                    <th>Variation</th>
                                                                    <th>Option Name</th>
                                                                    <th>Option Value</th>
                                                                    <th>Price</th>
                                                                    <th>Stock</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td rowspan="3"><strong>Size</strong><br><small class="text-success">Required ✓</small></td>
                                                                    <td>Small</td>
                                                                    <td>Fits 5'0\"-5'3\"</td>
                                                                    <td>₱450.00</td>
                                                                    <td>25</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Medium</td>
                                                                    <td>Fits 5'4\"-5'7\"</td>
                                                                    <td>₱500.00</td>
                                                                    <td>30</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Large</td>
                                                                    <td>Fits 5'8\"-6'0\"</td>
                                                                    <td>₱550.00</td>
                                                                    <td>15</td>
                                                                </tr>
                                                                <tr>
                                                                    <td rowspan="2"><strong>Color</strong><br><small class="text-muted">Optional</small></td>
                                                                    <td>School Blue</td>
                                                                    <td>#1E3A8A</td>
                                                                    <td>₱500.00</td>
                                                                    <td>40</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>White</td>
                                                                    <td>PE Uniform</td>
                                                                    <td>₱500.00</td>
                                                                    <td>30</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>

                                                <!-- Supply Kit Example -->
                                                <div class="example-case">
                                                    <h6 class="text-secondary">📦 Engineering Supply Kit</h6>
                                                    <div class="table-responsive">
                                                        <table class="table table-sm table-bordered">
                                                            <thead class="thead-light">
                                                                <tr>
                                                                    <th>Variation</th>
                                                                    <th>Option Name</th>
                                                                    <th>Option Value</th>
                                                                    <th>Price</th>
                                                                    <th>Stock</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                <tr>
                                                                    <td rowspan="3"><strong>Kit Type</strong><br><small class="text-success">Required ✓</small></td>
                                                                    <td>Basic Kit</td>
                                                                    <td>10 items: pens, pencils, ruler</td>
                                                                    <td>₱350.00</td>
                                                                    <td>50</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Premium Kit</td>
                                                                    <td>25 items: includes calculator</td>
                                                                    <td>₱550.00</td>
                                                                    <td>25</td>
                                                                </tr>
                                                                <tr>
                                                                    <td>Engineering Kit</td>
                                                                    <td>35 items: compass, protractor set</td>
                                                                    <td>₱800.00</td>
                                                                    <td>10</td>
                                                                </tr>
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>

                                            <hr>

                                            <!-- Best Practices -->
                                            <div class="info-section">
                                                <h6 class="text-primary"><i class="mdi mdi-star-outline"></i> Best Practices</h6>
                                                <div class="row">
                                                    <div class="col-md-6">
                                                        <h6 class="text-success">✅ Do's</h6>
                                                        <ul class="list-unstyled text-sm">
                                                            <li><i class="mdi mdi-check text-success"></i> Use clear, descriptive names</li>
                                                            <li><i class="mdi mdi-check text-success"></i> Set realistic stock quantities</li>
                                                            <li><i class="mdi mdi-check text-success"></i> Test customer experience</li>
                                                            <li><i class="mdi mdi-check text-success"></i> Use consistent naming</li>
                                                            <li><i class="mdi mdi-check text-success"></i> Add helpful value details</li>
                                                        </ul>
                                                    </div>
                                                    <div class="col-md-6">
                                                        <h6 class="text-danger">❌ Don'ts</h6>
                                                        <ul class="list-unstyled text-sm">
                                                            <li><i class="mdi mdi-close text-danger"></i> Don't use confusing abbreviations</li>
                                                            <li><i class="mdi mdi-close text-danger"></i> Don't make everything required</li>
                                                            <li><i class="mdi mdi-close text-danger"></i> Don't forget to set stock levels</li>
                                                            <li><i class="mdi mdi-close text-danger"></i> Don't use excessive price adjustments</li>
                                                            <li><i class="mdi mdi-close text-danger"></i> Don't create too many options</li>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer bg-light">
                                            <div class="w-100 text-center">
                                                <p class="mb-2 text-muted"><small>💡 <strong>Tip:</strong> Variations are completely optional. Products work perfectly without them!</small></p>
                                                <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                                                    <i class="mdi mdi-check"></i> Got it, thanks!
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                                <div class="card-body">
                                    <div class="form-group">
                                        <label class="form-label">Product Name <span class="text-danger">*</span></label>
                                        <input type="text" name="name" class="form-control" value="<?= esc($product['name'] ?? '') ?>" placeholder="Enter product name" required>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">Description</label>
                                        <textarea name="description" class="form-control" rows="4" placeholder="Enter product description"><?= esc($product['description'] ?? '') ?></textarea>
                                        <div class="invalid-feedback"></div>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label class="form-label">SKU (Stock Keeping Unit)</label>
                                        <input type="text" name="sku" class="form-control" value="<?= esc($product['sku'] ?? '') ?>" placeholder="Enter SKU (optional)">
                                        <small class="form-text text-muted">Leave empty to keep current SKU</small>
                                        <div class="invalid-feedback"></div>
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
                                        <label class="form-label">Base Stock Quantity <span class="text-danger">*</span></label>
                                        <input type="number" name="stock" class="form-control" value="<?= $product['stock'] ?? 0 ?>" min="0" placeholder="0" required>
                                        <small class="text-muted">Base stock quantity. Individual variation options can have their own stock counts.</small>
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
                                                    <input type="number" name="price" class="form-control" value="<?= $product['price'] ?? 0 ?>" step="0.01" min="0" placeholder="0.00" required>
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
                                                    <input type="number" name="cost_price" class="form-control" value="<?= $product['cost_price'] ?? 0 ?>" step="0.01" min="0" placeholder="0.00">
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

                            <!-- Product Variations -->
                            <div class="card">
                                <div class="card-header">
                                    <div class="d-flex justify-content-between align-items-center">
                                        <div>
                                            <h5 class="mb-0">Product Variations (Optional)</h5>
                                            <small class="text-muted">Add variations like Size, Color, Material, etc.</small>
                                        </div>
                                        <button type="button" class="btn btn-outline-info btn-sm" data-bs-toggle="modal" data-bs-target="#variationInfoModal">
                                        <i class="mdi mdi-information-outline"></i> Help
                                        </button>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <!-- Existing Variations -->
                                    <div id="existing-variations" class="mb-3">
                                        <?php
                                        // We'll load variations via AJAX for now, but you can preload them here
                                        ?>
                                        <div id="variations-container">
                                            <!-- Variations will be loaded here -->
                                        </div>
                                    </div>
                                    
                                    <!-- Add New Variation -->
                                    <div class="add-variation-section">
                                        <button type="button" class="btn btn-outline-primary" id="add-variation-btn">
                                            <i class="mdi mdi-plus"></i> Add Variation
                                        </button>
                                    </div>
                                    
                                    <!-- Variation Template (Hidden) -->
                                    <div id="variation-template" style="display: none;">
                                        <div class="variation-item card border-primary mb-3">
                                            <div class="card-header bg-light">
                                                <div class="row align-items-center">
                                                    <div class="col-md-4">
                                                        <label class="form-label mb-0">Variation Name</label>
                                                        <input type="text" class="form-control variation-name" name="variation_name_{INDEX}" placeholder="e.g., Size, Color, Material">
                                                    </div>
                                                    <div class="col-md-3">
                                                        <div class="form-check">
                                                            <input type="checkbox" class="form-check-input variation-required" name="variation_required_{INDEX}" id="required-{INDEX}">
                                                            <label class="form-check-label" for="required-{INDEX}">Required</label>
                                                        </div>
                                                    </div>
                                                    <div class="col-md-5 text-right">
                                                        <button type="button" class="btn btn-outline-danger btn-sm remove-variation">
                                                            <i class="mdi mdi-delete"></i> Remove
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="card-body">
                                                <div class="options-section">
                                                    <label class="form-label">Options</label>
                                                    <div class="options-container">
                                                        <!-- Options will be added here -->
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-secondary add-option-btn mt-2">
                                                        <i class="mdi mdi-plus"></i> Add Option
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Option Template (Hidden) -->
                                    <div id="option-template" style="display: none;">
                                        <div class="option-item row align-items-center mb-2">
                                            <div class="col-md-4">
                                                <input type="text" class="form-control option-name" name="option_name_{INDEX}_{OPTION_INDEX}" placeholder="Option name (e.g., Small, Red)">
                                            </div>
                                            <div class="col-md-3">
                                                <input type="text" class="form-control option-value" name="option_value_{INDEX}_{OPTION_INDEX}" placeholder="Value (optional)">
                                            </div>
                                            <div class="col-md-2">
                                                <input type="number" class="form-control option-stock" name="option_stock_{INDEX}_{OPTION_INDEX}" placeholder="0" min="0">
                                                <small class="text-muted">Stock (optional)</small>
                                            </div>
                                            <div class="col-md-2">
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input option-available" name="option_available_{INDEX}_{OPTION_INDEX}" checked>
                                                    <label class="form-check-label">Available</label>
                                                </div>
                                            </div>
                                            <div class="col-md-1">
                                                <button type="button" class="btn btn-outline-danger btn-sm remove-option">
                                                    <i class="mdi mdi-close"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3">
                                        <small class="form-text text-muted">
                                            • <strong>Variation Name:</strong> Category of the variation (e.g., "Size", "Color")<br>
                                            • <strong>Options:</strong> Available choices for this variation<br>
                                            • <strong>Stock:</strong> Individual stock for this option (optional)<br>
                                            • <strong>Required:</strong> Customer must select this variation
                                        </small>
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
                                    <!-- Existing Images Display -->
                                    <div id="existing-images" class="mb-3">
                                        <?php 
                                        $productImages = [];
                                        if (!empty($product['images'])) {
                                            $productImages = json_decode($product['images'], true) ?: [];
                                        } elseif (!empty($product['image'])) {
                                            $productImages = [$product['image']];
                                        }
                                        ?>
                                        
                                        <?php if (!empty($productImages)): ?>
                                            <label class="form-label">Current Images (<?= count($productImages) ?>/10)</label>
                                            
                                            <!-- Main Image Display -->
                                            <div class="main-image-container mb-3">
                                                <div class="card">
                                                    <img src="<?= base_url('uploads/products/' . $productImages[0]) ?>" 
                                                         alt="Main Product Image" 
                                                         class="card-img-top main-product-image" 
                                                         id="mainProductImage"
                                                         style="height: 300px; object-fit: cover; cursor: pointer;"
                                                         onclick="openImageGallery(0)">
                                                    <div class="card-body p-2 text-center">
                                                        <span class="badge badge-primary">Main Image</span>
                                                        <?php if (count($productImages) > 1): ?>
                                                            <span class="badge badge-info ml-1"><?= count($productImages) ?> photos</span>
                                                            <button type="button" class="btn btn-sm btn-outline-primary ml-2" onclick="openImageGallery(0)">
                                                                <i class="mdi mdi-image-multiple"></i> View All
                                                            </button>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                            
                                            <!-- Thumbnail Gallery -->
                                            <?php if (count($productImages) > 1): ?>
                                                <div class="thumbnail-gallery mb-3">
                                                    <label class="form-label text-muted">Additional Images</label>
                                                    <div class="row">
                                                        <?php foreach (array_slice($productImages, 1) as $index => $imageName): ?>
                                                            <div class="col-md-3 col-6 mb-2">
                                                                <div class="thumbnail-card" onclick="switchMainImage('<?= esc($imageName) ?>', <?= $index + 1 ?>)">
                                                                    <img src="<?= base_url('uploads/products/' . $imageName) ?>" 
                                                                         alt="Product Image <?= $index + 2 ?>" 
                                                                         class="thumbnail-image" 
                                                                         style="height: 80px; width: 100%; object-fit: cover; cursor: pointer; border-radius: 5px;">
                                                                    <div class="thumbnail-overlay">
                                                                        <i class="mdi mdi-eye"></i>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- Management Grid -->
                                            <div class="management-section">
                                                <label class="form-label text-muted">Manage Images</label>
                                                <div class="row" id="current-images-grid">
                                                    <?php foreach ($productImages as $index => $imageName): ?>
                                                        <div class="col-md-4 mb-3" data-image="<?= esc($imageName) ?>">
                                                            <div class="card image-card management-card">
                                                                <img src="<?= base_url('uploads/products/' . $imageName) ?>" 
                                                                     alt="Product Image" 
                                                                     class="card-img-top" 
                                                                     style="height: 120px; object-fit: cover;">
                                                                <div class="card-body p-2 text-center">
                                                                    <button type="button" 
                                                                            class="btn btn-outline-danger btn-sm remove-existing-image" 
                                                                            data-image="<?= esc($imageName) ?>"
                                                                            title="Remove Image">
                                                                        <i class="mdi mdi-delete"></i>
                                                                    </button>
                                                                    <?php if ($index === 0): ?>
                                                                        <span class="badge badge-primary ml-1">Main</span>
                                                                    <?php else: ?>
                                                                        <span class="badge badge-secondary ml-1"><?= $index + 1 ?></span>
                                                                    <?php endif; ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <div class="alert alert-info text-center" id="no-images-message">
                                                <i class="mdi mdi-image-outline" style="font-size: 48px; color: #6c757d;"></i>
                                                <p class="mb-0 mt-2">No images uploaded yet</p>
                                                <small class="text-muted">Upload up to 10 product images</small>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- New Image Upload -->
                                    <div class="form-group">
                                        <label class="form-label">Add New Images</label>
                                        <div class="image-upload-container">
                                            <!-- New Images Preview Grid -->
                                            <div id="image-preview-grid" class="row mb-3"></div>
                                            
                                            <!-- Upload Actions -->
                                            <div class="upload-actions text-center">
                                            <!-- Step 1: Choose Images -->
                                            <div id="step-1-actions">
                                            <button type="button" 
                                            class="btn btn-primary btn-lg" 
                                            id="choose-images-btn"
                                            onclick="document.getElementById('images-input').click()">
                                            <i class="mdi mdi-upload"></i> Upload Photos
                                            </button>
                                            <button type="button" 
                                            class="btn btn-outline-secondary ml-2" 
                                            id="clear-all-images" 
                                            style="display: none;">
                                            <i class="mdi mdi-close"></i> Clear All
                                            </button>
                                            </div>
                                            
                                            <!-- Step 2: Upload Stacked Images -->
                                            <div id="step-2-actions" style="display: none;" class="mt-3">
                                            <div class="upload-stage-divider mb-3">
                                                <hr class="upload-divider">
                                                    <span class="upload-stage-label">Ready to Upload</span>
                                                    <hr class="upload-divider">
                                                </div>
                                                <button type="button" 
                                                    class="btn btn-success btn-lg pulse-animation" 
                                                id="upload-images-btn">
                                            <i class="mdi mdi-cloud-upload"></i> Upload Images
                                            </button>
                                            <div id="upload-progress" class="mt-3" style="display: none;">
                                                <div class="progress">
                                            <div class="progress-bar progress-bar-striped progress-bar-animated" 
                                                 role="progressbar" 
                                                     style="width: 0%" 
                                                         id="upload-progress-bar"></div>
                                                </div>
                                            <p class="mt-2 mb-0 text-muted" id="upload-status">Preparing upload...</p>
                                            </div>
                                            </div>
                                            
                                            <!-- Step 3: Apply Changes -->
                                            <div id="step-3-actions" style="display: none;" class="mt-3">
                                            <div class="upload-stage-divider mb-3">
                                                <hr class="upload-divider">
                                                    <span class="upload-stage-label text-success">Upload Complete</span>
                                                    <hr class="upload-divider">
                                                </div>
                                                <div class="alert alert-success text-center mb-3">
                                                <i class="mdi mdi-check-circle"></i>
                                            <span id="upload-success-message">Images uploaded successfully!</span>
                                            </div>
                                            <button type="button" 
                                                    class="btn btn-primary btn-lg bounce-animation" 
                                                    id="apply-changes-btn">
                                            <i class="mdi mdi-check-all"></i> Apply Photo Changes
                                            </button>
                                            <button type="button" 
                                                    class="btn btn-outline-warning ml-2" 
                                            id="cancel-upload-btn">
                                            <i class="mdi mdi-undo"></i> Cancel Upload
                                            </button>
                                            </div>
                                            </div>
                                            
                                            <!-- Hidden File Input -->
                                            <input type="file" 
                                                   name="images[]" 
                                                   id="images-input" 
                                                   accept="image/*" 
                                                   multiple 
                                                   style="display: none;">
                                            
                                            <!-- Image Counter and Status -->
                                            <div class="mt-3">
                                                <div class="alert alert-light border text-center" id="image-status">
                                                    <i class="mdi mdi-information-outline"></i>
                                                    <span id="image-count-text">Ready to add new images</span>
                                                </div>
                                            </div>
                                            
                                            <div class="mt-2">
                                            <small class="form-text text-muted">
                                            • Supported formats: JPG, PNG, GIF, WebP<br>
                                            • Maximum file size: 5MB per image<br>
                                            • Maximum 10 images total<br>
                                            • Selected images will automatically stack up<br>
                                            • Use the X button to remove individual images<br>
                                                • Click "Upload Images" when ready to upload<br>
                                                    • Click "Apply Photo Changes" to save all changes
                                </small>
                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Confirmation Modals -->
                            <div class="modal fade" id="confirmModal" tabindex="-1" role="dialog" aria-labelledby="confirmModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="confirmModalLabel">Confirm Action</h5>
                                            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body" id="confirmModalBody">
                                            Are you sure you want to proceed?
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" id="confirmCancelBtn">Cancel</button>
                                            <button type="button" class="btn btn-primary" id="confirmOkBtn">Confirm</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Alert Modal -->
                            <div class="modal fade" id="alertModal" tabindex="-1" role="dialog" aria-labelledby="alertModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered" role="document">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title" id="alertModalLabel">Information</h5>
                                            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body" id="alertModalBody">
                                            Message content here
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">OK</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Image Gallery Modal -->
                            <div class="modal fade" id="imageGalleryModal" tabindex="-1" role="dialog" aria-labelledby="imageGalleryModalLabel" aria-hidden="true">
                                <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
                                    <div class="modal-content bg-dark">
                                        <div class="modal-header border-secondary">
                                            <h5 class="modal-title text-white" id="imageGalleryModalLabel">
                                                <i class="mdi mdi-image-multiple"></i> Product Images Gallery
                                                <span class="badge badge-info ml-2" id="galleryCounter">1 of 1</span>
                                            </h5>
                                            <button type="button" class="close text-white" data-bs-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                            </button>
                                        </div>
                                        <div class="modal-body p-0 text-center position-relative">
                                            <!-- Navigation Arrows -->
                                            <button type="button" class="btn btn-light gallery-nav-btn gallery-prev" onclick="previousImage()" style="display: none;">
                                                <i class="mdi mdi-chevron-left"></i>
                                            </button>
                                            <button type="button" class="btn btn-light gallery-nav-btn gallery-next" onclick="nextImage()" style="display: none;">
                                                <i class="mdi mdi-chevron-right"></i>
                                            </button>
                                            
                                            <!-- Main Gallery Image -->
                                            <img id="galleryMainImage" src="" alt="Product Image" class="img-fluid" style="max-height: 70vh; width: auto;">
                                            
                                            <!-- Image Info -->
                                            <div class="gallery-info text-white p-3">
                                                <h6 id="galleryImageTitle">Image 1</h6>
                                                <small class="text-muted" id="galleryImageInfo">Click thumbnails to switch images</small>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-secondary bg-secondary">
                                            <!-- Thumbnail Strip -->
                                            <div class="gallery-thumbnails w-100" id="galleryThumbnails">
                                                <!-- Thumbnails will be generated by JavaScript -->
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
                                                <option value="<?= $category['id'] ?>" <?= $category['id'] == ($product['category_id'] ?? 0) ? 'selected' : '' ?>>
                                                    <?= $category['name'] ?>
                                                </option>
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
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <strong>Current Status:</strong> 
                                                <span class="badge <?= ($product['status'] ?? 'active') == 'active' ? 'badge-success' : 'badge-secondary' ?>">
                                                    <?= ucfirst($product['status'] ?? 'active') ?>
                                                </span>
                                                (Stock: <?= $product['stock'] ?? 0 ?>)
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="card">
                                <div class="card-body">
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary" id="submit-btn">
                                            <i class="mdi mdi-content-save"></i> Update Product
                                        </button>
                                        <button type="button" class="btn btn-outline-secondary" onclick="window.location.href='<?= base_url('admin/products') ?>'">
                                            <i class="mdi mdi-close"></i> Cancel
                                        </button>
                                        <button type="button" class="btn btn-outline-danger" onclick="deleteProduct(<?= $product['id'] ?>)">
                                            <i class="mdi mdi-delete"></i> Delete Product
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
console.log('📝 Product Edit Form loaded');

// Global variables for image gallery
let currentProductImages = [];
let currentGalleryIndex = 0;

// Global variables for variations
let variationIndex = 0;
let productVariations = [];

// Initialize product images array
function initializeProductImages() {
    currentProductImages = [];
    <?php if (!empty($productImages)): ?>
        <?php foreach ($productImages as $imageName): ?>
            currentProductImages.push('<?= esc($imageName) ?>');
        <?php endforeach; ?>
    <?php endif; ?>
}

// Initialize variations
function initializeVariations() {
    console.log('🔧 Initializing variations...');
    
    // Load existing variations from the database
    loadExistingVariations();
    
    // Setup variation form handlers
    setupVariationHandlers();
}

// Load existing variations from database
function loadExistingVariations() {
    const productId = document.querySelector('[name="product_id"]').value;
    
    console.log('📡 Loading variations for product:', productId);
    
    fetch(`<?= base_url('admin/products/get-variations') ?>/${productId}`)
        .then(response => response.json())
        .then(data => {
            console.log('📥 Variations data:', data);
            
            if (data.success && data.variations) {
                productVariations = data.variations;
                displayExistingVariations(data.variations);
            } else {
                console.log('ℹ️ No existing variations found');
                productVariations = [];
            }
        })
        .catch(error => {
            console.error('❌ Error loading variations:', error);
            showToast('Failed to load variations', 'error');
        });
}

// Display existing variations in the UI
function displayExistingVariations(variations) {
    const container = document.getElementById('variations-container');
    container.innerHTML = '';
    
    variations.forEach((variation, index) => {
        const variationElement = createVariationElement(variation, true);
        container.appendChild(variationElement);
    });
    
    console.log(`✅ Displayed ${variations.length} existing variations`);
}

// Setup variation form handlers
function setupVariationHandlers() {
    const addVariationBtn = document.getElementById('add-variation-btn');
    
    addVariationBtn.addEventListener('click', function() {
        addNewVariation();
    });
    
    // Handle dynamic events for remove buttons and add option buttons
    document.addEventListener('click', function(e) {
        if (e.target.closest('.remove-variation')) {
            handleRemoveVariation(e.target.closest('.remove-variation'));
        }
        
        if (e.target.closest('.add-option-btn')) {
            handleAddOption(e.target.closest('.add-option-btn'));
        }
        
        if (e.target.closest('.remove-option')) {
            handleRemoveOption(e.target.closest('.remove-option'));
        }
    });
}

// Add new variation
function addNewVariation() {
    console.log('➕ Adding new variation...');
    
    const newVariation = {
        id: null, // New variation
        variation_name: '',
        is_required: false,
        sort_order: variationIndex,
        options: []
    };
    
    const variationElement = createVariationElement(newVariation, false);
    const container = document.getElementById('variations-container');
    container.appendChild(variationElement);
    
    // Focus on the variation name input
    const nameInput = variationElement.querySelector('.variation-name');
    nameInput.focus();
    
    variationIndex++;
    
    showToast('New variation added. Add a variation name and options.', 'success');
}

// Create variation element
function createVariationElement(variationData, isExisting = false) {
    const template = document.getElementById('variation-template');
    const clone = template.cloneNode(true);
    
    // Remove template properties
    clone.id = '';
    clone.style.display = 'block';
    
    // Set unique index
    const currentIndex = isExisting ? `existing_${variationData.id}` : `new_${variationIndex}`;
    
    // Add data attribute for tracking
    clone.setAttribute('data-variation-index', currentIndex);
    
    // Update IDs and labels
    const requiredCheckbox = clone.querySelector('.variation-required');
    const requiredLabel = clone.querySelector(`label[for="required-{INDEX}"]`);
    
    requiredCheckbox.id = `required-${currentIndex}`;
    requiredCheckbox.name = `variation_required_${currentIndex}`;
    requiredLabel.setAttribute('for', `required-${currentIndex}`);
    
    // Populate data
    const nameInput = clone.querySelector('.variation-name');
    nameInput.value = variationData.variation_name || '';
    nameInput.name = `variation_name_${currentIndex}`;
    nameInput.required = true; // Add required attribute for actual form fields
    nameInput.setAttribute('data-variation-id', variationData.id || 'new');
    
    requiredCheckbox.checked = variationData.is_required || false;
    
    // Add options
    const optionsContainer = clone.querySelector('.options-container');
    if (variationData.options && variationData.options.length > 0) {
        variationData.options.forEach((option, optionIndex) => {
            const optionElement = createOptionElement(option, currentIndex, optionIndex);
            optionsContainer.appendChild(optionElement);
        });
    } else {
        // Add one empty option for new variations
        if (!isExisting) {
            const emptyOption = {
                id: null,
                option_name: '',
                option_value: '',
                stock_quantity: null,
                is_available: true
            };
            const optionElement = createOptionElement(emptyOption, currentIndex, 0);
            optionsContainer.appendChild(optionElement);
        }
    }
    
    return clone;
}

// Create option element
function createOptionElement(optionData, variationIndex, optionIndex) {
    const template = document.getElementById('option-template');
    const clone = template.cloneNode(true);
    
    // Remove template properties
    clone.id = '';
    clone.style.display = 'block';
    
    // If optionIndex is not provided, calculate it based on existing options
    if (typeof optionIndex === 'undefined') {
        optionIndex = 0; // Default for new options
    }
    
    // Add data attribute for tracking
    clone.setAttribute('data-option-index', optionIndex);
    
    // Populate data with proper name attributes
    const nameInput = clone.querySelector('.option-name');
    const valueInput = clone.querySelector('.option-value');
    const stockInput = clone.querySelector('.option-stock');
    const availableCheckbox = clone.querySelector('.option-available');
    
    nameInput.value = optionData.option_name || '';
    nameInput.name = `option_name_${variationIndex}_${optionIndex}`;
    nameInput.required = true; // Add required attribute for actual form fields
    nameInput.setAttribute('data-option-id', optionData.id || 'new');
    
    valueInput.value = optionData.option_value || '';
    valueInput.name = `option_value_${variationIndex}_${optionIndex}`;
    
    stockInput.value = optionData.stock_quantity || '';
    stockInput.name = `option_stock_${variationIndex}_${optionIndex}`;
    
    availableCheckbox.checked = optionData.is_available !== false;
    availableCheckbox.name = `option_available_${variationIndex}_${optionIndex}`;
    
    return clone;
}

// Handle remove variation
async function handleRemoveVariation(button) {
    const variationItem = button.closest('.variation-item');
    const variationName = variationItem.querySelector('.variation-name').value || 'Unnamed Variation';
    
    const confirmed = await showConfirmModal(
        `Are you sure you want to remove the "${variationName}" variation and all its options?`,
        'Remove Variation'
    );
    
    if (confirmed) {
        // Add animation
        variationItem.style.animation = 'fadeOutDown 0.3s ease';
        
        setTimeout(() => {
            variationItem.remove();
            showToast('Variation removed', 'info');
        }, 300);
    }
}

// Handle add option
function handleAddOption(button) {
    const variationItem = button.closest('.variation-item');
    const optionsContainer = variationItem.querySelector('.options-container');
    
    // Get variation index from the data attribute
    const variationIndex = variationItem.getAttribute('data-variation-index');
    
    // Calculate option index based on existing options
    const existingOptions = optionsContainer.querySelectorAll('.option-item');
    const optionIndex = existingOptions.length;
    
    const emptyOption = {
        id: null,
        option_name: '',
        option_value: '',
        stock_quantity: null,
        is_available: true
    };
    
    const optionElement = createOptionElement(emptyOption, variationIndex, optionIndex);
    optionsContainer.appendChild(optionElement);
    
    // Focus on the option name input
    const nameInput = optionElement.querySelector('.option-name');
    nameInput.focus();
    
    // Add animation
    optionElement.style.animation = 'fadeInUp 0.3s ease';
    
    showToast('New option added', 'success');
}

// Handle remove option
async function handleRemoveOption(button) {
    const optionItem = button.closest('.option-item');
    const optionName = optionItem.querySelector('.option-name').value || 'Unnamed Option';
    
    const confirmed = await showConfirmModal(
        `Are you sure you want to remove the "${optionName}" option?`,
        'Remove Option'
    );
    
    if (confirmed) {
        // Add animation
        optionItem.style.animation = 'fadeOutDown 0.3s ease';
        
        setTimeout(() => {
            optionItem.remove();
            showToast('Option removed', 'info');
        }, 300);
    }
}

// Collect variation data for form submission
function collectVariationData() {
    const variations = [];
    const variationItems = document.querySelectorAll('.variation-item');
    
    variationItems.forEach(item => {
        const nameInput = item.querySelector('.variation-name');
        const requiredCheckbox = item.querySelector('.variation-required');
        const optionItems = item.querySelectorAll('.option-item');
        
        if (nameInput.value.trim()) {
            const options = [];
            
            optionItems.forEach(optionItem => {
                const optionNameInput = optionItem.querySelector('.option-name');
                const optionValueInput = optionItem.querySelector('.option-value');
                const stockInput = optionItem.querySelector('.option-stock');
                const availableCheckbox = optionItem.querySelector('.option-available');
                
                if (optionNameInput.value.trim()) {
                    options.push({
                        id: optionNameInput.getAttribute('data-option-id') !== 'new' ? optionNameInput.getAttribute('data-option-id') : null,
                        option_name: optionNameInput.value.trim(),
                        option_value: optionValueInput.value.trim(),
                        stock_quantity: stockInput.value ? parseInt(stockInput.value) : null,
                        is_available: availableCheckbox.checked
                    });
                }
            });
            
            if (options.length > 0) {
                variations.push({
                    id: nameInput.getAttribute('data-variation-id') !== 'new' ? nameInput.getAttribute('data-variation-id') : null,
                    variation_name: nameInput.value.trim(),
                    is_required: requiredCheckbox.checked,
                    sort_order: variations.length,
                    options: options
                });
            }
        }
    });
    
    console.log('📋 Collected variation data:', variations);
    return variations;
}

// Switch main image when thumbnail is clicked
function switchMainImage(imageName, index) {
    const mainImage = document.getElementById('mainProductImage');
    if (mainImage) {
        mainImage.src = '<?= base_url('uploads/products/') ?>' + imageName;
        
        // Update main image click handler
        mainImage.onclick = function() {
            openImageGallery(index);
        };
        
        // Add smooth transition effect
        mainImage.style.opacity = '0.5';
        setTimeout(() => {
            mainImage.style.opacity = '1';
        }, 150);
    }
}

// Open image gallery modal
function openImageGallery(startIndex = 0) {
    if (currentProductImages.length === 0) return;
    
    currentGalleryIndex = startIndex;
    
    // Show the modal
    $('#imageGalleryModal').modal('show');
    
    // Update gallery content
    updateGalleryDisplay();
    
    // Generate thumbnails
    generateGalleryThumbnails();
    
    // Show/hide navigation arrows
    updateNavigationButtons();
}

// Update gallery display
function updateGalleryDisplay() {
    const mainImage = document.getElementById('galleryMainImage');
    const counter = document.getElementById('galleryCounter');
    const title = document.getElementById('galleryImageTitle');
    const info = document.getElementById('galleryImageInfo');
    
    if (currentProductImages.length > 0) {
        const imageName = currentProductImages[currentGalleryIndex];
        mainImage.src = '<?= base_url('uploads/products/') ?>' + imageName;
        counter.textContent = `${currentGalleryIndex + 1} of ${currentProductImages.length}`;
        title.textContent = `Image ${currentGalleryIndex + 1}`;
        
        if (currentGalleryIndex === 0) {
            info.textContent = 'Main product image';
        } else {
            info.textContent = `Additional product image`;
        }
    }
}

// Generate gallery thumbnails
function generateGalleryThumbnails() {
    const thumbnailContainer = document.getElementById('galleryThumbnails');
    thumbnailContainer.innerHTML = '';
    
    currentProductImages.forEach((imageName, index) => {
        const thumbnailDiv = document.createElement('div');
        thumbnailDiv.className = 'gallery-thumbnail d-inline-block m-1';
        thumbnailDiv.innerHTML = `
            <img src="<?= base_url('uploads/products/') ?>${imageName}" 
                 alt="Thumbnail ${index + 1}" 
                 class="gallery-thumb-img ${index === currentGalleryIndex ? 'active' : ''}" 
                 onclick="goToGalleryImage(${index})"
                 style="height: 60px; width: 60px; object-fit: cover; cursor: pointer; border-radius: 5px; margin: 2px;">
        `;
        thumbnailContainer.appendChild(thumbnailDiv);
    });
}

// Go to specific gallery image
function goToGalleryImage(index) {
    currentGalleryIndex = index;
    updateGalleryDisplay();
    updateThumbnailSelection();
    updateNavigationButtons();
}

// Update thumbnail selection
function updateThumbnailSelection() {
    const thumbnails = document.querySelectorAll('.gallery-thumb-img');
    thumbnails.forEach((thumb, index) => {
        if (index === currentGalleryIndex) {
            thumb.classList.add('active');
        } else {
            thumb.classList.remove('active');
        }
    });
}

// Previous image
function previousImage() {
    if (currentGalleryIndex > 0) {
        goToGalleryImage(currentGalleryIndex - 1);
    }
}

// Next image
function nextImage() {
    if (currentGalleryIndex < currentProductImages.length - 1) {
        goToGalleryImage(currentGalleryIndex + 1);
    }
}

// Update navigation buttons
function updateNavigationButtons() {
    const prevBtn = document.querySelector('.gallery-prev');
    const nextBtn = document.querySelector('.gallery-next');
    
    if (currentProductImages.length <= 1) {
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
    } else {
        prevBtn.style.display = currentGalleryIndex > 0 ? 'block' : 'none';
        nextBtn.style.display = currentGalleryIndex < currentProductImages.length - 1 ? 'block' : 'none';
    }
}

// Modal helper functions
function showConfirmModal(message, title = 'Confirm Action') {
    return new Promise((resolve) => {
        const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
        const body = document.getElementById('confirmModalBody');
        const label = document.getElementById('confirmModalLabel');
        const okBtn = document.getElementById('confirmOkBtn');
        const cancelBtn = document.getElementById('confirmCancelBtn');
        
        // Set content
        label.textContent = title;
        body.textContent = message;
        
        // Remove previous event handlers
        okBtn.replaceWith(okBtn.cloneNode(true));
        const newOkBtn = document.getElementById('confirmOkBtn');
        cancelBtn.replaceWith(cancelBtn.cloneNode(true));
        const newCancelBtn = document.getElementById('confirmCancelBtn');
        
        // Add new event handlers
        newOkBtn.addEventListener('click', function() {
            modal.hide();
            resolve(true);
        });
        
        newCancelBtn.addEventListener('click', function() {
            modal.hide();
            resolve(false);
        });
        
        document.getElementById('confirmModal').addEventListener('hidden.bs.modal', function() {
            resolve(false);
        }, { once: true });
        
        // Show modal
        modal.show();
    });
}

function showAlertModal(message, title = 'Information', type = 'info') {
    return new Promise((resolve) => {
        const modal = new bootstrap.Modal(document.getElementById('alertModal'));
        const body = document.getElementById('alertModalBody');
        const label = document.getElementById('alertModalLabel');
        const content = document.querySelector('#alertModal .modal-content');
        
        // Set content
        label.textContent = title;
        body.textContent = message;
        
        // Set modal color based on type
        content.classList.remove('border-success', 'border-warning', 'border-danger', 'border-info');
        switch(type) {
            case 'success':
                content.classList.add('border-success');
                break;
            case 'warning':
                content.classList.add('border-warning');
                break;
            case 'error':
            case 'danger':
                content.classList.add('border-danger');
                break;
            default:
                content.classList.add('border-info');
        }
        
        // Remove previous event handler and add new one
        document.getElementById('alertModal').addEventListener('hidden.bs.modal', function() {
            resolve(true);
        }, { once: true });
        
        // Show modal
        modal.show();
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize image gallery
    initializeProductImages();
    
    // Initialize variations
    initializeVariations();
    
    setupImageUpload();
    setupProfitCalculation();
    setupFormSubmission();
    
    // Calculate initial profit
    calculateProfit();
});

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
    toast.className = `alert alert-${type === 'success' ? 'success' : type === 'warning' ? 'warning' : type === 'error' ? 'danger' : 'info'} alert-dismissible fade show`;
    toast.style.cssText = `
        margin-bottom: 10px;
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
    `;
    
    toast.innerHTML = `
        ${message}
        <button type="button" class="close" onclick="this.parentElement.remove()">
            <span>&times;</span>
        </button>
    `;
    
    // Add CSS animation
    if (!document.getElementById('toast-styles')) {
        const style = document.createElement('style');
        style.id = 'toast-styles';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
        document.head.appendChild(style);
    }
    
    // Add to container
    toastContainer.appendChild(toast);
    
    // Auto remove after 3 seconds
    setTimeout(() => {
        if (toast.parentElement) {
            toast.remove();
        }
    }, 3000);
}

function setupImageUpload() {
    const imagesInput = document.getElementById('images-input');
    const imagePreviewGrid = document.getElementById('image-preview-grid');
    const clearAllBtn = document.getElementById('clear-all-images');
    const chooseBtn = document.getElementById('choose-images-btn');
    const imageStatus = document.getElementById('image-status');
    const imageCountText = document.getElementById('image-count-text');
    
    // New workflow elements
    const step1Actions = document.getElementById('step-1-actions');
    const step2Actions = document.getElementById('step-2-actions');
    const step3Actions = document.getElementById('step-3-actions');
    const uploadImagesBtn = document.getElementById('upload-images-btn');
    const applyChangesBtn = document.getElementById('apply-changes-btn');
    const cancelUploadBtn = document.getElementById('cancel-upload-btn');
    const uploadProgress = document.getElementById('upload-progress');
    const uploadProgressBar = document.getElementById('upload-progress-bar');
    const uploadStatus = document.getElementById('upload-status');
    
    let allNewFiles = []; // All selected files (automatically stacked)
    let uploadedFiles = []; // Successfully uploaded files
    const maxImages = 10;
    let currentStage = 1; // 1: Choose, 2: Upload, 3: Apply

    // Handle new image selection - automatically stack them
    imagesInput.addEventListener('change', function(e) {
        const files = Array.from(e.target.files);
        
        if (files.length > 0) {
            // Check if adding these files would exceed limit
            const currentTotal = getCurrentImageCount();
            const availableSlots = maxImages - currentTotal;
            
            if (files.length > availableSlots) {
                showAlertModal(`Can only add ${availableSlots} more images. Maximum ${maxImages} total.`, 'Upload Limit Reached', 'warning');
                return;
            }
            
            // Automatically add to stacked files
            allNewFiles = [...allNewFiles, ...files];
            
            // Display all stacked images
            displayAllNewImages();
            
            // Show upload stage if we have files
            if (allNewFiles.length > 0) {
                showStage(2);
                clearAllBtn.style.display = 'inline-block';
            }
            
            // Update status
            updateImageStatus();
            
            // Check if we can add more
            const totalImages = getCurrentImageCount() + allNewFiles.length;
            if (totalImages >= maxImages) {
                chooseBtn.innerHTML = `<i class="mdi mdi-block-helper"></i> Maximum ${maxImages} images reached`;
                chooseBtn.disabled = true;
            } else {
                showToast(`${files.length} images added and ready to upload!`, 'success');
            }
            
            // Clear the input for next selection
            imagesInput.value = '';
        }
    });

    // Upload Images button
    uploadImagesBtn.addEventListener('click', function() {
        if (allNewFiles.length === 0) {
            showToast('No images to upload', 'warning');
            return;
        }
        
        uploadImagesWithAnimation();
    });

    // Apply Changes button
    applyChangesBtn.addEventListener('click', function() {
        // Check if we have either uploaded files or images to remove
        const hasUploads = uploadedFiles.length > 0;
        const hasRemovals = window.imagesToRemove && window.imagesToRemove.length > 0;
        
        if (!hasUploads && !hasRemovals) {
            showToast('No changes to apply', 'warning');
            return;
        }
        
        applyPhotoChanges();
    });

    // Cancel Upload button
    cancelUploadBtn.addEventListener('click', async function() {
        // Check if we're in removal mode or upload mode
        if (window.imagesToRemove && window.imagesToRemove.length > 0 && uploadedFiles.length === 0) {
            // We're in removal mode
            const confirmed = await showConfirmModal(
                'Are you sure you want to cancel the removal? This will restore the removed images.',
                'Cancel Image Removal'
            );
            if (confirmed) {
                cancelRemovalChanges();
            }
        } else {
            // We're in upload mode
            const confirmed = await showConfirmModal(
                'Are you sure you want to cancel the upload? This will remove all staged changes.',
                'Cancel Image Upload'
            );
            if (confirmed) {
                cancelUpload();
            }
        }
    });

    // Clear all new images
    clearAllBtn.addEventListener('click', async function() {
        const confirmed = await showConfirmModal(
            'Are you sure you want to clear all selected images?',
            'Clear Selected Images'
        );
        if (confirmed) {
            allNewFiles = [];
            uploadedFiles = [];
            imagePreviewGrid.innerHTML = '';
            
            // Reset to stage 1
            showStage(1);
            clearAllBtn.style.display = 'none';
            
            // Reset choose button
            chooseBtn.disabled = false;
            chooseBtn.innerHTML = '<i class="mdi mdi-upload"></i> Upload Photos';
            
            updateImageStatus();
        }
    });

    // Handle existing image removal
    document.addEventListener('click', async function(e) {
        if (e.target.closest('.remove-existing-image')) {
            const button = e.target.closest('.remove-existing-image');
            const imageName = button.getAttribute('data-image');
            const imageCard = button.closest('[data-image]');
            
            const confirmed = await showConfirmModal(
                'Are you sure you want to remove this image?',
                'Remove Image'
            );
            
            if (confirmed) {
                // Add to removal list
                if (!window.imagesToRemove) {
                    window.imagesToRemove = [];
                }
                window.imagesToRemove.push(imageName);
                
                // Remove from display with animation
                imageCard.style.animation = 'fadeOutDown 0.3s ease';
                setTimeout(() => {
                    imageCard.remove();
                    
                    // Check if no images left
                    const currentImages = document.querySelectorAll('#current-images-grid [data-image]');
                    if (currentImages.length === 0) {
                        document.getElementById('existing-images').innerHTML = `
                            <div class="alert alert-info text-center" id="no-images-message">
                                <i class="mdi mdi-image-outline" style="font-size: 48px; color: #6c757d;"></i>
                                <p class="mb-0 mt-2">No images uploaded yet</p>
                            </div>
                        `;
                    }
                    
                    updateImageStatus();
                    
                    // Show apply changes interface for removals
                    if (window.imagesToRemove && window.imagesToRemove.length > 0) {
                        showApplyRemovalChanges();
                    }
                    
                    // Re-enable adding if we were at limit
                    const totalImages = getCurrentImageCount() + allNewFiles.length;
                    if (totalImages < maxImages) {
                        chooseBtn.disabled = false;
                        chooseBtn.innerHTML = '<i class="mdi mdi-upload"></i> Upload Photos';
                    }
                }, 300);
            }
        }
        
        // Handle new image removal with X button
        if (e.target.closest('.remove-new-image')) {
            const button = e.target.closest('.remove-new-image');
            const index = parseInt(button.getAttribute('data-index'));
            
            // Remove from allNewFiles
            allNewFiles.splice(index, 1);
            
            // Re-display all images
            displayAllNewImages();
            
            // Update status
            updateImageStatus();
            
            // Check stage transitions
            if (allNewFiles.length === 0) {
                showStage(1);
                clearAllBtn.style.display = 'none';
            }
            
            // Re-enable adding if we were at limit
            const totalImages = getCurrentImageCount() + allNewFiles.length;
            if (totalImages < maxImages) {
                chooseBtn.disabled = false;
                chooseBtn.innerHTML = '<i class="mdi mdi-upload"></i> Upload Photos';
            }
            
            showToast('Image removed from upload queue', 'info');
        }
    });
    
    function getCurrentImageCount() {
        return document.querySelectorAll('#current-images-grid [data-image]').length;
    }
    
    function showStage(stage) {
        currentStage = stage;
        
        // Hide all stages
        step2Actions.style.display = 'none';
        step3Actions.style.display = 'none';
        
        // Show appropriate stage
        switch(stage) {
            case 1:
                // Stage 1 is always visible (choose images)
                break;
            case 2:
                step2Actions.style.display = 'block';
                step2Actions.style.animation = 'slideInUp 0.5s ease';
                break;
            case 3:
                step3Actions.style.display = 'block';
                step3Actions.style.animation = 'slideInUp 0.5s ease';
                // Hide stage 2
                step2Actions.style.display = 'none';
                break;
        }
    }
    
    function uploadImagesWithAnimation() {
        // Disable upload button and show progress
        uploadImagesBtn.disabled = true;
        uploadImagesBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Preparing...';
        uploadProgress.style.display = 'block';
        
        // Create FormData
        const formData = new FormData();
        allNewFiles.forEach((file, index) => {
            formData.append('images[]', file);
        });
        
        // Add product ID
        formData.append('product_id', document.querySelector('[name="product_id"]').value);
        formData.append('upload_only', 'true'); // Flag to indicate upload-only mode
        
        // Simulate upload progress
        let progress = 0;
        const progressInterval = setInterval(() => {
            progress += Math.random() * 15;
            if (progress > 95) {
                progress = 95;
            }
            
            uploadProgressBar.style.width = progress + '%';
            uploadStatus.textContent = `Uploading images... ${Math.round(progress)}%`;
        }, 200);
        
        // Upload via AJAX
        fetch('<?= base_url('admin/products/upload-images/' . $product['id']) ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            clearInterval(progressInterval);
            
            if (data.success) {
                // Complete progress
                uploadProgressBar.style.width = '100%';
                uploadStatus.textContent = 'Upload complete!';
                
                // Store uploaded files info
                uploadedFiles = data.uploaded_files || [];
                
                // Update success message
                document.getElementById('upload-success-message').textContent = 
                    `${uploadedFiles.length} images uploaded successfully!`;
                
                // Show stage 3 after animation
                setTimeout(() => {
                    showStage(3);
                }, 1000);
                
                showToast(`Successfully uploaded ${uploadedFiles.length} images!`, 'success');
            } else {
                throw new Error(data.message || 'Upload failed');
            }
        })
        .catch(error => {
            clearInterval(progressInterval);
            console.error('Upload error:', error);
            
            uploadProgressBar.style.width = '0%';
            uploadStatus.textContent = 'Upload failed';
            uploadStatus.className = 'mt-2 mb-0 text-danger';
            
            // Re-enable upload button
            uploadImagesBtn.disabled = false;
            uploadImagesBtn.innerHTML = '<i class="mdi mdi-cloud-upload"></i> Upload Images';
            
            showToast('Upload failed: ' + error.message, 'error');
        });
    }
    
    function applyPhotoChanges() {
        console.log('🔧 Starting applyPhotoChanges()');
        
        applyChangesBtn.disabled = true;
        applyChangesBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Applying Changes...';
        
        // Create FormData for final application
        const formData = new FormData();
        formData.append('product_id', document.querySelector('[name="product_id"]').value);
        formData.append('apply_uploaded_images', 'true');
        
        console.log('📋 Product ID:', document.querySelector('[name="product_id"]').value);
        console.log('📂 Uploaded files count:', uploadedFiles.length);
        
        // Add removed images if any
        if (window.imagesToRemove && window.imagesToRemove.length > 0) {
            formData.append('images_to_remove', JSON.stringify(window.imagesToRemove));
            console.log('🗑️ Images to remove:', window.imagesToRemove);
        }
        
        console.log('🚀 Sending request to apply-image-changes endpoint...');
        
        fetch('<?= base_url('admin/products/apply-image-changes/' . $product['id']) ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            console.log('📡 Response status:', response.status);
            return response.json();
        })
        .then(data => {
            console.log('📥 Response data:', data);
            
            if (data.success) {
                showToast('Photo changes applied successfully!', 'success');
                
                // Reload page to show updated images
                setTimeout(() => {
                    console.log('🔄 Reloading page...');
                    window.location.reload();
                }, 1500);
            } else {
                throw new Error(data.message || 'Failed to apply changes');
            }
        })
        .catch(error => {
            console.error('❌ Apply changes error:', error);
            
            applyChangesBtn.disabled = false;
            applyChangesBtn.innerHTML = '<i class="mdi mdi-check-all"></i> Apply Photo Changes';
            
            showToast('Failed to apply changes: ' + error.message, 'error');
        });
    }
    
    function showApplyRemovalChanges() {
        // Hide other stages and show apply changes for removals
        step2Actions.style.display = 'none';
        step3Actions.style.display = 'block';
        step3Actions.style.animation = 'slideInUp 0.5s ease';
        
        // Update the success message for removals
        const successMessage = document.getElementById('upload-success-message');
        const removedCount = window.imagesToRemove ? window.imagesToRemove.length : 0;
        successMessage.textContent = `${removedCount} image(s) marked for removal`;
        
        // Update the stage label
        const stageLabel = step3Actions.querySelector('.upload-stage-label');
        if (stageLabel) {
            stageLabel.textContent = 'Changes Ready';
            stageLabel.classList.add('text-warning');
            stageLabel.classList.remove('text-success');
        }
        
        // Update apply button text
        applyChangesBtn.innerHTML = '<i class="mdi mdi-check-all"></i> Apply Removal Changes';
        
        // Update cancel button text  
        cancelUploadBtn.innerHTML = '<i class="mdi mdi-undo"></i> Cancel Removals';
        
        currentStage = 3;
    }
    
    function cancelRemovalChanges() {
        // Reset removal list
        window.imagesToRemove = [];
        
        // Hide apply changes stage
        step3Actions.style.display = 'none';
        
        // Reload page to restore removed images in display
        showToast('Removal cancelled. Reloading page...', 'info');
        setTimeout(() => {
            window.location.reload();
        }, 1000);
    }
    
    function cancelUpload() {
        allNewFiles = [];
        uploadedFiles = [];
        imagePreviewGrid.innerHTML = '';
        
        // Reset progress
        uploadProgress.style.display = 'none';
        uploadProgressBar.style.width = '0%';
        uploadStatus.textContent = 'Preparing upload...';
        uploadStatus.className = 'mt-2 mb-0 text-muted';
        
        // Reset buttons
        uploadImagesBtn.disabled = false;
        uploadImagesBtn.innerHTML = '<i class="mdi mdi-cloud-upload"></i> Upload Images';
        
        // Return to stage 1
        showStage(1);
        clearAllBtn.style.display = 'none';
        
        // Reset choose button
        chooseBtn.disabled = false;
        chooseBtn.innerHTML = '<i class="mdi mdi-upload"></i> Upload Photos';
        
        updateImageStatus();
        showToast('Upload cancelled', 'info');
    }
    
    function updateFileInput() {
        const dt = new DataTransfer();
        allNewFiles.forEach(file => dt.items.add(file));
        imagesInput.files = dt.files;
    }

    function displayNewImagePreviews(files, startIndex = 0) {
        files.forEach((file, index) => {
            const actualIndex = startIndex + index;
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewCard = document.createElement('div');
                previewCard.className = 'col-md-4 mb-3 new-image-preview';
                previewCard.innerHTML = `
                    <div class="card image-card border-success">
                        <img src="${e.target.result}" 
                             alt="New Image Preview" 
                             class="card-img-top" 
                             style="height: 120px; object-fit: cover;">
                        <div class="card-body p-2 text-center">
                            <span class="badge badge-success">Pending</span>
                            ${actualIndex === 0 ? '<span class="badge badge-primary ml-1">Main</span>' : ''}
                        </div>
                    </div>
                `;
                imagePreviewGrid.appendChild(previewCard);
            };
            reader.readAsDataURL(file);
        });
    }
    
    function displayAllNewImages() {
        // Clear existing new image previews
        const existingPreviews = imagePreviewGrid.querySelectorAll('.new-image-preview');
        existingPreviews.forEach(preview => preview.remove());
        
        // Display all accumulated new images
        allNewFiles.forEach((file, index) => {
            const reader = new FileReader();
            reader.onload = function(e) {
                const previewCard = document.createElement('div');
                previewCard.className = 'col-md-4 mb-3 new-image-preview';
                previewCard.innerHTML = `
                    <div class="card image-card border-primary">
                        <img src="${e.target.result}" 
                             alt="New Image Preview" 
                             class="card-img-top" 
                             style="height: 120px; object-fit: cover;">
                        <div class="card-body p-2 text-center">
                            <button type="button" 
                                    class="btn btn-outline-danger btn-sm remove-new-image" 
                                    data-index="${index}"
                                    title="Remove Image">
                                <i class="mdi mdi-delete"></i>
                            </button>
                            <span class="badge badge-info ml-1">Added</span>
                            ${index === 0 ? '<span class="badge badge-primary ml-1">Main</span>' : ''}
                        </div>
                    </div>
                `;
                imagePreviewGrid.appendChild(previewCard);
            };
            reader.readAsDataURL(file);
        });
    }

    function updateImageStatus() {
        const currentCount = getCurrentImageCount();
        const newCount = allNewFiles.length;
        const totalCount = currentCount + newCount;
        
        let statusClass = 'alert-light';
        let statusText = '';
        
        if (newCount > 0) {
            statusClass = 'alert-success';
            statusText = `${newCount} images ready to upload. Total: ${totalCount}/${maxImages}`;
        } else {
            statusClass = 'alert-light';
            statusText = `Ready to upload photos. Current: ${currentCount}/${maxImages}`;
        }
        
        if (totalCount >= maxImages) {
            statusClass = 'alert-danger';
            statusText = `Maximum ${maxImages} images reached!`;
        }
        
        imageStatus.className = `alert border text-center ${statusClass}`;
        imageCountText.textContent = statusText;
    }
    
    // Initialize status and stage
    updateImageStatus();
    showStage(1);
}

function setupProfitCalculation() {
    const priceInput = document.querySelector('input[name="price"]');
    const costPriceInput = document.querySelector('input[name="cost_price"]');

    priceInput.addEventListener('input', calculateProfit);
    costPriceInput.addEventListener('input', calculateProfit);
}

function calculateProfit() {
    const priceInput = document.querySelector('input[name="price"]');
    const costPriceInput = document.querySelector('input[name="cost_price"]');
    const profitMarginSpan = document.getElementById('profit-margin');
    const profitPerUnitSpan = document.getElementById('profit-per-unit');
    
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

function setupFormSubmission() {
    const form = document.getElementById('productForm');
    const submitBtn = document.getElementById('submit-btn');

    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Clear previous validation errors
        clearValidationErrors();
        
        // Show loading state
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="mdi mdi-loading mdi-spin"></i> Updating Product...';
        
        // Create FormData object
        const formData = new FormData(form);
        
        // Add removed images information
        if (window.imagesToRemove && window.imagesToRemove.length > 0) {
            // Update the hidden field
            document.getElementById('images-to-remove').value = JSON.stringify(window.imagesToRemove);
        }
        
        // Collect and add variation data
        const variationData = collectVariationData();
        formData.append('variations_data', JSON.stringify(variationData));
        
        console.log('📤 Submitting form with variation data:', variationData);
        
        // Submit via AJAX
        fetch('<?= base_url('admin/products/update/' . $product['id']) ?>', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                let message = 'Product updated successfully!';
                if (data.warnings && data.warnings.length > 0) {
                    message += '\n\nWarnings:\n' + data.warnings.join('\n');
                }
                showToast(message, 'success');
                setTimeout(() => {
                    window.location.href = '<?= base_url('admin/products') ?>';
                }, 1500);
            } else {
                if (data.errors) {
                    showValidationErrors(data.errors);
                } else {
                    showToast(data.message || 'Failed to update product', 'error');
                }
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showToast('An error occurred while updating the product', 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="mdi mdi-content-save"></i> Update Product';
        });
    });
}

async function deleteProduct(productId) {
    const confirmed = await showConfirmModal(
        'Are you sure you want to delete this product? This action cannot be undone.',
        'Delete Product'
    );
    
    if (!confirmed) {
        return;
    }
    
    fetch(`<?= base_url('admin/products/delete') ?>/${productId}`, {
        method: 'DELETE',
        headers: {
            'Content-Type': 'application/json'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Product deleted successfully!', 'success');
            setTimeout(() => {
                window.location.href = '<?= base_url('admin/products') ?>';
            }, 1500);
        } else {
            showToast(data.message || 'Failed to delete product', 'error');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        showToast('An error occurred while deleting the product', 'error');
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

console.log('✅ Product Edit Form scripts loaded successfully');
</script>

<style>
.image-upload-container {
    text-align: center;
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

.remove-existing-image {
    transition: all 0.2s ease;
}

.remove-existing-image:hover {
    transform: scale(1.05);
}

.border-success {
    border-color: #28a745 !important;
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

/* Upload Stage Styling */
.upload-stage-divider {
    display: flex;
    align-items: center;
    margin: 1rem 0;
}

.upload-divider {
    flex: 1;
    height: 1px;
    background: linear-gradient(to right, transparent, #ddd, transparent);
    border: none;
    margin: 0 1rem;
}

.upload-stage-label {
    background: #f8f9fa;
    padding: 0.5rem 1rem;
    border-radius: 20px;
    font-size: 0.9em;
    font-weight: 600;
    color: #495057;
    border: 2px solid #e9ecef;
    white-space: nowrap;
}

.upload-stage-label.text-success {
    background: #d4edda;
    color: #155724;
    border-color: #c3e6cb;
}

/* Progress Bar Enhancements */
.progress {
    height: 8px;
    border-radius: 10px;
    background-color: #e9ecef;
    overflow: hidden;
}

.progress-bar {
    background: linear-gradient(45deg, #007bff, #0056b3);
    border-radius: 10px;
    transition: width 0.3s ease;
}

/* Button Animations */
.pulse-animation {
    animation: pulse 2s infinite;
}

.bounce-animation {
    animation: bounce 1s;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(0, 123, 255, 0.7);
    }
    70% {
        box-shadow: 0 0 0 10px rgba(0, 123, 255, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(0, 123, 255, 0);
    }
}

@keyframes bounce {
    0%, 20%, 53%, 80%, 100% {
        transform: translate3d(0, 0, 0);
    }
    40%, 43% {
        transform: translate3d(0, -10px, 0);
    }
    70% {
        transform: translate3d(0, -5px, 0);
    }
    90% {
        transform: translate3d(0, -2px, 0);
    }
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

@keyframes fadeOutDown {
    from {
        opacity: 1;
        transform: translateY(0);
    }
    to {
        opacity: 0;
        transform: translateY(20px);
    }
}

@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes slideInRight {
    from { 
        transform: translateX(100%); 
        opacity: 0; 
    }
    to { 
        transform: translateX(0); 
        opacity: 1; 
    }
}

@keyframes slideOutRight {
    from { 
        transform: translateX(0); 
        opacity: 1; 
    }
    to { 
        transform: translateX(100%); 
        opacity: 0; 
    }
}

/* Stage Transition Effects */
#step-2-actions, #step-3-actions {
    border: 2px dashed #007bff;
    border-radius: 10px;
    padding: 1.5rem;
    background: linear-gradient(135deg, #f8f9ff 0%, #e3f2fd 100%);
    position: relative;
    overflow: hidden;
}

#step-2-actions::before {
    content: '';
    position: absolute;
    top: -2px;
    left: -2px;
    right: -2px;
    bottom: -2px;
    background: linear-gradient(45deg, #007bff, #28a745, #007bff);
    background-size: 300% 300%;
    border-radius: 10px;
    z-index: -1;
    animation: gradientBorder 3s ease infinite;
}

#step-3-actions {
    border-color: #28a745;
    background: linear-gradient(135deg, #f8fff8 0%, #e8f5e8 100%);
}

#step-3-actions::before {
    background: linear-gradient(45deg, #28a745, #20c997, #28a745);
}

@keyframes gradientBorder {
    0% {
        background-position: 0% 50%;
    }
    50% {
        background-position: 100% 50%;
    }
    100% {
        background-position: 0% 50%;
    }
}

.badge {
    font-size: 0.7em;
}

.alert .mdi {
    opacity: 0.5;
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

/* Enhanced Button Styling */
.btn-lg {
    font-size: 1.1rem;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    transition: all 0.3s ease;
}

.btn-lg:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 15px rgba(0,0,0,0.1);
}

/* Loading States */
.mdi-spin {
    animation: spin 1s linear infinite;
}

@keyframes spin {
    from { transform: rotate(0deg); }
    to { transform: rotate(360deg); }
}

/* Image Status Enhancements */
#image-status {
    transition: all 0.3s ease;
    border-radius: 8px;
}

#image-status.alert-warning {
    background: linear-gradient(135deg, #fff3cd 0%, #ffeaa7 100%);
    border-color: #ffc107;
    animation: glow 2s ease-in-out infinite alternate;
}

#image-status.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #a8e6cf 100%);
    border-color: #28a745;
}

#image-status.alert-danger {
    background: linear-gradient(135deg, #f8d7da 0%, #ff7675 100%);
    border-color: #dc3545;
    animation: shake 0.5s ease-in-out;
}

@keyframes glow {
    from { box-shadow: 0 0 5px rgba(255, 193, 7, 0.5); }
    to { box-shadow: 0 0 20px rgba(255, 193, 7, 0.8); }
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

/* Modal Enhancements */
.modal-dialog-centered {
    display: flex;
    align-items: center;
    min-height: calc(100% - 1rem);
}

.modal-content {
    border-radius: 10px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.3);
    border: 3px solid #e9ecef;
}

.modal-content.border-success {
    border-color: #28a745 !important;
}

.modal-content.border-warning {
    border-color: #ffc107 !important;
}

.modal-content.border-danger {
    border-color: #dc3545 !important;
}

.modal-content.border-info {
    border-color: #17a2b8 !important;
}

.modal-header {
    border-bottom: 2px solid #e9ecef;
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
    border-radius: 7px 7px 0 0;
}

.modal-title {
    font-weight: 600;
    color: #495057;
}

.modal-body {
    padding: 2rem;
    font-size: 1.1rem;
    line-height: 1.6;
    color: #495057;
}

.modal-footer {
    border-top: 2px solid #e9ecef;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
    border-radius: 0 0 7px 7px;
    padding: 1rem 2rem;
}

.modal-footer .btn {
    min-width: 100px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

/* Modal animation */
.modal.fade .modal-dialog {
    transform: scale(0.8) translateY(-50px);
    transition: all 0.3s ease;
}

.modal.show .modal-dialog {
    transform: scale(1) translateY(0);
}

/* Image Gallery Enhancements */
.main-product-image {
    transition: all 0.3s ease;
}

.main-product-image:hover {
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
}

.thumbnail-card {
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
    overflow: hidden;
    border-radius: 5px;
}

.thumbnail-card:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
}

.thumbnail-overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.7);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    color: white;
    font-size: 1.5rem;
}

.thumbnail-card:hover .thumbnail-overlay {
    opacity: 1;
}

.management-card {
    border: 2px solid #e9ecef;
    transition: all 0.3s ease;
}

.management-card:hover {
    border-color: #007bff;
    transform: translateY(-2px);
}

/* Gallery Modal Styling */
#imageGalleryModal .modal-dialog {
    max-width: 95vw;
}

#imageGalleryModal .modal-content {
    border-radius: 15px;
    overflow: hidden;
}

.gallery-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 10;
    border-radius: 50%;
    width: 50px;
    height: 50px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    transition: all 0.3s ease;
}

.gallery-prev {
    left: 20px;
}

.gallery-next {
    right: 20px;
}

.gallery-nav-btn:hover {
    transform: translateY(-50%) scale(1.1);
    box-shadow: 0 6px 20px rgba(0,0,0,0.4);
}

.gallery-thumbnails {
    text-align: center;
    max-height: 80px;
    overflow-x: auto;
    padding: 10px 0;
}

.gallery-thumb-img {
    border: 3px solid transparent;
    transition: all 0.3s ease;
}

.gallery-thumb-img:hover {
    border-color: #17a2b8;
    transform: scale(1.1);
}

.gallery-thumb-img.active {
    border-color: #007bff;
    transform: scale(1.15);
    box-shadow: 0 4px 15px rgba(0,123,255,0.5);
}

.gallery-info {
    background: linear-gradient(to top, rgba(0,0,0,0.8), transparent);
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
}

/* Image Counter Styling */
.badge {
    font-size: 0.75em;
    padding: 0.375rem 0.75rem;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .thumbnail-gallery .col-md-3 {
        flex: 0 0 50%;
        max-width: 50%;
    }
    
    .gallery-nav-btn {
        width: 40px;
        height: 40px;
    }
    
    .gallery-prev {
        left: 10px;
    }
    
    .gallery-next {
        right: 10px;
    }
    
    .main-product-image {
        height: 250px !important;
    }
}

/* Variation Form Styling */
.variation-item {
    border: 2px solid #e9ecef;
    border-radius: 8px;
    transition: all 0.3s ease;
    margin-bottom: 1rem;
}

.variation-item:hover {
    border-color: #007bff;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.1);
}

.variation-item .card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 2px solid #dee2e6;
}

.variation-name {
    font-weight: 600;
    border: 2px solid #ced4da;
    transition: border-color 0.3s ease;
}

.variation-name:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.option-item {
    background: #f8f9fa;
    border-radius: 6px;
    padding: 0.75rem;
    margin-bottom: 0.5rem;
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.option-item:hover {
    background: #ffffff;
    border-color: #007bff;
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.1);
}

.option-name {
    font-weight: 500;
    border: 1px solid #ced4da;
}

.option-value, .option-price, .option-stock {
    border: 1px solid #ced4da;
}

.option-name:focus, .option-value:focus, .option-price:focus, .option-stock:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.1rem rgba(0, 123, 255, 0.25);
}

.add-option-btn {
    border: 2px dashed #6c757d;
    background: transparent;
    color: #6c757d;
    font-weight: 600;
    transition: all 0.3s ease;
}

.add-option-btn:hover {
    border-color: #007bff;
    background: #007bff;
    color: white;
    transform: translateY(-1px);
}

.remove-variation, .remove-option {
    transition: all 0.3s ease;
}

.remove-variation:hover, .remove-option:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
}

/* Form Check Enhancements */
.form-check-input {
    width: 1.2em;
    height: 1.2em;
    border: 2px solid #ced4da;
    transition: all 0.3s ease;
}

.form-check-input:checked {
    background-color: #007bff;
    border-color: #007bff;
    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.form-check-label {
    font-weight: 500;
    color: #495057;
    margin-left: 0.5rem;
}

/* Variation Cards */
.border-primary {
    border-color: #007bff !important;
}

.bg-light {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%) !important;
}

/* Input Group Enhancements */
.input-group-text {
    background: linear-gradient(135deg, #e9ecef 0%, #dee2e6 100%);
    border: 1px solid #ced4da;
    font-weight: 600;
    color: #495057;
}

.input-group .form-control {
    border-left: none;
}

.input-group .form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 0.1rem rgba(0, 123, 255, 0.25);
}

/* Small Text Enhancements */
.text-muted {
    font-size: 0.875em;
    font-style: italic;
}

/* Button Group Styling for Actions */
.text-right .btn {
    margin-left: 0.25rem;
}

/* Animation Classes */
.variation-item {
    animation: fadeInUp 0.5s ease;
}

.option-item {
    animation: fadeInUp 0.3s ease;
}

/* Loading States for Dynamic Content */
.variation-item.loading {
    opacity: 0.6;
    pointer-events: none;
}

.option-item.loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Enhanced Border Effects */
.variation-item.border-primary {
    border-color: #007bff !important;
    box-shadow: 0 0 0 0.1rem rgba(0, 123, 255, 0.1);
}

/* Focus States */
.variation-item:focus-within {
    border-color: #007bff;
    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.15);
}

.option-item:focus-within {
    background: #ffffff;
    border-color: #007bff;
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.15);
}

/* Information Modal Styling */
#variationInfoModal .modal-header {
    background: linear-gradient(135deg, #17a2b8 0%, #138496 100%) !important;
    border-bottom: none;
}

#variationInfoModal .modal-body {
    max-height: 70vh;
    overflow-y: auto;
    padding: 2rem;
}

#variationInfoModal .info-section h6 {
    font-weight: 600;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

#variationInfoModal .field-explanation {
    background: #f8f9fa;
    border-left: 4px solid #007bff;
    padding: 1rem;
    border-radius: 0 6px 6px 0;
    margin-bottom: 1rem;
}

#variationInfoModal .example-box {
    font-size: 0.9em;
    border: 1px solid #dee2e6;
    background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
}

#variationInfoModal .example-case {
    background: #ffffff;
    border: 1px solid #dee2e6;
    border-radius: 8px;
    padding: 1rem;
    box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

#variationInfoModal .table {
    font-size: 0.85em;
    margin-bottom: 0;
}

#variationInfoModal .table th {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    font-weight: 600;
    font-size: 0.8em;
    border-top: none;
}

#variationInfoModal .table td {
    vertical-align: middle;
    padding: 0.5rem;
}

#variationInfoModal .badge {
    font-size: 0.75em;
    padding: 0.4rem 0.8rem;
    font-weight: 600;
}

#variationInfoModal .text-sm {
    font-size: 0.9em;
    line-height: 1.4;
}

#variationInfoModal .modal-footer {
    border-top: 2px solid #e9ecef;
    background: linear-gradient(135deg, #f8f9fa 0%, #ffffff 100%);
}

/* Scrollbar styling for modal */
#variationInfoModal .modal-body::-webkit-scrollbar {
    width: 6px;
}

#variationInfoModal .modal-body::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

#variationInfoModal .modal-body::-webkit-scrollbar-thumb {
    background: #17a2b8;
    border-radius: 3px;
}

#variationInfoModal .modal-body::-webkit-scrollbar-thumb:hover {
    background: #138496;
}

/* Badge color variations with enhanced gradients and animations */
#variationInfoModal .badge-primary {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
    transition: all 0.3s ease;
}

#variationInfoModal .badge-primary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
}

#variationInfoModal .badge-warning {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
    color: white;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    box-shadow: 0 2px 4px rgba(240, 147, 251, 0.3);
    transition: all 0.3s ease;
}

#variationInfoModal .badge-warning:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(240, 147, 251, 0.4);
}

#variationInfoModal .badge-success {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
    color: white;
    text-shadow: 0 1px 2px rgba(0,0,0,0.2);
    box-shadow: 0 2px 4px rgba(79, 172, 254, 0.3);
    transition: all 0.3s ease;
}

#variationInfoModal .badge-success:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(79, 172, 254, 0.4);
}

#variationInfoModal .badge-info {
    background: linear-gradient(135deg, #a8edea 0%, #fed6e3 100%);
    color: #2c3e50;
    text-shadow: 0 1px 1px rgba(255,255,255,0.5);
    box-shadow: 0 2px 4px rgba(168, 237, 234, 0.3);
    transition: all 0.3s ease;
    font-weight: 700;
}

#variationInfoModal .badge-info:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(168, 237, 234, 0.4);
}

#variationInfoModal .badge-secondary {
    background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%);
    color: #8b4513;
    text-shadow: 0 1px 1px rgba(255,255,255,0.3);
    box-shadow: 0 2px 4px rgba(255, 236, 210, 0.3);
    transition: all 0.3s ease;
    font-weight: 700;
}

#variationInfoModal .badge-secondary:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(255, 236, 210, 0.4);
}

#variationInfoModal .badge-dark {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
    box-shadow: 0 2px 4px rgba(102, 126, 234, 0.3);
    transition: all 0.3s ease;
}

#variationInfoModal .badge-dark:hover {
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(102, 126, 234, 0.4);
}

/* Enhanced badge styling */
#variationInfoModal .badge {
    font-size: 0.8em;
    padding: 0.5rem 1rem;
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    border-radius: 20px;
    border: 2px solid rgba(255,255,255,0.2);
    position: relative;
    overflow: hidden;
}

#variationInfoModal .badge::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent);
    transition: left 0.5s ease;
}

#variationInfoModal .badge:hover::before {
    left: 100%;
}

/* Field explanation enhancements */
#variationInfoModal .field-explanation {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-left: 5px solid #007bff;
    padding: 1.2rem;
    border-radius: 0 8px 8px 0;
    margin-bottom: 1.5rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    transition: all 0.3s ease;
}

#variationInfoModal .field-explanation:hover {
    transform: translateX(5px);
    box-shadow: 0 4px 15px rgba(0,123,255,0.1);
}

#variationInfoModal .field-explanation::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 5px;
    height: 100%;
    background: linear-gradient(to bottom, #007bff, #0056b3);
    transition: width 0.3s ease;
}

#variationInfoModal .field-explanation:hover::before {
    width: 8px;
}
</style>
<?= $this->endSection() ?>