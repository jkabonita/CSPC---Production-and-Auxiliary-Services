<!-- PrebuiltUI Enhanced Form Component -->
<form class="bg-white rounded-xl border border-gray-200 shadow-sm p-8 <?= $formClass ?? '' ?>" 
      method="<?= $formMethod ?? 'POST' ?>"
      action="<?= $formAction ?? '' ?>"
      <?= isset($formId) ? 'id="' . $formId . '"' : '' ?>
      <?= isset($formEnctype) ? 'enctype="' . $formEnctype . '"' : '' ?>>
    
    <!-- CSRF Token -->
    <?= csrf_field() ?>
    
    <!-- Form Header -->
    <?php if (isset($formTitle) || isset($formDescription)): ?>
        <div class="mb-8">
            <?php if (isset($formTitle)): ?>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">
                    <?= $formTitle ?>
                </h2>
            <?php endif; ?>
            
            <?php if (isset($formDescription)): ?>
                <p class="text-gray-600 leading-relaxed">
                    <?= $formDescription ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Form Sections -->
    <?php foreach ($formSections ?? [['fields' => $formFields ?? []]] as $sectionIndex => $section): ?>
        <div class="form-section <?= $section['class'] ?? '' ?> <?= $sectionIndex > 0 ? 'mt-8' : '' ?>">
            <!-- Section Header -->
            <?php if (isset($section['title']) || isset($section['description'])): ?>
                <div class="mb-6 pb-4 border-b border-gray-200">
                    <?php if (isset($section['title'])): ?>
                        <h3 class="text-lg font-semibold text-gray-900 mb-1">
                            <?= $section['title'] ?>
                        </h3>
                    <?php endif; ?>
                    
                    <?php if (isset($section['description'])): ?>
                        <p class="text-sm text-gray-600">
                            <?= $section['description'] ?>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <!-- Section Fields -->
            <div class="grid gap-6 <?= $section['layout'] ?? 'grid-cols-1 md:grid-cols-2' ?>">
                <?php foreach ($section['fields'] as $field): ?>
                    <div class="form-group <?= $field['groupClass'] ?? '' ?> <?= isset($field['fullWidth']) && $field['fullWidth'] ? 'md:col-span-2' : '' ?>">
                        <!-- Field Label -->
                        <?php if (isset($field['label']) && $field['type'] !== 'hidden'): ?>
                            <label for="<?= $field['name'] ?>" class="block text-sm font-medium text-gray-700 mb-2">
                                <?= $field['label'] ?>
                                <?php if ($field['required'] ?? false): ?>
                                    <span class="text-red-500 ml-1">*</span>
                                <?php endif; ?>
                            </label>
                        <?php endif; ?>
                        
                        <!-- Field Input -->
                        <?php switch ($field['type']):
                            case 'text':
                            case 'email':
                            case 'password':
                            case 'number':
                            case 'tel':
                            case 'url': ?>
                                <div class="relative">
                                    <?php if (isset($field['icon'])): ?>
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="<?= $field['icon'] ?> text-gray-400"></i>
                                        </div>
                                    <?php endif; ?>
                                    <input type="<?= $field['type'] ?>"
                                           name="<?= $field['name'] ?>"
                                           id="<?= $field['name'] ?>"
                                           value="<?= old($field['name'], $field['value'] ?? '') ?>"
                                           placeholder="<?= $field['placeholder'] ?? '' ?>"
                                           class="input <?= isset($field['icon']) ? 'pl-10' : '' ?> <?= $field['class'] ?? '' ?>"
                                           <?= $field['required'] ?? false ? 'required' : '' ?>
                                           <?= isset($field['min']) ? 'min="' . $field['min'] . '"' : '' ?>
                                           <?= isset($field['max']) ? 'max="' . $field['max'] . '"' : '' ?>
                                           <?= isset($field['step']) ? 'step="' . $field['step'] . '"' : '' ?>
                                           <?= isset($field['pattern']) ? 'pattern="' . $field['pattern'] . '"' : '' ?>
                                           <?= isset($field['readonly']) && $field['readonly'] ? 'readonly' : '' ?>
                                           <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>>
                                </div>
                                <?php break; ?>
                            
                            <?php case 'textarea': ?>
                                <textarea name="<?= $field['name'] ?>"
                                          id="<?= $field['name'] ?>"
                                          placeholder="<?= $field['placeholder'] ?? '' ?>"
                                          rows="<?= $field['rows'] ?? 4 ?>"
                                          class="input resize-y <?= $field['class'] ?? '' ?>"
                                          <?= $field['required'] ?? false ? 'required' : '' ?>
                                          <?= isset($field['readonly']) && $field['readonly'] ? 'readonly' : '' ?>
                                          <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>><?= old($field['name'], $field['value'] ?? '') ?></textarea>
                                <?php break; ?>
                            
                            <?php case 'select': ?>
                                <select name="<?= $field['name'] ?>"
                                        id="<?= $field['name'] ?>"
                                        class="select-trigger <?= $field['class'] ?? '' ?>"
                                        <?= $field['required'] ?? false ? 'required' : '' ?>
                                        <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>>
                                    <?php if (isset($field['placeholder'])): ?>
                                        <option value=""><?= $field['placeholder'] ?></option>
                                    <?php endif; ?>
                                    <?php foreach ($field['options'] ?? [] as $option): ?>
                                        <option value="<?= $option['value'] ?>" 
                                                <?= (old($field['name'], $field['value'] ?? '') == $option['value']) ? 'selected' : '' ?>>
                                            <?= $option['label'] ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <?php break; ?>
                            
                            <?php case 'checkbox': ?>
                                <div class="flex items-center space-x-3">
                                    <input type="checkbox"
                                           name="<?= $field['name'] ?>"
                                           id="<?= $field['name'] ?>"
                                           value="<?= $field['value'] ?? '1' ?>"
                                           class="checkbox <?= $field['class'] ?? '' ?>"
                                           <?= (old($field['name'], $field['checked'] ?? false)) ? 'checked' : '' ?>
                                           <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>>
                                    <?php if (isset($field['checkboxLabel'])): ?>
                                        <label for="<?= $field['name'] ?>" class="text-sm text-gray-700">
                                            <?= $field['checkboxLabel'] ?>
                                        </label>
                                    <?php endif; ?>
                                </div>
                                <?php break; ?>
                            
                            <?php case 'radio': ?>
                                <div class="space-y-3">
                                    <?php foreach ($field['options'] ?? [] as $option): ?>
                                        <div class="flex items-center space-x-3">
                                            <input type="radio"
                                                   name="<?= $field['name'] ?>"
                                                   id="<?= $field['name'] ?>_<?= $option['value'] ?>"
                                                   value="<?= $option['value'] ?>"
                                                   class="radio <?= $field['class'] ?? '' ?>"
                                                   <?= (old($field['name'], $field['value'] ?? '') == $option['value']) ? 'checked' : '' ?>
                                                   <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>>
                                            <label for="<?= $field['name'] ?>_<?= $option['value'] ?>" class="text-sm text-gray-700">
                                                <?= $option['label'] ?>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <?php break; ?>
                            
                            <?php case 'file': ?>
                                <div class="file-upload-container">
                                    <input type="file"
                                           name="<?= $field['name'] ?>"
                                           id="<?= $field['name'] ?>"
                                           class="hidden file-input"
                                           <?= isset($field['accept']) ? 'accept="' . $field['accept'] . '"' : '' ?>
                                           <?= isset($field['multiple']) && $field['multiple'] ? 'multiple' : '' ?>
                                           <?= $field['required'] ?? false ? 'required' : '' ?>
                                           <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>>
                                    
                                    <div class="file-upload-area border-2 border-dashed border-gray-300 rounded-lg p-6 text-center transition-colors hover:border-primary-500 cursor-pointer"
                                         onclick="document.getElementById('<?= $field['name'] ?>').click()">
                                        <div class="w-12 h-12 mx-auto mb-4 bg-gray-100 rounded-full flex items-center justify-center">
                                            <i class="fas fa-cloud-upload-alt text-xl text-gray-400"></i>
                                        </div>
                                        <p class="text-sm font-medium text-gray-900 mb-1">Click to upload files</p>
                                        <p class="text-xs text-gray-500">
                                            <?= $field['uploadText'] ?? 'or drag and drop' ?>
                                        </p>
                                        <?php if (isset($field['maxSize'])): ?>
                                            <p class="text-xs text-gray-400 mt-2">Max size: <?= $field['maxSize'] ?></p>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="file-preview mt-3 hidden">
                                        <!-- File preview will be shown here -->
                                    </div>
                                </div>
                                <?php break; ?>
                            
                            <?php case 'hidden': ?>
                                <input type="hidden"
                                       name="<?= $field['name'] ?>"
                                       value="<?= $field['value'] ?? '' ?>">
                                <?php break; ?>
                            
                            <?php case 'toggle': ?>
                                <label class="inline-flex items-center cursor-pointer">
                                    <input type="checkbox"
                                           name="<?= $field['name'] ?>"
                                           id="<?= $field['name'] ?>"
                                           value="<?= $field['value'] ?? '1' ?>"
                                           class="sr-only peer"
                                           <?= (old($field['name'], $field['checked'] ?? false)) ? 'checked' : '' ?>
                                           <?= isset($field['disabled']) && $field['disabled'] ? 'disabled' : '' ?>>
                                    <div class="relative w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary-600"></div>
                                    <?php if (isset($field['toggleLabel'])): ?>
                                        <span class="ml-3 text-sm text-gray-700"><?= $field['toggleLabel'] ?></span>
                                    <?php endif; ?>
                                </label>
                                <?php break; ?>
                            
                            <?php case 'custom': ?>
                                <?= $field['html'] ?? '' ?>
                                <?php break; ?>
                        <?php endswitch; ?>
                        
                        <!-- Field Help Text -->
                        <?php if (isset($field['help'])): ?>
                            <p class="mt-2 text-xs text-gray-500">
                                <?= $field['help'] ?>
                            </p>
                        <?php endif; ?>
                        
                        <!-- Field Error -->
                        <?php if (session('errors') && session('errors')->has($field['name'])): ?>
                            <p class="mt-2 text-xs text-red-600 flex items-center">
                                <i class="fas fa-exclamation-circle mr-1"></i>
                                <?= session('errors')->first($field['name']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    
    <!-- Form Actions -->
    <?php if (isset($formActions)): ?>
        <div class="mt-8 pt-6 border-t border-gray-200 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <?php foreach ($formActions['secondary'] ?? [] as $action): ?>
                    <button type="<?= $action['type'] ?? 'button' ?>"
                            class="btn btn-<?= $action['variant'] ?? 'outline' ?>"
                            <?= isset($action['onclick']) ? 'onclick="' . $action['onclick'] . '"' : '' ?>>
                        <?php if (isset($action['icon'])): ?>
                            <i class="<?= $action['icon'] ?> mr-2"></i>
                        <?php endif; ?>
                        <?= $action['label'] ?>
                    </button>
                <?php endforeach; ?>
            </div>
            
            <div class="flex items-center space-x-3">
                <?php foreach ($formActions['primary'] ?? [] as $action): ?>
                    <button type="<?= $action['type'] ?? 'submit' ?>"
                            class="btn btn-<?= $action['variant'] ?? 'primary' ?>"
                            <?= isset($action['onclick']) ? 'onclick="' . $action['onclick'] . '"' : '' ?>>
                        <?php if (isset($action['icon'])): ?>
                            <i class="<?= $action['icon'] ?> mr-2"></i>
                        <?php endif; ?>
                        <?= $action['label'] ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // File upload functionality with drag and drop
    const fileInputs = document.querySelectorAll('.file-input');
    
    fileInputs.forEach(input => {
        const container = input.closest('.file-upload-container');
        const uploadArea = container.querySelector('.file-upload-area');
        const previewContainer = container.querySelector('.file-preview');
        
        // File input change handler
        input.addEventListener('change', function() {
            handleFiles(this.files, previewContainer);
        });
        
        // Drag and drop handlers
        uploadArea.addEventListener('dragover', function(e) {
            e.preventDefault();
            this.classList.add('border-primary-500', 'bg-primary-50');
        });
        
        uploadArea.addEventListener('dragleave', function(e) {
            e.preventDefault();
            this.classList.remove('border-primary-500', 'bg-primary-50');
        });
        
        uploadArea.addEventListener('drop', function(e) {
            e.preventDefault();
            this.classList.remove('border-primary-500', 'bg-primary-50');
            
            const files = e.dataTransfer.files;
            input.files = files;
            handleFiles(files, previewContainer);
        });
    });
    
    function handleFiles(files, previewContainer) {
        if (files.length > 0) {
            previewContainer.classList.remove('hidden');
            previewContainer.innerHTML = Array.from(files).map(file => `
                <div class="file-item flex items-center justify-between p-3 bg-gray-50 rounded-lg border">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 bg-primary-100 rounded-lg flex items-center justify-center">
                            <i class="fas fa-file text-primary-600 text-sm"></i>
                        </div>
                        <div>
                            <div class="text-sm font-medium text-gray-900">${file.name}</div>
                            <div class="text-xs text-gray-500">${(file.size / 1024).toFixed(1)} KB</div>
                        </div>
                    </div>
                    <button type="button" class="text-gray-400 hover:text-red-500 transition-colors" onclick="this.closest('.file-item').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            `).join('');
        } else {
            previewContainer.classList.add('hidden');
        }
    }
    
    // Form validation enhancement
    const form = document.querySelector('.bg-white.rounded-xl');
    if (form) {
        form.addEventListener('submit', function(e) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.disabled) {
                ProdAxSys.setLoading(submitBtn, true);
                
                // Re-enable after 5 seconds to prevent permanent disable
                setTimeout(() => {
                    if (submitBtn.disabled) {
                        ProdAxSys.setLoading(submitBtn, false);
                    }
                }, 5000);
            }
        });
        
        // Real-time validation
        const inputs = form.querySelectorAll('input, select, textarea');
        inputs.forEach(input => {
            input.addEventListener('blur', function() {
                validateField(this);
            });
            
            input.addEventListener('input', function() {
                if (this.classList.contains('border-red-300')) {
                    validateField(this);
                }
            });
        });
    }
    
    function validateField(field) {
        const isValid = field.checkValidity();
        
        if (isValid) {
            field.classList.remove('border-red-300', 'focus:border-red-500', 'focus:ring-red-500');
            field.classList.add('border-green-300', 'focus:border-green-500', 'focus:ring-green-500');
        } else {
            field.classList.remove('border-green-300', 'focus:border-green-500', 'focus:ring-green-500');
            field.classList.add('border-red-300', 'focus:border-red-500', 'focus:ring-red-500');
        }
    }
});
</script>