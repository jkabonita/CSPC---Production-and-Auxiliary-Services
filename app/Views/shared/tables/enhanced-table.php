<!-- PrebuiltUI Enhanced Data Table Component -->
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden <?= $containerClass ?? '' ?>">
    <!-- Table Header -->
    <?php if (isset($tableTitle) || isset($tableActions)): ?>
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50">
            <div class="flex items-center justify-between">
                <div>
                    <?php if (isset($tableTitle)): ?>
                        <h2 class="text-lg font-semibold text-gray-900"><?= $tableTitle ?></h2>
                    <?php endif; ?>
                    <?php if (isset($tableSubtitle)): ?>
                        <p class="mt-1 text-sm text-gray-600"><?= $tableSubtitle ?></p>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($tableActions)): ?>
                    <div class="flex items-center space-x-3">
                        <?php foreach ($tableActions as $action): ?>
                            <button class="btn btn-<?= $action['variant'] ?? 'outline' ?> btn-sm"
                                    <?= isset($action['onclick']) ? 'onclick="' . $action['onclick'] . '"' : '' ?>
                                    <?= isset($action['href']) ? 'onclick="window.location.href=\'' . $action['href'] . '\'"' : '' ?>>
                                <?php if (isset($action['icon'])): ?>
                                    <i class="<?= $action['icon'] ?> mr-2"></i>
                                <?php endif; ?>
                                <?= $action['label'] ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Search and Filters -->
    <?php if (isset($enableSearch) && $enableSearch): ?>
        <div class="px-6 py-4 bg-gray-50 border-b border-gray-200">
            <div class="flex items-center justify-between space-x-4">
                <div class="flex-1 max-w-md">
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                            <i class="fas fa-search text-gray-400"></i>
                        </div>
                        <input type="text" 
                               placeholder="<?= $searchPlaceholder ?? 'Search...' ?>"
                               class="input pl-10 w-full"
                               id="tableSearch">
                    </div>
                </div>
                
                <?php if (isset($tableFilters)): ?>
                    <div class="flex items-center space-x-3">
                        <?php foreach ($tableFilters as $filter): ?>
                            <select class="select-trigger min-w-0" id="filter_<?= $filter['id'] ?>">
                                <option value=""><?= $filter['placeholder'] ?></option>
                                <?php foreach ($filter['options'] as $option): ?>
                                    <option value="<?= $option['value'] ?>"><?= $option['label'] ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Table Container -->
    <div class="overflow-x-auto custom-scrollbar">
        <table class="table">
            <!-- Table Head -->
            <thead class="table-header">
                <tr>
                    <?php if (isset($enableRowSelection) && $enableRowSelection): ?>
                        <th class="table-head w-12">
                            <input type="checkbox" class="checkbox" id="selectAll">
                        </th>
                    <?php endif; ?>
                    
                    <?php foreach ($tableColumns as $column): ?>
                        <th class="table-head <?= $column['class'] ?? '' ?> <?= $column['sortable'] ?? false ? 'cursor-pointer hover:bg-gray-100' : '' ?>"
                            <?= $column['sortable'] ?? false ? 'onclick="sortTable(\'' . $column['key'] . '\')"' : '' ?>>
                            <div class="flex items-center space-x-2">
                                <span><?= $column['label'] ?></span>
                                <?php if ($column['sortable'] ?? false): ?>
                                    <div class="sort-indicator">
                                        <i class="fas fa-sort text-gray-400 text-xs hover:text-gray-600 transition-colors"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </th>
                    <?php endforeach; ?>
                    
                    <?php if (isset($enableRowActions) && $enableRowActions): ?>
                        <th class="table-head w-32 text-right">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            
            <!-- Table Body -->
            <tbody class="table-body">
                <?php if (empty($tableData)): ?>
                    <tr>
                        <td colspan="<?= count($tableColumns) + (($enableRowSelection ?? false) ? 1 : 0) + (($enableRowActions ?? false) ? 1 : 0) ?>" 
                            class="table-cell text-center py-12">
                            <div class="flex flex-col items-center justify-center text-gray-500">
                                <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                                    <i class="fas fa-inbox text-2xl text-gray-400"></i>
                                </div>
                                <p class="text-lg font-medium text-gray-900 mb-1">No data available</p>
                                <p class="text-sm text-gray-500"><?= $emptyMessage ?? 'No records found to display' ?></p>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tableData as $rowIndex => $row): ?>
                        <tr class="table-row <?= $row['_rowClass'] ?? '' ?>" data-row-id="<?= $row['_id'] ?? $rowIndex ?>">
                            <?php if (isset($enableRowSelection) && $enableRowSelection): ?>
                                <td class="table-cell">
                                    <input type="checkbox" class="checkbox row-checkbox" value="<?= $row['_id'] ?? $rowIndex ?>">
                                </td>
                            <?php endif; ?>
                            
                            <?php foreach ($tableColumns as $column): ?>
                                <td class="table-cell <?= $column['cellClass'] ?? '' ?>">
                                    <?php if (isset($column['render']) && is_callable($column['render'])): ?>
                                        <?= $column['render']($row[$column['key']] ?? '', $row) ?>
                                    <?php elseif (isset($column['type'])): ?>
                                        <?php switch ($column['type']):
                                            case 'image': ?>
                                                <img src="<?= $row[$column['key']] ?? '' ?>" 
                                                     alt="<?= $column['alt'] ?? '' ?>"
                                                     class="w-10 h-10 rounded-lg object-cover">
                                                <?php break; ?>
                                            
                                            <?php case 'badge': ?>
                                                <span class="badge badge-<?= $column['badgeClass']($row[$column['key']] ?? '') ?? 'default' ?>">
                                                    <?= $row[$column['key']] ?? '' ?>
                                                </span>
                                                <?php break; ?>
                                            
                                            <?php case 'currency': ?>
                                                <span class="font-medium text-green-600">
                                                    <?= '₱' . number_format($row[$column['key']] ?? 0, 2) ?>
                                                </span>
                                                <?php break; ?>
                                            
                                            <?php case 'date': ?>
                                                <span class="text-sm text-gray-600">
                                                    <?= date($column['format'] ?? 'M j, Y', strtotime($row[$column['key']] ?? '')) ?>
                                                </span>
                                                <?php break; ?>
                                            
                                            <?php case 'boolean': ?>
                                                <span class="badge badge-<?= $row[$column['key']] ? 'success' : 'secondary' ?>">
                                                    <?= $row[$column['key']] ? ($column['trueLabel'] ?? 'Yes') : ($column['falseLabel'] ?? 'No') ?>
                                                </span>
                                                <?php break; ?>
                                            
                                            <?php case 'avatar': ?>
                                                <div class="flex items-center">
                                                    <img src="<?= $row[$column['key']] ?? '' ?>" 
                                                         alt="<?= $row[$column['nameKey'] ?? 'name'] ?? '' ?>"
                                                         class="w-8 h-8 rounded-full mr-3">
                                                    <div>
                                                        <div class="text-sm font-medium text-gray-900"><?= $row[$column['nameKey'] ?? 'name'] ?? '' ?></div>
                                                        <?php if (isset($column['emailKey'])): ?>
                                                            <div class="text-xs text-gray-500"><?= $row[$column['emailKey']] ?? '' ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                                <?php break; ?>
                                            
                                            <?php default: ?>
                                                <span class="text-sm text-gray-900"><?= $row[$column['key']] ?? '' ?></span>
                                                <?php break; ?>
                                        <?php endswitch; ?>
                                    <?php else: ?>
                                        <span class="text-sm text-gray-900"><?= $row[$column['key']] ?? '' ?></span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            
                            <?php if (isset($enableRowActions) && $enableRowActions): ?>
                                <td class="table-cell text-right">
                                    <div class="flex items-center justify-end space-x-1">
                                        <?php foreach ($rowActions ?? [] as $action): ?>
                                            <button class="btn btn-ghost btn-sm text-gray-400 hover:text-gray-600" 
                                                    title="<?= $action['title'] ?? $action['label'] ?>"
                                                    <?= isset($action['onclick']) ? 'onclick="' . str_replace('{id}', $row['_id'] ?? $rowIndex, $action['onclick']) . '"' : '' ?>>
                                                <i class="<?= $action['icon'] ?>"></i>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <!-- Table Pagination -->
    <?php if (isset($tablePagination)): ?>
        <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 flex items-center justify-between">
            <div class="text-sm text-gray-700">
                Showing <span class="font-medium"><?= $tablePagination['from'] ?></span> to <span class="font-medium"><?= $tablePagination['to'] ?></span> of <span class="font-medium"><?= $tablePagination['total'] ?></span> results
            </div>
            
            <div class="flex items-center space-x-2">
                <button class="btn btn-outline btn-sm" 
                        <?= $tablePagination['currentPage'] <= 1 ? 'disabled' : '' ?>
                        onclick="changePage(<?= $tablePagination['currentPage'] - 1 ?>)">
                    <i class="fas fa-chevron-left"></i>
                </button>
                
                <?php for ($i = max(1, $tablePagination['currentPage'] - 2); $i <= min($tablePagination['totalPages'], $tablePagination['currentPage'] + 2); $i++): ?>
                    <button class="btn <?= $i === $tablePagination['currentPage'] ? 'btn-primary' : 'btn-outline' ?> btn-sm min-w-8"
                            onclick="changePage(<?= $i ?>)">
                        <?= $i ?>
                    </button>
                <?php endfor; ?>
                
                <button class="btn btn-outline btn-sm" 
                        <?= $tablePagination['currentPage'] >= $tablePagination['totalPages'] ? 'disabled' : '' ?>
                        onclick="changePage(<?= $tablePagination['currentPage'] + 1 ?>)">
                    <i class="fas fa-chevron-right"></i>
                </button>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
