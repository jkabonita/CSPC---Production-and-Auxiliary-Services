<?php
// Extract table configuration
$table_id = $table_config['id'] ?? 'data-table';
$table_class = $table_config['class'] ?? 'admin-table';
$sortable = $table_config['sortable'] ?? true;
$searchable = $table_config['searchable'] ?? true;
$paginated = $table_config['paginated'] ?? true;
$exportable = $table_config['exportable'] ?? false;
$selectable = $table_config['selectable'] ?? false;

// Data and columns
$data = $data ?? [];
$columns = $columns ?? [];
$actions_column = $actions_column ?? [];
?>

<div class="data-table-wrapper">
    <?php if ($searchable && !empty($data)): ?>
    <div class="table-header">
        <div class="table-search">
            <input type="text" 
                   id="<?= $table_id ?>-search" 
                   placeholder="Search..." 
                   class="search-input">
            <i class="fi fi-rr-search search-icon"></i>
        </div>
        <?php if ($exportable): ?>
        <div class="table-actions">
            <button class="btn btn-outline btn-sm" onclick="exportTable('<?= $table_id ?>')">
                <i class="fi fi-rr-download"></i>
                Export
            </button>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <div class="table-container">
        <table id="<?= $table_id ?>" class="<?= $table_class ?>">
            <thead>
                <tr>
                    <?php if ($selectable): ?>
                    <th class="select-column">
                        <input type="checkbox" class="select-all">
                    </th>
                    <?php endif; ?>
                    
                    <?php foreach ($columns as $column): ?>
                    <th class="<?= $column['class'] ?? '' ?> <?= $sortable ? 'sortable' : '' ?>" 
                        data-column="<?= $column['key'] ?>">
                        <?= $column['label'] ?>
                        <?php if ($sortable): ?>
                        <i class="fi fi-rr-sort sort-icon"></i>
                        <?php endif; ?>
                    </th>
                    <?php endforeach; ?>
                    
                    <?php if (!empty($actions_column)): ?>
                    <th class="actions-column">Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($data)): ?>
                    <?php foreach ($data as $row): ?>
                    <tr>
                        <?php if ($selectable): ?>
                        <td class="select-column">
                            <input type="checkbox" class="row-select" value="<?= $row['id'] ?? '' ?>">
                        </td>
                        <?php endif; ?>
                        
                        <?php foreach ($columns as $column): ?>
                        <td class="<?= $column['class'] ?? '' ?>">
                            <?php
                            $value = $row[$column['key']] ?? '';
                            $format = $column['format'] ?? 'text';
                            
                            switch ($format) {
                                case 'currency':
                                    echo '₱' . number_format((float)$value, 2);
                                    break;
                                    
                                case 'datetime':
                                    if ($value) {
                                        echo date('M j, Y g:i A', strtotime($value));
                                    }
                                    break;
                                    
                                case 'date':
                                    if ($value) {
                                        echo date('M j, Y', strtotime($value));
                                    }
                                    break;
                                    
                                case 'badge':
                                    $badge_mapping = $column['badge_mapping'] ?? [];
                                    $badge_class = $badge_mapping[$value] ?? 'secondary';
                                    echo "<span class=\"badge badge-{$badge_class}\">" . ucfirst($value) . "</span>";
                                    break;
                                    
                                case 'link':
                                    $link_url = $column['link_url'] ?? '#';
                                    // Replace placeholders with actual values
                                    foreach ($row as $key => $val) {
                                        $link_url = str_replace('{' . $key . '}', $val, $link_url);
                                    }
                                    echo "<a href=\"{$link_url}\" class=\"table-link\">#{$value}</a>";
                                    break;
                                    
                                case 'image':
                                    if ($value) {
                                        echo "<img src=\"{$value}\" alt=\"Image\" class=\"table-image\">";
                                    } else {
                                        echo "<div class=\"table-image-placeholder\"><i class=\"fi fi-rr-picture\"></i></div>";
                                    }
                                    break;
                                    
                                case 'boolean':
                                    echo $value ? 
                                        '<span class="badge badge-success">Yes</span>' : 
                                        '<span class="badge badge-secondary">No</span>';
                                    break;
                                    
                                default:
                                    echo htmlspecialchars($value);
                                    break;
                            }
                            ?>
                        </td>
                        <?php endforeach; ?>
                        
                        <?php if (!empty($actions_column)): ?>
                        <td class="actions-column">
                            <div class="action-buttons">
                                <?php foreach ($actions_column as $action): ?>
                                <?php
                                $action_url = $action['url'] ?? '#';
                                // Replace placeholders with actual values
                                foreach ($row as $key => $val) {
                                    $action_url = str_replace('{' . $key . '}', $val, $action_url);
                                }
                                $button_class = 'btn btn-' . ($action['type'] ?? 'secondary') . ' btn-sm';
                                ?>
                                <a href="<?= $action_url ?>" 
                                   class="<?= $button_class ?>" 
                                   title="<?= $action['label'] ?>">
                                    <i class="fi fi-rr-<?= $action['icon'] ?>"></i>
                                </a>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="<?= count($columns) + ($selectable ? 1 : 0) + (!empty($actions_column) ? 1 : 0) ?>" 
                            class="no-data">
                            <div class="no-data-content">
                                <i class="fi fi-rr-document"></i>
                                <p>No data available</p>
                            </div>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <?php if ($paginated && !empty($data) && count($data) > 10): ?>
    <div class="table-pagination">
        <div class="pagination-info">
            Showing <span class="pagination-start">1</span> to <span class="pagination-end">10</span> 
            of <span class="pagination-total"><?= count($data) ?></span> entries
        </div>
        <div class="pagination-controls">
            <button class="btn btn-outline btn-sm pagination-prev" disabled>
                <i class="fi fi-rr-angle-left"></i> Previous
            </button>
            <button class="btn btn-outline btn-sm pagination-next">
                Next <i class="fi fi-rr-angle-right"></i>
            </button>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.data-table-wrapper {
    background: white;
    border-radius: 0.5rem;
    overflow: hidden;
}

