<?php

namespace Config;

/**
 * Optimization Configuration.
 *
 * NOTE: This class does not extend BaseConfig for performance reasons.
 *       So you cannot replace the property values with Environment Variables.
 */
class Optimize
{
    /**
     * --------------------------------------------------------------------------
     * Config Caching
     * --------------------------------------------------------------------------
     *
     * @see https://codeigniter.com/user_guide/concepts/factories.html#config-caching
     */
    public bool $configCacheEnabled = false;  // DISABLED - Required for dynamic base_url detection across different hosts

    /**
     * --------------------------------------------------------------------------
     * File Locator Caching
     * --------------------------------------------------------------------------
     *
     * @see https://codeigniter.com/user_guide/concepts/autoloader.html#file-locator-caching
     */
    // The locator cache stores absolute paths and breaks when this project is moved.
    // Keep discovery portable across local checkouts and deployments.
    public bool $locatorCacheEnabled = false;
}
