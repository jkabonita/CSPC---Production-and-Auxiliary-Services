<?php
/**
 * Preline UI Configuration for ProdAxSys Admin
 * 
 * This file contains all Preline UI component configurations, styles, and JavaScript setup
 * for consistent implementation across the admin panel.
 * 
 * @version 1.0.0
 * @author ProdAxSys Development Team
 */

if (!defined('BASEPATH')) exit('No direct script access allowed');

/**
 * Preline UI CDN Links and Resources
 */
class PrelineConfig 
{
    /**
     * Preline UI CDN Configuration
     */
    public static function getCDNLinks()
    {
        return [
            'css' => 'https://preline.co/assets/css/main.min.css',
            'js' => 'https://preline.co/assets/js/hs-ui.bundle.js',
            'components' => [
                'navbar' => 'https://preline.co/assets/js/hs-navbar.js',
                'dropdown' => 'https://preline.co/assets/js/hs-dropdown.js',
                'modal' => 'https://preline.co/assets/js/hs-modal.js',
                'collapse' => 'https://preline.co/assets/js/hs-collapse.js',
                'accordion' => 'https://preline.co/assets/js/hs-accordion.js',
                'tooltip' => 'https://preline.co/assets/js/hs-tooltip.js',
                'overlay' => 'https://preline.co/assets/js/hs-overlay.js'
            ]
        ];
    }

    /**
     * Preline UI Color Scheme Configuration
     */
    public static function getColorScheme()
    {
        return [
            'primary' => '#3b82f6',
            'secondary' => '#6b7280',
            'success' => '#10b981',
            'warning' => '#f59e0b',
            'danger' => '#ef4444',
            'info' => '#06b6d4',
            'light' => '#f8fafc',
            'dark' => '#1e293b',
            'gray' => [
                50 => '#f9fafb',
                100 => '#f3f4f6',
                200 => '#e5e7eb',
                300 => '#d1d5db',
                400 => '#9ca3af',
                500 => '#6b7280',
                600 => '#4b5563',
                700 => '#374151',
                800 => '#1f2937',
                900 => '#111827'
            ]
        ];
    }

    /**
     * Navigation Component Configuration
     */
    public static function getNavbarConfig()
    {
        return [
            'classes' => [
                'container' => 'sticky top-0 z-40 bg-white border-b border-gray-200 shadow-sm dark:bg-gray-800 dark:border-gray-700',
                'wrapper' => 'max-w-[85rem] w-full mx-auto px-4 sm:px-6 lg:px-8',
                'content' => 'flex h-16 items-center justify-between',
                'brand' => 'flex items-center space-x-3',
                'logo' => 'flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-blue-700 shadow-lg',
                'nav_links' => 'hidden lg:ml-8 lg:flex lg:space-x-1',
                'nav_link' => 'relative flex items-center px-4 py-2 text-sm font-medium text-gray-600 hover:text-blue-600 rounded-lg transition-all duration-200 dark:text-gray-300 dark:hover:text-blue-400',
                'nav_link_active' => 'text-blue-600 bg-blue-50 dark:text-blue-400 dark:bg-blue-900/20',
                'actions' => 'flex items-center space-x-3'
            ],
            'mobile_toggle' => [
                'classes' => 'lg:hidden relative size-9 flex justify-center items-center gap-x-2 rounded-lg border border-gray-200 bg-white text-gray-800 shadow-sm hover:bg-gray-50 focus:outline-none focus:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-white dark:hover:bg-gray-700 dark:focus:bg-gray-700',
                'data_attrs' => 'data-hs-collapse="#navbar-collapse" aria-controls="navbar-collapse" aria-label="Toggle navigation"'
            ]
        ];
    }

