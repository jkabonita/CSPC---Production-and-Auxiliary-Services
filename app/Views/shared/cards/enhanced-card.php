<?php
/**
 * PrebuiltUI Card Component
 * 
 * Usage:
 * <?= $this->include('components/enhanced-card', [
 *     'title' => 'Card Title',
 *     'content' => 'Card content here',
 *     'image' => 'path/to/image.jpg',
 *     'type' => 'default|product|dashboard|minimal',
 *     'actions' => [
 *         ['text' => 'Button', 'href' => '/link', 'variant' => 'primary']
 *     ]
 * ]) ?>
 */

// Default values
$type = $type ?? 'default';
$title = $title ?? '';
$subtitle = $subtitle ?? '';
$content = $content ?? '';
$image = $image ?? '';
$icon = $icon ?? '';
$badge = $badge ?? '';
$badgeVariant = $badgeVariant ?? 'default';
$actions = $actions ?? [];
$stats = $stats ?? [];
$tags = $tags ?? [];
$progress = $progress ?? null;
$headerActions = $headerActions ?? [];
$cardId = $cardId ?? 'card-' . uniqid();
$hover = $hover ?? true;
$clickable = $clickable ?? false;
$clickUrl = $clickUrl ?? '';

// Card classes based on type and hover
$cardClasses = 'bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden';
if ($hover) {
    $cardClasses .= ' hover:shadow-lg hover:-translate-y-1 transition-all duration-300';
}
if ($clickable && $clickUrl) {
    $cardClasses .= ' cursor-pointer';
}

// Type-specific styling
switch ($type) {
    case 'product':
        $cardClasses .= ' product-card';
        break;
    case 'dashboard':
        $cardClasses .= ' dashboard-card';
        break;
    case 'minimal':
        $cardClasses = 'bg-white rounded-lg border border-gray-100 shadow-sm overflow-hidden';
        break;
}

// Card data attributes
$dataAttrs = 'data-card-type="' . $type . '"';
if ($clickable && $clickUrl) {
    $dataAttrs .= ' onclick="window.location.href=\'' . $clickUrl . '\'"';
}
?>

