<?php

namespace Config;

use CodeIgniter\Config\BaseService;

/**
 * Services Configuration file.
 *
 * Services are simply other classes/libraries that the system uses
 * to do its job. This is used by CodeIgniter to allow the core of the
 * framework to be swapped out easily without affecting the usage within
 * the rest of your application.
 *
 * This file holds any application-specific services, or service overrides
 * that you might need. For more examples, see the core Services file at 
 * system/Config/Services.php.
 */
class Services extends BaseService
{
    public static function firebaseTokenVerifier(bool $getShared = true)
    {
        if ($getShared) return static::getSharedInstance('firebaseTokenVerifier');
        return new \App\Services\FirebaseTokenVerifier();
    }
    /**
     * SessionManager service - Singleton pattern to prevent session conflicts
     * 
     * This ensures all parts of the application use the same SessionManager instance,
     * preventing session conflicts that occur when multiple filters create separate instances.
     */
    public static function sessionManager(bool $getShared = true)
    {
        if ($getShared) {
            return static::getSharedInstance('sessionManager');
        }

        return new \App\Services\SessionManager();
    }
}