    /**
     * Button Component Configuration
     */
    public static function getButtonConfig()
    {
        return [
            'base' => 'inline-flex items-center justify-center gap-x-2 rounded-lg font-medium transition-all duration-200 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:pointer-events-none',
            'sizes' => [
                'sm' => 'px-3 py-2 text-sm',
                'md' => 'px-4 py-2 text-sm',
                'lg' => 'px-5 py-3 text-base',
                'xl' => 'px-6 py-4 text-base'
            ],
            'variants' => [
                'primary' => 'bg-blue-600 text-white hover:bg-blue-700 focus:ring-blue-500 dark:focus:ring-offset-gray-800',
                'secondary' => 'bg-gray-600 text-white hover:bg-gray-700 focus:ring-gray-500 dark:focus:ring-offset-gray-800',
                'success' => 'bg-green-600 text-white hover:bg-green-700 focus:ring-green-500 dark:focus:ring-offset-gray-800',
                'warning' => 'bg-yellow-600 text-white hover:bg-yellow-700 focus:ring-yellow-500 dark:focus:ring-offset-gray-800',
                'danger' => 'bg-red-600 text-white hover:bg-red-700 focus:ring-red-500 dark:focus:ring-offset-gray-800',
                'outline' => 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50 focus:ring-blue-500 dark:bg-gray-800 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700',
                'ghost' => 'text-gray-600 hover:text-gray-900 hover:bg-gray-100 focus:ring-blue-500 dark:text-gray-400 dark:hover:text-white dark:hover:bg-gray-700'
            ]
        ];
    }

    /**
     * Dropdown Component Configuration
     */
    public static function getDropdownConfig()
    {
        return [
            'trigger' => [
                'classes' => 'hs-dropdown-toggle inline-flex items-center gap-x-2 text-sm font-medium rounded-lg border border-transparent text-gray-600 hover:text-blue-600 focus:outline-none focus:text-blue-600 dark:text-gray-400 dark:hover:text-blue-500 dark:focus:text-blue-500',
                'data_attrs' => 'aria-haspopup="menu" aria-expanded="false"'
            ],
            'menu' => [
                'classes' => 'hs-dropdown-menu transition-[opacity,margin] duration-200 hs-dropdown-open:opacity-100 opacity-0 min-w-48 bg-white shadow-md rounded-lg p-1 space-y-0.5 dark:bg-gray-800 dark:border dark:border-gray-700 dark:divide-gray-700',
                'position' => 'absolute top-full right-0 z-10'
            ],
            'item' => [
                'classes' => 'flex items-center gap-x-3.5 py-2 px-3 rounded-lg text-sm text-gray-800 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-300 dark:focus:bg-gray-700'
            ]
        ];
    }

    /**
     * Modal Component Configuration
     */
    public static function getModalConfig()
    {
        return [
            'overlay' => [
                'classes' => 'hs-overlay fixed inset-0 z-[60] overflow-x-hidden overflow-y-auto bg-gray-900/80 backdrop-blur-sm',
                'data_attrs' => 'role="dialog" tabindex="-1"'
            ],
            'container' => [
                'classes' => 'hs-overlay-open:mt-7 hs-overlay-open:opacity-100 hs-overlay-open:duration-500 mt-0 opacity-0 ease-out transition-all sm:max-w-lg sm:w-full m-3 sm:mx-auto'
            ],
            'content' => [
                'classes' => 'flex flex-col bg-white border border-gray-200 shadow-xl rounded-xl pointer-events-auto dark:bg-gray-800 dark:border-gray-700'
            ],
            'header' => [
                'classes' => 'flex justify-between items-center py-4 px-4 border-b border-gray-200 dark:border-gray-700'
            ],
            'body' => [
                'classes' => 'p-4 overflow-y-auto'
            ],
            'footer' => [
                'classes' => 'flex justify-end items-center gap-x-2 py-3 px-4 border-t border-gray-200 dark:border-gray-700'
            ]
        ];
    }

