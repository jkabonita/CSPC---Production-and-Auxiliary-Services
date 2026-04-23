<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\CategoryModel;

class Home extends BaseController
{
    public function index()
    {
        // Always redirect to student dashboard
        return redirect()->to('/student/dashboard');
    }
    
    /**
     * Handle /student route - redirect to student dashboard
     * This fixes the 404 error when accessing /student directly
     */
    public function getStudent()
    {
        log_message('info', 'Home::getStudent called - redirecting to student dashboard');
        return redirect()->to('/student/dashboard');
    }
}
