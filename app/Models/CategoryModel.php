<?php

namespace App\Models;

use CodeIgniter\Model;

class CategoryModel extends Model
{
    protected $table = 'categories';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'name', 
        'description'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    /**
     * Get all categories
     */
    public function getAllCategories()
    {
        return $this->orderBy('name', 'ASC')
                   ->findAll();
    }

    /**
     * Get categories with product count
     */
    public function getCategoriesWithProductCount()
    {
        $builder = $this->db->table($this->table);
        $builder->select('categories.*, COUNT(products.id) as product_count');
        $builder->join('products', 'products.category_id = categories.id', 'left');
        $builder->groupBy('categories.id');
        $builder->orderBy('categories.name', 'ASC');
        
        return $builder->get()->getResultArray();
    }
}