    /**
     * Card Component Configuration
     */
    public static function getCardConfig()
    {
        return [
            'base' => 'bg-white border border-gray-200 rounded-xl shadow-sm dark:bg-gray-800 dark:border-gray-700',
            'header' => 'py-3 px-4 border-b border-gray-200 dark:border-gray-700',
            'body' => 'p-4',
            'footer' => 'py-3 px-4 border-t border-gray-200 dark:border-gray-700',
            'variants' => [
                'default' => 'bg-white dark:bg-gray-800',
                'primary' => 'bg-blue-50 border-blue-200 dark:bg-blue-900/20 dark:border-blue-800',
                'success' => 'bg-green-50 border-green-200 dark:bg-green-900/20 dark:border-green-800',
                'warning' => 'bg-yellow-50 border-yellow-200 dark:bg-yellow-900/20 dark:border-yellow-800',
                'danger' => 'bg-red-50 border-red-200 dark:bg-red-900/20 dark:border-red-800'
            ]
        ];
    }

    /**
     * Form Component Configuration
     */
    public static function getFormConfig()
    {
        return [
            'input' => [
                'base' => 'py-3 px-4 block w-full border border-gray-200 rounded-lg text-sm focus:border-blue-500 focus:ring-blue-500 disabled:opacity-50 disabled:pointer-events-none dark:bg-gray-900 dark:border-gray-700 dark:text-gray-400 dark:focus:ring-gray-600',
                'error' => 'border-red-500 focus:border-red-500 focus:ring-red-500'
            ],
            'label' => 'block text-sm font-medium mb-2 dark:text-white',
            'error_message' => 'text-sm text-red-600 mt-2',
            'help_text' => 'text-sm text-gray-500 mt-1'
        ];
    }

    /**
     * Toast/Alert Component Configuration
     */
    public static function getAlertConfig()
    {
        return [
            'base' => 'rounded-xl border p-4',
            'variants' => [
                'success' => 'bg-green-50 border-green-200 text-green-800 dark:bg-green-800/10 dark:border-green-900 dark:text-green-500',
                'warning' => 'bg-yellow-50 border-yellow-200 text-yellow-800 dark:bg-yellow-800/10 dark:border-yellow-900 dark:text-yellow-500',
                'danger' => 'bg-red-50 border-red-200 text-red-800 dark:bg-red-800/10 dark:border-red-900 dark:text-red-500',
                'info' => 'bg-blue-50 border-blue-200 text-blue-800 dark:bg-blue-800/10 dark:border-blue-900 dark:text-blue-500'
            ],
            'dismissible' => 'relative pr-12',
            'dismiss_button' => 'absolute top-3 right-3 inline-flex bg-green-50 rounded-lg p-1.5 text-green-500 hover:bg-green-100 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-green-50 focus:ring-green-600'
        ];
    }

    /**
     * Badge Component Configuration
     */
    public static function getBadgeConfig()
    {
        return [
            'base' => 'inline-flex items-center gap-x-1.5 py-1.5 px-3 rounded-full text-xs font-medium',
            'variants' => [
                'primary' => 'bg-blue-100 text-blue-800 dark:bg-blue-800/30 dark:text-blue-500',
                'secondary' => 'bg-gray-100 text-gray-800 dark:bg-gray-800/30 dark:text-gray-500',
                'success' => 'bg-green-100 text-green-800 dark:bg-green-800/30 dark:text-green-500',
                'warning' => 'bg-yellow-100 text-yellow-800 dark:bg-yellow-800/30 dark:text-yellow-500',
                'danger' => 'bg-red-100 text-red-800 dark:bg-red-800/30 dark:text-red-500'
            ],
            'sizes' => [
                'sm' => 'py-0.5 px-2 text-xs',
                'md' => 'py-1 px-2.5 text-xs',
                'lg' => 'py-1.5 px-3 text-sm'
            ]
        ];
    }

    /**
     * Avatar Component Configuration
     */
    public static function getAvatarConfig()
    {
        return [
            'base' => 'inline-flex items-center justify-center rounded-full',
            'sizes' => [
                'xs' => 'h-6 w-6 text-xs',
                'sm' => 'h-8 w-8 text-sm',
                'md' => 'h-10 w-10 text-base',
                'lg' => 'h-12 w-12 text-lg',
                'xl' => 'h-16 w-16 text-xl'
            ],
            'variants' => [
                'image' => 'bg-gray-100 dark:bg-gray-600',
                'initials' => 'bg-gray-500 text-white font-medium',
                'icon' => 'bg-gray-100 text-gray-500 dark:bg-gray-600 dark:text-gray-400'
            ]
        ];
    }

