<?php

namespace App\Helpers;

class AdminNavigation
{
    /**
     * Get menu items based on user role and permissions
     */
    public static function getMenuItems($userRole = 'admin')
    {
        $menuItems = [
            [
                'title' => 'Dashboard',
                'url' => 'admin/dashboard',
                'icon' => 'mdi-grid-large',
                'permission' => 'dashboard.view'
            ],
            [
                'title' => 'Inventory Management',
                'type' => 'category'
            ],
            [
                'title' => 'Products',
                'icon' => 'mdi-package-variant',
                'permission' => 'products.view',
                'children' => [
                    [
                        'title' => 'All Products',
                        'url' => 'admin/products',
                        'permission' => 'products.view'
                    ],
                    [
                        'title' => 'Add Product',
                        'url' => 'admin/products/create',
                        'permission' => 'products.create'
                    ],
                    [
                        'title' => 'Categories',
                        'url' => 'admin/categories',
                        'permission' => 'categories.view'
                    ],
                    [
                        'title' => 'Inventory',
                        'url' => 'admin/inventory',
                        'permission' => 'inventory.view'
                    ]
                ]
            ],
            [
                'title' => 'Orders',
                'icon' => 'mdi-cart',
                'permission' => 'orders.view',
                'children' => [
                    [
                        'title' => 'All Orders',
                        'url' => 'admin/orders',
                        'permission' => 'orders.view'
                    ],
                    [
                        'title' => 'Pending Orders',
                        'url' => 'admin/orders/pending',
                        'permission' => 'orders.view'
                    ],
                    [
                        'title' => 'Processing',
                        'url' => 'admin/orders/processing',
                        'permission' => 'orders.view'
                    ],
                    [
                        'title' => 'Completed',
                        'url' => 'admin/orders/completed',
                        'permission' => 'orders.view'
                    ]
                ]
            ],
            [
                'title' => 'QR System',
                'icon' => 'mdi-qrcode',
                'permission' => 'qr.view',
                'children' => [
                    [
                        'title' => 'QR Scanner',
                        'url' => 'admin/qr/scanner',
                        'permission' => 'qr.scan'
                    ],
                    [
                        'title' => 'QR Codes',
                        'url' => 'admin/qr/codes',
                        'permission' => 'qr.view'
                    ],
                    [
                        'title' => 'QR Dashboard',
                        'url' => 'admin/qr/dashboard',
                        'permission' => 'qr.dashboard'
                    ]
                ]
            ],
            [
                'title' => 'User Management',
                'type' => 'category'
            ],
            [
                'title' => 'Members',
                'url' => 'admin/students',
                'icon' => 'mdi-account-group',
                'permission' => 'students.view'
            ],
            [
                'title' => 'Cashiers',
                'url' => 'admin/cashiers',
                'icon' => 'mdi-account-cash',
                'permission' => 'cashiers.view'
            ],
            [
                'title' => 'Analytics',
                'type' => 'category'
            ],
            [
                'title' => 'Reports',
                'icon' => 'mdi-chart-line',
                'permission' => 'reports.view',
                'children' => [
                    [
                        'title' => 'Analytics',
                        'url' => 'admin/analytics',
                        'permission' => 'analytics.view'
                    ],
                    [
                        'title' => 'Sales Reports',
                        'url' => 'admin/reports/sales',
                        'permission' => 'reports.sales'
                    ],
                    [
                        'title' => 'Inventory Reports',
                        'url' => 'admin/reports/inventory',
                        'permission' => 'reports.inventory'
                    ],
                    [
                        'title' => 'Member Reports',
                        'url' => 'admin/reports/students',
                        'permission' => 'reports.students'
                    ]
                ]
            ],
            [
                'title' => 'System',
                'type' => 'category'
            ],
            [
                'title' => 'Settings',
                'icon' => 'mdi-settings',
                'permission' => 'settings.view',
                'children' => [
                    [
                        'title' => 'General',
                        'url' => 'admin/settings/general',
                        'permission' => 'settings.general'
                    ],
                    [
                        'title' => 'Notifications',
                        'url' => 'admin/settings/notifications',
                        'permission' => 'settings.notifications'
                    ],
                    [
                        'title' => 'Security',
                        'url' => 'admin/settings/security',
                        'permission' => 'settings.security'
                    ]
                ]
            ],
            [
                'title' => 'Activity Log',
                'url' => 'admin/activity',
                'icon' => 'mdi-history',
                'permission' => 'activity.view'
            ],
            [
                'title' => 'Help & Support',
                'url' => 'admin/help',
                'icon' => 'mdi-help-circle',
                'permission' => 'help.view'
            ]
        ];

        // Filter menu items based on permissions
        return self::filterMenuByPermissions($menuItems, $userRole);
    }

    /**
     * Filter menu items based on user permissions
     */
    private static function filterMenuByPermissions($menuItems, $userRole)
    {
        $filteredMenu = [];
        
        foreach ($menuItems as $item) {
            // Skip if user doesn't have permission
            if (isset($item['permission']) && !self::hasPermission($item['permission'], $userRole)) {
                continue;
            }
            
            // Filter children if they exist
            if (isset($item['children'])) {
                $filteredChildren = [];
                foreach ($item['children'] as $child) {
                    if (!isset($child['permission']) || self::hasPermission($child['permission'], $userRole)) {
                        $filteredChildren[] = $child;
                    }
                }
                
                // Only include parent if it has accessible children
                if (!empty($filteredChildren)) {
                    $item['children'] = $filteredChildren;
                    $filteredMenu[] = $item;
                }
            } else {
                $filteredMenu[] = $item;
            }
        }
        
        return $filteredMenu;
    }