// Table functionality
document.addEventListener('DOMContentLoaded', function() {
    // Select all functionality
    const selectAllCheckbox = document.getElementById('selectAll');
    const rowCheckboxes = document.querySelectorAll('.row-checkbox');
    
    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            rowCheckboxes.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        // Update select all when individual checkboxes change
        rowCheckboxes.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const checkedCount = document.querySelectorAll('.row-checkbox:checked').length;
                selectAllCheckbox.checked = checkedCount === rowCheckboxes.length;
                selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < rowCheckboxes.length;
            });
        });
    }
    
    // Search functionality
    const searchInput = document.getElementById('tableSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const searchTerm = this.value.toLowerCase();
            const tableRows = document.querySelectorAll('.table-body .table-row');
            
            tableRows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(searchTerm) ? '' : 'none';
            });
            
            // Update empty state
            const visibleRows = Array.from(tableRows).filter(row => row.style.display !== 'none');
            const emptyRow = document.querySelector('.table-body tr td[colspan]');
            if (emptyRow && visibleRows.length === 0 && searchTerm) {
                emptyRow.parentElement.style.display = '';
                emptyRow.innerHTML = `
                    <div class="flex flex-col items-center justify-center text-gray-500 py-12">
                        <div class="w-16 h-16 bg-gray-100 rounded-full flex items-center justify-center mb-4">
                            <i class="fas fa-search text-2xl text-gray-400"></i>
                        </div>
                        <p class="text-lg font-medium text-gray-900 mb-1">No results found</p>
                        <p class="text-sm text-gray-500">Try adjusting your search to find what you're looking for.</p>
                    </div>
                `;
            }
        });
    }
    
    // Filter functionality
    const filters = document.querySelectorAll('[id^="filter_"]');
    filters.forEach(filter => {
        filter.addEventListener('change', function() {
            // Implement filter logic based on your needs
            console.log('Filter changed:', this.id, this.value);
        });
    });
});

