<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductVariationModel extends Model
{
    protected $table = 'product_variations';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'product_id',
        'variation_name', 
        'is_required',
        'sort_order',
        'created_by',
        'updated_by'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'product_id' => 'required|integer',
        'variation_name' => 'required|max_length[100]',
        'is_required' => 'in_list[0,1]',
        'sort_order' => 'integer'
    ];

    protected $validationMessages = [
        'product_id' => [
            'required' => 'Product ID is required',
            'integer' => 'Product ID must be an integer'
        ],
        'variation_name' => [
            'required' => 'Variation name is required',
            'max_length' => 'Variation name cannot exceed 100 characters'
        ]
    ];

    /**
     * Get variations for a product with their options
     */
    public function getProductVariationsWithOptions($productId)
    {
        $variations = $this->where('product_id', $productId)
                          ->orderBy('sort_order', 'ASC')
                          ->findAll();

        foreach ($variations as &$variation) {
            $optionModel = new ProductVariationOptionModel();
            $variation['options'] = $optionModel->where('variation_id', $variation['id'])
                                              ->where('is_active', 1)
                                              ->orderBy('sort_order', 'ASC')
                                              ->findAll();
        }

        return $variations;
    }

    /**
     * Delete variation and its options
     */
    public function deleteVariationWithOptions($variationId)
    {
        $db = \Config\Database::connect();
        $db->transStart();

        // Delete options first
        $optionModel = new ProductVariationOptionModel();
        $optionModel->where('variation_id', $variationId)->delete();

        // Delete variation
        $this->delete($variationId);

        $db->transComplete();

        return $db->transStatus();
    }
}