.table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border-bottom: 1px solid var(--color-border);
    background: var(--color-gray-50);
}

.table-search {
    position: relative;
    max-width: 300px;
}

.search-input {
    width: 100%;
    padding: 0.5rem 0.75rem 0.5rem 2.5rem;
    border: 1px solid var(--color-border);
    border-radius: 0.375rem;
    font-size: 0.875rem;
    background: white;
}

.search-icon {
    position: absolute;
    left: 0.75rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-text-muted);
    font-size: 0.875rem;
}

.table-actions {
    display: flex;
    gap: 0.5rem;
}

.table-container {
    overflow-x: auto;
}

.admin-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.admin-table.compact {
    font-size: 0.8125rem;
}

.admin-table th,
.admin-table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--color-border);
}

.admin-table th {
    background: var(--color-gray-50);
    font-weight: 600;
    color: var(--color-text);
    position: relative;
    white-space: nowrap;
}

.admin-table th.sortable {
    cursor: pointer;
    user-select: none;
    transition: background-color 0.2s ease;
}

.admin-table th.sortable:hover {
    background: var(--color-gray-100);
}

.sort-icon {
    margin-left: 0.5rem;
    opacity: 0.5;
    transition: opacity 0.2s ease;
}

.admin-table th.sortable:hover .sort-icon {
    opacity: 1;
}

.admin-table tbody tr {
    transition: background-color 0.2s ease;
}

.admin-table tbody tr:hover {
    background: var(--color-gray-50);
}

.select-column {
    width: 40px;
    text-align: center;
}

.actions-column {
    width: 120px;
    text-align: center;
}

.action-buttons {
    display: flex;
    gap: 0.25rem;
    justify-content: center;
}

.table-link {
    color: var(--color-primary-600);
    text-decoration: none;
    font-weight: 600;
    transition: color 0.2s ease;
}

.table-link:hover {
    color: var(--color-primary-700);
    text-decoration: underline;
}

.badge {
    display: inline-flex;
    align-items: center;
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
    font-weight: 600;
    border-radius: 0.375rem;
    text-transform: uppercase;
    letter-spacing: 0.025em;
}

.badge.badge-primary {
    background: var(--color-primary-100);
    color: var(--color-primary-700);
}

.badge.badge-secondary {
    background: var(--color-gray-100);
    color: var(--color-gray-700);
}

.badge.badge-success {
    background: var(--color-success-100);
    color: var(--color-success-700);
}

.badge.badge-warning {
    background: var(--color-warning-100);
    color: var(--color-warning-700);
}

.badge.badge-danger {
    background: var(--color-danger-100);
    color: var(--color-danger-700);
}

.badge.badge-info {
    background: var(--color-info-100);
    color: var(--color-info-700);
}