// Sorting functionality
function sortTable(columnKey) {
    // Implementation for table sorting
    console.log('Sorting by:', columnKey);
    
    const table = document.querySelector('.table');
    const tbody = table.querySelector('.table-body');
    const rows = Array.from(tbody.querySelectorAll('.table-row'));
    
    // Simple text-based sorting (enhance as needed)
    const columnIndex = Array.from(table.querySelectorAll('.table-head')).findIndex(th => 
        th.onclick && th.onclick.toString().includes(columnKey)
    );
    
    if (columnIndex === -1) return;
    
    const isAscending = !table.dataset[`sorted_${columnKey}`] || table.dataset[`sorted_${columnKey}`] === 'desc';
    
    rows.sort((a, b) => {
        const aText = a.cells[columnIndex].textContent.trim();
        const bText = b.cells[columnIndex].textContent.trim();
        
        // Check if numeric
        const aNum = parseFloat(aText.replace(/[^0-9.-]/g, ''));
        const bNum = parseFloat(bText.replace(/[^0-9.-]/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return isAscending ? aNum - bNum : bNum - aNum;
        } else {
            return isAscending ? 
                aText.localeCompare(bText) : 
                bText.localeCompare(aText);
        }
    });
    
    // Update sort indicators
    table.querySelectorAll('.sort-indicator i').forEach(icon => {
        icon.className = 'fas fa-sort text-gray-400 text-xs hover:text-gray-600 transition-colors';
    });
    
    const currentHeader = table.querySelector(`[onclick*="${columnKey}"] .sort-indicator i`);
    if (currentHeader) {
        currentHeader.className = `fas fa-sort-${isAscending ? 'up' : 'down'} text-primary-600 text-xs`;
    }
    
    // Re-append sorted rows
    rows.forEach(row => tbody.appendChild(row));
    
    // Store sort direction
    table.dataset[`sorted_${columnKey}`] = isAscending ? 'asc' : 'desc';
}

// Pagination functionality
function changePage(page) {
    // Implementation for page change
    console.log('Changing to page:', page);
    // You would typically make an AJAX request here or update the URL
}
</script>