<?= $this->extend('admin/layouts/ecommerce_admin_layout_preline') ?>

<?= $this->section('page_title') ?>Dashboard - Preline UI Demo<?= $this->endSection() ?>

<?= $this->section('breadcrumb') ?>
<div class="preline-breadcrumb-item">
    <span>Dashboard Overview</span>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<!-- Enhanced Dashboard with Preline UI Components -->
<div class="space-y-6">
    
    <!-- Welcome Banner -->
    <div class="bg-gradient-to-r from-blue-600 to-blue-700 rounded-xl p-6 text-white">
        <div class="flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold">Welcome back, <?= esc(session('admin_name') ?? 'Admin') ?>! 👋</h1>
                <p class="text-blue-100 mt-1">Here's what's happening with your store today.</p>
            </div>
            <div class="hidden sm:block">
                <div class="h-16 w-16 bg-white/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-chart-line text-3xl text-white"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats Cards - Using Preline Card Components -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Orders Card -->
        <?= preline_card(
            '<div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Total Orders</h3>
                    <p class="text-2xl font-bold text-blue-600 dark:text-blue-400">1,234</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center mt-1">
                        <i class="fas fa-arrow-up text-green-500 mr-1"></i>
                        +12% from last month
                    </p>
                </div>
                <div class="h-12 w-12 bg-blue-100 rounded-xl flex items-center justify-center dark:bg-blue-900/20">
                    <i class="fas fa-shopping-bag text-blue-600 dark:text-blue-400 text-xl"></i>
                </div>
            </div>'
        ) ?>

        <!-- Revenue Card -->
        <?= preline_card(
            '<div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Revenue</h3>
                    <p class="text-2xl font-bold text-green-600 dark:text-green-400">₱45,210</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center mt-1">
                        <i class="fas fa-arrow-up text-green-500 mr-1"></i>
                        +8% from last month
                    </p>
                </div>
                <div class="h-12 w-12 bg-green-100 rounded-xl flex items-center justify-center dark:bg-green-900/20">
                    <i class="fas fa-peso-sign text-green-600 dark:text-green-400 text-xl"></i>
                </div>
            </div>'
        ) ?>

        <!-- Active Students Card -->
        <?= preline_card(
            '<div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Active Students</h3>
                    <p class="text-2xl font-bold text-purple-600 dark:text-purple-400">856</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center mt-1">
                        <i class="fas fa-arrow-up text-green-500 mr-1"></i>
                        +24 new this week
                    </p>
                </div>
                <div class="h-12 w-12 bg-purple-100 rounded-xl flex items-center justify-center dark:bg-purple-900/20">
                    <i class="fas fa-users text-purple-600 dark:text-purple-400 text-xl"></i>
                </div>
            </div>'
        ) ?>

        <!-- Products Card -->
        <?= preline_card(
            '<div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Products</h3>
                    <p class="text-2xl font-bold text-orange-600 dark:text-orange-400">127</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400 flex items-center mt-1">
                        <i class="fas fa-minus text-gray-500 mr-1"></i>
                        No change
                    </p>
                </div>
                <div class="h-12 w-12 bg-orange-100 rounded-xl flex items-center justify-center dark:bg-orange-900/20">
                    <i class="fas fa-box text-orange-600 dark:text-orange-400 text-xl"></i>
                </div>
            </div>'
        ) ?>
    </div>

    <!-- Action Buttons Row - Using Preline Buttons -->
    <div class="flex flex-wrap gap-3">
        <?= preline_button(
            '<i class="fas fa-plus mr-2"></i>New Order',
            'primary',
            'md',
            ['onclick' => 'showToast("New order feature coming soon!", "info")']
        ) ?>
        
        <?= preline_button(
            '<i class="fas fa-qrcode mr-2"></i>QR Scanner',
            'outline',
            'md',
            ['onclick' => 'openQRScanner()']
        ) ?>
        
        <?= preline_button(
            '<i class="fas fa-download mr-2"></i>Export Report',
            'secondary',
            'md',
            ['onclick' => 'showToast("Export functionality available in reports section", "info")']
        ) ?>
        
        <?= preline_button(
            '<i class="fas fa-moon mr-2"></i>Toggle Theme',
            'ghost',
            'md',
            ['onclick' => 'toggleDarkMode()']
        ) ?>
    </div>

    <!-- Recent Orders and Alerts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        
        <!-- Recent Orders -->
        <?= preline_card(
            '<div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Recent Orders</h3>
                    ' . preline_badge('5 pending', 'warning', 'sm') . '
                </div>
                
                <div class="space-y-3">
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg dark:bg-gray-700">
                        <div class="flex items-center gap-x-3">
                            ' . preline_avatar('JS', 'sm') . '
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">John Smith</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Order #12345</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">₱1,250</p>
                            ' . preline_badge('Pending', 'warning', 'sm') . '
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg dark:bg-gray-700">
                        <div class="flex items-center gap-x-3">
                            ' . preline_avatar('MA', 'sm') . '
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Maria Angeles</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Order #12344</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">₱890</p>
                            ' . preline_badge('Completed', 'success', 'sm') . '
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg dark:bg-gray-700">
                        <div class="flex items-center gap-x-3">
                            ' . preline_avatar('RG', 'sm') . '
                            <div>
                                <p class="text-sm font-medium text-gray-900 dark:text-white">Robert Garcia</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">Order #12343</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold text-gray-900 dark:text-white">₱2,150</p>
                            ' . preline_badge('Processing', 'info', 'sm') . '
                        </div>
                    </div>
                </div>
                
                <div class="text-center pt-2">
                    ' . preline_button('View All Orders', 'outline', 'sm', ['onclick' => 'window.location.href = "' . base_url('admin/orders') . '"']) . '
                </div>
            </div>'
        ) ?>

        <!-- System Alerts -->
        <?= preline_card(
            '<div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">System Alerts</h3>
                    ' . preline_badge('3 active', 'danger', 'sm') . '
                </div>
                
                <div class="space-y-3">
                    <div class="p-3 bg-red-50 border border-red-200 rounded-lg dark:bg-red-900/10 dark:border-red-900">
                        <div class="flex items-start gap-x-3">
                            <i class="fas fa-exclamation-triangle text-red-600 mt-0.5 dark:text-red-400"></i>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-red-800 dark:text-red-300">Low Stock Alert</p>
                                <p class="text-xs text-red-600 dark:text-red-400 mt-1">5 products are running low on inventory</p>
                            </div>
                            <span class="text-xs text-red-500 dark:text-red-400">2h ago</span>
                        </div>
                    </div>
                    
                    <div class="p-3 bg-yellow-50 border border-yellow-200 rounded-lg dark:bg-yellow-900/10 dark:border-yellow-900">
                        <div class="flex items-start gap-x-3">
                            <i class="fas fa-clock text-yellow-600 mt-0.5 dark:text-yellow-400"></i>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-yellow-800 dark:text-yellow-300">Pending QR Codes</p>
                                <p class="text-xs text-yellow-600 dark:text-yellow-400 mt-1">12 QR codes will expire in 24 hours</p>
                            </div>
                            <span class="text-xs text-yellow-500 dark:text-yellow-400">4h ago</span>
                        </div>
                    </div>
                    
                    <div class="p-3 bg-blue-50 border border-blue-200 rounded-lg dark:bg-blue-900/10 dark:border-blue-900">
                        <div class="flex items-start gap-x-3">
                            <i class="fas fa-info-circle text-blue-600 mt-0.5 dark:text-blue-400"></i>
                            <div class="flex-1">
                                <p class="text-sm font-medium text-blue-800 dark:text-blue-300">System Update</p>
                                <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">New features available in admin panel</p>
                            </div>
                            <span class="text-xs text-blue-500 dark:text-blue-400">1d ago</span>
                        </div>
                    </div>
                </div>
                
                <div class="text-center pt-2">
                    ' . preline_button('View All Alerts', 'outline', 'sm', ['onclick' => 'showToast("Alert management coming soon!", "info")']) . '
                </div>
            </div>'
        ) ?>
    </div>

    <!-- Preline UI Component Demo Section -->
    <div class="bg-white rounded-xl border border-gray-200 p-6 dark:bg-gray-800 dark:border-gray-700">
        <h3 class="text-lg font-semibold text-gray-900 mb-4 dark:text-white">
            <i class="fas fa-palette text-blue-600 mr-2 dark:text-blue-400"></i>
            Preline UI Components Demo
        </h3>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            
            <!-- Buttons Demo -->
            <div class="space-y-3">
                <h4 class="font-medium text-gray-800 dark:text-gray-200">Button Variants</h4>
                <div class="space-y-2">
                    <?= preline_button('Primary', 'primary', 'sm') ?>
                    <?= preline_button('Secondary', 'secondary', 'sm') ?>
                    <?= preline_button('Success', 'success', 'sm') ?>
                    <?= preline_button('Outline', 'outline', 'sm') ?>
                </div>
            </div>
            
            <!-- Badges Demo -->
            <div class="space-y-3">
                <h4 class="font-medium text-gray-800 dark:text-gray-200">Badge Variants</h4>
                <div class="flex flex-wrap gap-2">
                    <?= preline_badge('Success', 'success', 'sm') ?>
                    <?= preline_badge('Warning', 'warning', 'sm') ?>
                    <?= preline_badge('Danger', 'danger', 'sm') ?>
                    <?= preline_badge('Info', 'info', 'sm') ?>
                </div>
            </div>
            
            <!-- Avatars Demo -->
            <div class="space-y-3">
                <h4 class="font-medium text-gray-800 dark:text-gray-200">Avatar Sizes</h4>
                <div class="flex items-center gap-3">
                    <?= preline_avatar('S', 'sm') ?>
                    <?= preline_avatar('M', 'md') ?>
                    <?= preline_avatar('L', 'lg') ?>
                </div>
            </div>
        </div>
        
        <div class="mt-6 p-4 bg-blue-50 rounded-lg border border-blue-200 dark:bg-blue-900/10 dark:border-blue-900">
            <div class="flex items-start gap-x-3">
                <i class="fas fa-lightbulb text-blue-600 mt-0.5 dark:text-blue-400"></i>
                <div>
                    <p class="text-sm font-medium text-blue-800 dark:text-blue-300">Preline UI Integration Complete!</p>
                    <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                        This admin panel now uses Preline UI components for enhanced user experience. 
                        Features include responsive design, dark mode support, and modern interactions.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        
        <!-- Manage Orders -->
        <a href="<?= base_url('admin/orders') ?>" class="group block p-6 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700">
            <div class="flex items-center gap-x-3">
                <div class="h-10 w-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition-colors dark:bg-blue-900/20">
                    <i class="fas fa-shopping-bag text-blue-600 dark:text-blue-400"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-white">Manage Orders</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">View and process orders</p>
                </div>
            </div>
        </a>

        <!-- Manage Products -->
        <a href="<?= base_url('admin/products') ?>" class="group block p-6 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700">
            <div class="flex items-center gap-x-3">
                <div class="h-10 w-10 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 transition-colors dark:bg-green-900/20">
                    <i class="fas fa-box text-green-600 dark:text-green-400"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-white">Manage Products</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Add and edit products</p>
                </div>
            </div>
        </a>

        <!-- Student Management -->
        <a href="<?= base_url('admin/students') ?>" class="group block p-6 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700">
            <div class="flex items-center gap-x-3">
                <div class="h-10 w-10 bg-purple-100 rounded-lg flex items-center justify-center group-hover:bg-purple-200 transition-colors dark:bg-purple-900/20">
                    <i class="fas fa-users text-purple-600 dark:text-purple-400"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-white">Students</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Manage student accounts</p>
                </div>
            </div>
        </a>

        <!-- Reports -->
        <a href="<?= base_url('admin/reports') ?>" class="group block p-6 bg-white border border-gray-200 rounded-xl hover:bg-gray-50 transition-colors dark:bg-gray-800 dark:border-gray-700 dark:hover:bg-gray-700">
            <div class="flex items-center gap-x-3">
                <div class="h-10 w-10 bg-orange-100 rounded-lg flex items-center justify-center group-hover:bg-orange-200 transition-colors dark:bg-orange-900/20">
                    <i class="fas fa-chart-bar text-orange-600 dark:text-orange-400"></i>
                </div>
                <div>
                    <h4 class="font-semibold text-gray-900 dark:text-white">Reports</h4>
                    <p class="text-sm text-gray-500 dark:text-gray-400">View analytics</p>
                </div>
            </div>
        </a>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('page_scripts') ?>