    /**
     * Generate Component HTML Helper
     */
    public static function generateComponent($type, $props = [])
    {
        switch ($type) {
            case 'button':
                return self::generateButton($props);
            case 'card':
                return self::generateCard($props);
            case 'badge':
                return self::generateBadge($props);
            case 'avatar':
                return self::generateAvatar($props);
            default:
                return '';
        }
    }

    /**
     * Generate Button HTML
     */
    private static function generateButton($props)
    {
        $config = self::getButtonConfig();
        $size = $props['size'] ?? 'md';
        $variant = $props['variant'] ?? 'primary';
        $content = $props['content'] ?? 'Button';
        $icon = $props['icon'] ?? null;
        $attributes = $props['attributes'] ?? [];

        $classes = $config['base'] . ' ' . $config['sizes'][$size] . ' ' . $config['variants'][$variant];
        
        $attrs = [];
        foreach ($attributes as $key => $value) {
            $attrs[] = $key . '="' . htmlspecialchars($value) . '"';
        }

        $iconHtml = $icon ? '<i class="' . $icon . '"></i>' : '';
        
        return '<button class="' . $classes . '" ' . implode(' ', $attrs) . '>' . $iconHtml . $content . '</button>';
    }

    /**
     * Generate Card HTML
     */
    private static function generateCard($props)
    {
        $config = self::getCardConfig();
        $variant = $props['variant'] ?? 'default';
        $header = $props['header'] ?? null;
        $body = $props['body'] ?? '';
        $footer = $props['footer'] ?? null;

        $classes = $config['base'] . ' ' . ($config['variants'][$variant] ?? $config['variants']['default']);

        $html = '<div class="' . $classes . '">';
        
        if ($header) {
            $html .= '<div class="' . $config['header'] . '">' . $header . '</div>';
        }
        
        $html .= '<div class="' . $config['body'] . '">' . $body . '</div>';
        
        if ($footer) {
            $html .= '<div class="' . $config['footer'] . '">' . $footer . '</div>';
        }
        
        $html .= '</div>';

        return $html;
    }

    /**
     * Generate Badge HTML
     */
    private static function generateBadge($props)
    {
        $config = self::getBadgeConfig();
        $variant = $props['variant'] ?? 'primary';
        $size = $props['size'] ?? 'md';
        $content = $props['content'] ?? '';
        $icon = $props['icon'] ?? null;

        $classes = $config['base'] . ' ' . $config['variants'][$variant] . ' ' . $config['sizes'][$size];
        $iconHtml = $icon ? '<i class="' . $icon . '"></i>' : '';
        
        return '<span class="' . $classes . '">' . $iconHtml . $content . '</span>';
    }

    /**
     * Generate Avatar HTML
     */
    private static function generateAvatar($props)
    {
        $config = self::getAvatarConfig();
        $size = $props['size'] ?? 'md';
        $variant = $props['variant'] ?? 'initials';
        $content = $props['content'] ?? '';
        $src = $props['src'] ?? null;

        $classes = $config['base'] . ' ' . $config['sizes'][$size] . ' ' . $config['variants'][$variant];

        if ($src && $variant === 'image') {
            return '<img class="' . $classes . '" src="' . $src . '" alt="Avatar" />';
        } else {
            return '<div class="' . $classes . '">' . $content . '</div>';
        }
    }