    /**
     * Check if user has permission (simplified for now)
     */
    private static function hasPermission($permission, $userRole)
    {
        // For now, admin has all permissions
        // In a real application, this would check against a permissions system
        if ($userRole === 'admin') {
            return true;
        }
        
        // Define role-based permissions
        $rolePermissions = [
            'cashier' => [
                'dashboard.view',
                'orders.view',
                'orders.create',
                'orders.update',
                'qr.scan',
                'qr.view',
                'products.view',
                'students.view'
            ],
            'manager' => [
                'dashboard.view',
                'products.view',
                'products.create',
                'products.update',
                'categories.view',
                'inventory.view',
                'orders.view',
                'orders.update',
                'qr.view',
                'qr.scan',
                'qr.dashboard',
                'students.view',
                'reports.view',
                'analytics.view'
            ]
        ];
        
        return isset($rolePermissions[$userRole]) && in_array($permission, $rolePermissions[$userRole]);
    }

    /**
     * Check if current URL matches menu item
     */
    public static function isActiveUrl($menuUrl, $currentUrl = null)
    {
        if ($currentUrl === null) {
            $currentUrl = current_url();
        }
        
        $menuFullUrl = dynamic_site_url($menuUrl);
        
        // Exact match
        if ($currentUrl === $menuFullUrl) {
            return true;
        }
        
        // Check if current URL starts with menu URL (for sub-pages)
        if (strpos($currentUrl, $menuFullUrl) === 0) {
            return true;
        }
        
        return false;
    }

    /**
     * Generate breadcrumbs based on current URL
     */
    public static function generateBreadcrumbs($currentUrl = null)
    {
        if ($currentUrl === null) {
            $currentUrl = current_url();
        }
        
        $breadcrumbs = [
            [
                'title' => 'Home',
                'url' => dynamic_site_url('admin/dashboard')
            ]
        ];
        
        // Parse URL to generate breadcrumbs
        $urlParts = explode('/', str_replace(dynamic_site_url('admin/'), '', $currentUrl));
        $urlParts = array_filter($urlParts); // Remove empty parts
        
        $currentPath = 'admin';
        foreach ($urlParts as $index => $part) {
            $currentPath .= '/' . $part;
            
            // Skip numeric IDs in breadcrumbs
            if (is_numeric($part)) {
                continue;
            }
            
            $title = ucfirst(str_replace(['-', '_'], ' ', $part));
            
            // Custom titles for specific pages
            $customTitles = [
                'dashboard' => 'Dashboard',
                'products' => 'Products',
                'orders' => 'Orders',
                'students' => 'Members',
                'cashiers' => 'Cashiers',
                'categories' => 'Categories',
                'inventory' => 'Inventory',
                'analytics' => 'Analytics',
                'reports' => 'Reports',
                'settings' => 'Settings',
                'activity' => 'Activity Log',
                'help' => 'Help & Support',
                'qr' => 'QR System',
                'scanner' => 'QR Scanner',
                'codes' => 'QR Codes'
            ];
            
            if (isset($customTitles[$part])) {
                $title = $customTitles[$part];
            }
            
            $breadcrumb = [
                'title' => $title,
                'url' => dynamic_site_url($currentPath)
            ];
            
            // Mark last item as active
            if ($index === count($urlParts) - 1) {
                $breadcrumb['active'] = true;
                unset($breadcrumb['url']);
            }
            
            $breadcrumbs[] = $breadcrumb;
        }
        
        return $breadcrumbs;
    }

    /**
     * Get notification count for header
     */
    public static function getNotificationCount()
    {
        // This would typically query the database
        // For now, return a sample count
        return 3;
    }

    /**
     * Get message count for header
     */
    public static function getMessageCount()
    {
        // This would typically query the database
        // For now, return a sample count
        return 2;
    }

    /**
     * Get recent notifications for header dropdown
     */
    public static function getRecentNotifications($limit = 5)
    {
        // This would typically query the database
        // For now, return sample notifications
        return [
            [
                'title' => 'New Order Received',
                'icon' => 'mdi mdi-cart',
                'time_ago' => '2 minutes ago',
                'url' => dynamic_site_url('admin/orders')
            ],
            [
                'title' => 'Low Stock Alert',
                'icon' => 'mdi mdi-alert',
                'time_ago' => '15 minutes ago',
                'url' => dynamic_site_url('admin/inventory')
            ],
            [
                'title' => 'New Student Registration',
                'icon' => 'mdi mdi-account-plus',
                'time_ago' => '1 hour ago',
                'url' => dynamic_site_url('admin/students')
            ]
        ];
    }

    /**
     * Get recent messages for header dropdown
     */
    public static function getRecentMessages($limit = 3)
    {
        // This would typically query the database
        // For now, return sample messages
        return [
            [
                'sender' => 'John Doe',
                'preview' => 'Question about order status...',
                'avatar' => base_url('assets/admin/images/faces/face1.jpg'),
                'url' => dynamic_site_url('admin/messages/1')
            ],
            [
                'sender' => 'Jane Smith',
                'preview' => 'Product inquiry received...',
                'avatar' => base_url('assets/admin/images/faces/face2.jpg'),
                'url' => dynamic_site_url('admin/messages/2')
            ]
        ];
    }
}