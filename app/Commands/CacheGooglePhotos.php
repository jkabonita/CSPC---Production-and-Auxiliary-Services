<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use App\Services\PhotoCacheService;

class CacheGooglePhotos extends BaseCommand
{
    protected $group = 'Maintenance';
    protected $name = 'cache:google-photos';
    protected $description = 'Cache all Google profile photos locally to avoid API rate limits';
    protected $usage = 'cache:google-photos [options]';
    protected $arguments = [];
    protected $options = [
        '--force' => 'Force recache all photos, even if already cached',
        '--cleanup' => 'Also cleanup old unused photos after caching'
    ];

    public function run(array $params)
    {
        CLI::write('🔄 Starting Google Photos Caching Process...', 'yellow');
        CLI::write('This will help prevent 429 rate limit errors by serving photos locally.', 'light_gray');
        CLI::newLine();

        $photoCacheService = new PhotoCacheService();
        
        try {
            // Run the caching process
            $result = $photoCacheService->cacheAllGooglePhotos();
            
            if ($result['success']) {
                CLI::write("✅ Caching completed successfully!", 'green');
                CLI::write("📊 Statistics:", 'yellow');
                CLI::write("  • Total processed: " . $result['total_processed'], 'white');
                CLI::write("  • Successfully cached: " . $result['cached'], 'green');
                CLI::write("  • Errors: " . $result['errors'], $result['errors'] > 0 ? 'red' : 'white');
                
                if ($result['cached'] > 0) {
                    CLI::write("📸 " . $result['cached'] . " photos have been cached locally.", 'green');
                    CLI::write("🚀 This should resolve the 429 rate limit errors!", 'green');
                }
                
                // Cleanup old photos if requested
                if (CLI::getOption('cleanup')) {
                    CLI::newLine();
                    CLI::write('🧹 Cleaning up old photos...', 'yellow');
                    
                    $cleanupResult = $photoCacheService->cleanupOldPhotos();
                    if ($cleanupResult['success']) {
                        CLI::write("✅ Cleanup completed! Removed " . $cleanupResult['cleaned'] . " old photos.", 'green');
                    } else {
                        CLI::write("❌ Cleanup failed: " . $cleanupResult['message'], 'red');
                    }
                }
                
            } else {
                CLI::write("❌ Caching failed: " . $result['message'], 'red');
                return EXIT_ERROR;
            }
            
        } catch (\Exception $e) {
            CLI::write("💥 Error: " . $e->getMessage(), 'red');
            return EXIT_ERROR;
        }
        
        CLI::newLine();
        CLI::write('💡 Tip: Run this command periodically to keep photos cached and avoid rate limits.', 'light_gray');
        CLI::write('💡 You can also set up a cron job to run this automatically.', 'light_gray');
        
        return EXIT_SUCCESS;
    }
}