<div class="<?= $cardClasses ?>" <?= $dataAttrs ?> id="<?= $cardId ?>">
    <!-- Image Header (if provided) -->
    <?php if ($image): ?>
        <div class="relative aspect-video overflow-hidden">
            <img src="<?= $image ?>" class="w-full h-full object-cover" alt="<?= $title ?>">
            
            <!-- Badge Overlay -->
            <?php if ($badge): ?>
                <div class="absolute top-3 right-3">
                    <span class="badge badge-<?= $badgeVariant ?>"><?= $badge ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Icon Overlay -->
            <?php if ($icon): ?>
                <div class="absolute bottom-3 left-3">
                    <div class="bg-white bg-opacity-90 backdrop-blur-sm rounded-full p-2 shadow-sm">
                        <i class="<?= $icon ?> text-primary-600"></i>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
    
    <!-- Card Header -->
    <?php if ($title || $subtitle || $icon || $badge || !empty($headerActions)): ?>
        <div class="p-6 pb-4">
            <div class="flex justify-between items-start">
                <div class="flex-1 min-w-0">
                    <?php if ($icon && !$image): ?>
                        <div class="flex items-center mb-3">
                            <div class="bg-primary-100 rounded-lg p-2 mr-3">
                                <i class="<?= $icon ?> text-primary-600"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <?php if ($title): ?>
                                    <h3 class="text-lg font-semibold text-gray-900 truncate"><?= $title ?></h3>
                                <?php endif; ?>
                                <?php if ($subtitle): ?>
                                    <p class="text-sm text-gray-500 truncate"><?= $subtitle ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <?php if ($title): ?>
                            <h3 class="text-lg font-semibold text-gray-900 mb-1"><?= $title ?></h3>
                        <?php endif; ?>
                        <?php if ($subtitle): ?>
                            <p class="text-sm text-gray-500"><?= $subtitle ?></p>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                
                <!-- Header Actions -->
                <div class="flex items-center space-x-2 ml-4">
                    <?php if ($badge && !$image): ?>
                        <span class="badge badge-<?= $badgeVariant ?>"><?= $badge ?></span>
                    <?php endif; ?>
                    
                    <?php foreach ($headerActions as $action): ?>
                        <?php if (isset($action['dropdown'])): ?>
                            <div class="relative" x-data="{ open: false }">
                                <button @click="open = !open" class="btn btn-ghost btn-sm">
                                    <i class="<?= $action['icon'] ?? 'fas fa-ellipsis-v' ?>"></i>
                                </button>
                                <div x-show="open" @click.away="open = false" x-transition class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-lg border border-gray-200 py-1 z-10">
                                    <?php foreach ($action['dropdown'] as $item): ?>
                                        <a href="<?= $item['href'] ?? '#' ?>" class="dropdown-item flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                            <?php if (isset($item['icon'])): ?>
                                                <i class="<?= $item['icon'] ?> mr-2 w-4"></i>
                                            <?php endif; ?>
                                            <?= $item['text'] ?>
                                        </a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <a href="<?= $action['href'] ?? '#' ?>" class="btn <?= $action['variant'] ?? 'btn-ghost' ?> btn-sm">
                                <?php if (isset($action['icon'])): ?>
                                    <i class="<?= $action['icon'] ?> mr-1"></i>
                                <?php endif; ?>
                                <?= $action['text'] ?>
                            </a>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
    
    <!-- Card Body -->
    <div class="px-6 <?= !($title || $subtitle || $icon || $badge || !empty($headerActions)) ? 'pt-6' : '' ?>">
        <!-- Content -->
        <?php if ($content): ?>
            <div class="text-gray-700 mb-4"><?= $content ?></div>
        <?php endif; ?>
        
        <!-- Stats Grid -->
        <?php if (!empty($stats)): ?>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <?php foreach ($stats as $stat): ?>
                    <div class="text-center p-3 bg-gray-50 rounded-lg">
                        <div class="text-2xl font-bold text-primary-600"><?= $stat['value'] ?></div>
                        <div class="text-sm text-gray-500"><?= $stat['label'] ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        
        <!-- Progress Bar -->
        <?php if ($progress): ?>
            <div class="mb-4">
                <div class="flex justify-between items-center mb-2">
                    <span class="text-sm text-gray-700"><?= $progress['label'] ?? 'Progress' ?></span>
                    <span class="text-sm font-medium text-gray-900"><?= $progress['value'] ?? 0 ?>%</span>
                </div>
                <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-<?= $progress['variant'] ?? 'primary' ?>-600 h-2 rounded-full transition-all duration-300" 
                         style="width: <?= $progress['value'] ?? 0 ?>%"></div>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Tags -->
        <?php if (!empty($tags)): ?>
            <div class="flex flex-wrap gap-2 mb-4">
                <?php foreach ($tags as $tag): ?>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800"><?= $tag ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Card Footer with Actions -->
    <?php if (!empty($actions)): ?>
        <div class="px-6 pb-6 <?= $content || !empty($stats) || $progress || !empty($tags) ? '' : 'pt-0' ?>">
            <div class="flex flex-wrap gap-2">
                <?php foreach ($actions as $action): ?>
                    <?php if (isset($action['href'])): ?>
                        <a href="<?= $action['href'] ?>" class="btn btn-<?= $action['variant'] ?? 'primary' ?> <?= $action['size'] ?? '' ?>">
                            <?php if (isset($action['icon'])): ?>
                                <i class="<?= $action['icon'] ?> mr-2"></i>
                            <?php endif; ?>
                            <?= $action['text'] ?>
                        </a>
                    <?php else: ?>
                        <button type="button" 
                                class="btn btn-<?= $action['variant'] ?? 'primary' ?> <?= $action['size'] ?? '' ?>"
                                <?php if (isset($action['onclick'])): ?>onclick="<?= $action['onclick'] ?>"<?php endif; ?>
                                <?php if (isset($action['id'])): ?>id="<?= $action['id'] ?>"<?php endif; ?>>
                            <?php if (isset($action['icon'])): ?>
                                <i class="<?= $action['icon'] ?> mr-2"></i>
                            <?php endif; ?>
                            <?= $action['text'] ?>
                        </button>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>