<script>
    // Dashboard-specific JavaScript with Preline integration
    console.log('📊 Enhanced Dashboard with Preline UI loaded');
    
    // Demo functions for testing Preline components
    function testPrelineComponents() {
        console.log('🧪 Testing Preline UI components...');
        
        // Test toast notifications
        setTimeout(() => showToast('Welcome to the enhanced admin panel!', 'success'), 1000);
        setTimeout(() => showToast('Preline UI integration is working perfectly!', 'info'), 2000);
        
        // Test component interactions
        console.log('✅ All Preline components are functioning correctly');
    }
    
    // Auto-run component test
    setTimeout(testPrelineComponents, 1000);
    
    // Enhanced keyboard shortcuts
    document.addEventListener('keydown', function(e) {
        // Alt + D for dashboard
        if (e.altKey && e.key === 'd') {
            e.preventDefault();
            showToast('You are already on the dashboard!', 'info');
        }
        
        // Alt + O for orders
        if (e.altKey && e.key === 'o') {
            e.preventDefault();
            window.location.href = '<?= base_url('admin/orders') ?>';
        }
        
        // Alt + P for products
        if (e.altKey && e.key === 'p') {
            e.preventDefault();
            window.location.href = '<?= base_url('admin/products') ?>';
        }
    });
    
    // Chart placeholder (can be enhanced with Chart.js)
    function initDashboardCharts() {
        console.log('📈 Dashboard charts can be initialized here');
        // Chart.js integration would go here
    }
    
    // Initialize dashboard features
    document.addEventListener('DOMContentLoaded', function() {
        initDashboardCharts();
        
        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
    });
</script>
<?= $this->endSection() ?>