.table-image {
    width: 40px;
    height: 40px;
    object-fit: cover;
    border-radius: 0.375rem;
}

.table-image-placeholder {
    width: 40px;
    height: 40px;
    background: var(--color-gray-100);
    border-radius: 0.375rem;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-text-muted);
}

.no-data {
    text-align: center;
    padding: 3rem 1rem;
}

.no-data-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 0.5rem;
    color: var(--color-text-muted);
}

.no-data-content i {
    font-size: 2rem;
    opacity: 0.5;
}

.table-pagination {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 1rem;
    border-top: 1px solid var(--color-border);
    background: var(--color-gray-50);
}

.pagination-info {
    font-size: 0.875rem;
    color: var(--color-text-muted);
}

.pagination-controls {
    display: flex;
    gap: 0.5rem;
}

/* Responsive Design */
@media (max-width: 768px) {
    .table-header {
        flex-direction: column;
        gap: 1rem;
        align-items: stretch;
    }
    
    .table-search {
        max-width: none;
    }
    
    .admin-table th,
    .admin-table td {
        padding: 0.5rem;
    }
    
    .table-pagination {
        flex-direction: column;
        gap: 1rem;
        text-align: center;
    }
    
    .action-buttons {
        flex-direction: column;
    }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    initializeDataTable('<?= $table_id ?>');
});

function initializeDataTable(tableId) {
    const table = document.getElementById(tableId);
    if (!table) return;
    
    // Initialize search functionality
    const searchInput = document.getElementById(tableId + '-search');
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            filterTable(tableId, this.value);
        });
    }
    
    // Initialize sorting functionality
    const sortableHeaders = table.querySelectorAll('th.sortable');
    sortableHeaders.forEach(header => {
        header.addEventListener('click', function() {
            sortTable(tableId, this.dataset.column);
        });
    });
    
    // Initialize select all functionality
    const selectAll = table.querySelector('.select-all');
    const rowSelects = table.querySelectorAll('.row-select');
    
    if (selectAll && rowSelects.length > 0) {
        selectAll.addEventListener('change', function() {
            rowSelects.forEach(checkbox => {
                checkbox.checked = this.checked;
            });
        });
        
        rowSelects.forEach(checkbox => {
            checkbox.addEventListener('change', function() {
                const allChecked = Array.from(rowSelects).every(cb => cb.checked);
                const noneChecked = Array.from(rowSelects).every(cb => !cb.checked);
                
                selectAll.checked = allChecked;
                selectAll.indeterminate = !allChecked && !noneChecked;
            });
        });
    }
}

function filterTable(tableId, searchTerm) {
    const table = document.getElementById(tableId);
    const tbody = table.querySelector('tbody');
    const rows = tbody.querySelectorAll('tr');
    
    searchTerm = searchTerm.toLowerCase();
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}

function sortTable(tableId, column) {
    const table = document.getElementById(tableId);
    const tbody = table.querySelector('tbody');
    const rows = Array.from(tbody.querySelectorAll('tr'));
    
    // Find column index
    const headers = Array.from(table.querySelectorAll('th'));
    const columnIndex = headers.findIndex(th => th.dataset.column === column);
    
    if (columnIndex === -1) return;
    
    // Sort rows
    rows.sort((a, b) => {
        const aValue = a.children[columnIndex].textContent.trim();
        const bValue = b.children[columnIndex].textContent.trim();
        
        // Try to parse as numbers
        const aNum = parseFloat(aValue.replace(/[^\d.-]/g, ''));
        const bNum = parseFloat(bValue.replace(/[^\d.-]/g, ''));
        
        if (!isNaN(aNum) && !isNaN(bNum)) {
            return aNum - bNum;
        }
        
        return aValue.localeCompare(bValue);
    });
    
    // Re-append sorted rows
    rows.forEach(row => tbody.appendChild(row));
}

function exportTable(tableId) {
    const table = document.getElementById(tableId);
    let csv = [];
    
    // Headers
    const headers = Array.from(table.querySelectorAll('th')).map(th => th.textContent.trim());
    csv.push(headers.join(','));
    
    // Rows
    const rows = table.querySelectorAll('tbody tr');
    rows.forEach(row => {
        const cells = Array.from(row.children).map(td => {
            return '"' + td.textContent.trim().replace(/"/g, '""') + '"';
        });
        csv.push(cells.join(','));
    });
    
    // Download
    const csvContent = csv.join('\n');
    const blob = new Blob([csvContent], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = tableId + '_export.csv';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>