    /**
     * Get JavaScript Initialization Code
     */
    public static function getJSInitialization()
    {
        return "
        // Preline UI Initialization
        window.HSStaticMethods.autoInit();
        
        // Custom Preline Configuration
        window.PrelineConfig = {
            theme: 'auto', // 'light', 'dark', 'auto'
            components: {
                dropdown: {
                    strategy: 'fixed',
                    flip: true,
                    preventOverflow: true
                },
                modal: {
                    backdrop: true,
                    keyboard: true,
                    focus: true
                },
                collapse: {
                    duration: 300
                }
            }
        };
        
        // Dark mode detection and handling
        if (window.PrelineConfig.theme === 'auto') {
            if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }
        
        // Listen for dark mode changes
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            if (window.PrelineConfig.theme === 'auto') {
                if (e.matches) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            }
        });
        
        console.log('✅ Preline UI initialized successfully');
        ";
    }

    /**
     * Generate CSS Custom Properties
     */
    public static function getCustomCSS()
    {
        $colors = self::getColorScheme();
        
        return "
        :root {
            --preline-primary: {$colors['primary']};
            --preline-secondary: {$colors['secondary']};
            --preline-success: {$colors['success']};
            --preline-warning: {$colors['warning']};
            --preline-danger: {$colors['danger']};
            --preline-info: {$colors['info']};
            --preline-light: {$colors['light']};
            --preline-dark: {$colors['dark']};
        }
        
        /* Preline Component Customizations */
        .hs-dropdown-toggle:after {
            content: '';
            width: 0;
            height: 0;
            border-left: 4px solid transparent;
            border-right: 4px solid transparent;
            border-top: 4px solid currentColor;
            margin-left: 6px;
            transition: transform 0.2s ease;
        }
        
        .hs-dropdown-open .hs-dropdown-toggle:after {
            transform: rotate(180deg);
        }
        
        .hs-overlay {
            backdrop-filter: blur(4px);
        }
        
        /* Custom animations for Preline components */
        @keyframes preline-fade-in {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes preline-slide-down {
            from { transform: translateY(-10px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        
        .hs-dropdown-menu {
            animation: preline-slide-down 0.2s ease-out;
        }
        
        .hs-overlay-open {
            animation: preline-fade-in 0.3s ease-out;
        }
        ";
    }
}

/**
 * Helper Functions for Preline UI Implementation
 */

/**
 * Generate Preline Button
 */
function preline_button($content, $variant = 'primary', $size = 'md', $attributes = []) {
    return PrelineConfig::generateComponent('button', [
        'content' => $content,
        'variant' => $variant,
        'size' => $size,
        'attributes' => $attributes
    ]);
}

/**
 * Generate Preline Card
 */
function preline_card($body, $header = null, $footer = null, $variant = 'default') {
    return PrelineConfig::generateComponent('card', [
        'body' => $body,
        'header' => $header,
        'footer' => $footer,
        'variant' => $variant
    ]);
}

/**
 * Generate Preline Badge
 */
function preline_badge($content, $variant = 'primary', $size = 'md', $icon = null) {
    return PrelineConfig::generateComponent('badge', [
        'content' => $content,
        'variant' => $variant,
        'size' => $size,
        'icon' => $icon
    ]);
}

/**
 * Generate Preline Avatar
 */
function preline_avatar($content = '', $size = 'md', $src = null) {
    return PrelineConfig::generateComponent('avatar', [
        'content' => $content,
        'size' => $size,
        'src' => $src,
        'variant' => $src ? 'image' : 'initials'
    ]);
}

/**
 * Include Preline UI Resources
 */
function include_preline_resources() {
    $cdn = PrelineConfig::getCDNLinks();
    
    echo "<!-- Preline UI CSS -->\n";
    echo '<link rel="stylesheet" href="' . $cdn['css'] . '">' . "\n";
    
    echo "<!-- Preline UI Core JS -->\n";
    echo '<script src="' . $cdn['js'] . '"></script>' . "\n";
    
    foreach ($cdn['components'] as $name => $url) {
        echo "<!-- Preline UI {$name} Component -->\n";
        echo '<script src="' . $url . '"></script>' . "\n";
    }
    
    echo "<!-- Preline UI Custom CSS -->\n";
    echo '<style>' . PrelineConfig::getCustomCSS() . '</style>' . "\n";
}

/**
 * Initialize Preline UI JavaScript
 */
function init_preline_js() {
    echo "<script>\n";
    echo "document.addEventListener('DOMContentLoaded', function() {\n";
    echo PrelineConfig::getJSInitialization();
    echo "\n});\n";
    echo "</script>\n";
}