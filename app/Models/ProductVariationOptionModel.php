<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductVariationOptionModel extends Model
{
    protected $table = 'product_variation_options';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'variation_id',
        'option_name',
        'price_adjustment',
        'cost_price',
        'selling_price',
        'stock_adjustment', 
        'sort_order',
        'is_active',
        'created_by',
        'updated_by'
    ];
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';

    protected $validationRules = [
        'variation_id' => 'required|integer',
        'option_name' => 'required|max_length[100]',
        'price_adjustment' => 'decimal',
        'stock_adjustment' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'in_list[0,1]'
    ];

    protected $validationMessages = [
        'variation_id' => [
            'required' => 'Variation ID is required',
            'integer' => 'Variation ID must be an integer'
        ],
        'option_name' => [
            'required' => 'Option name is required',
            'max_length' => 'Option name cannot exceed 100 characters'
        ]
    ];

    /**
     * Get options for a variation
     */
    public function getVariationOptions($variationId)
    {
        return $this->where('variation_id', $variationId)
                   ->where('is_active', 1)
                   ->orderBy('sort_order', 'ASC')
                   ->findAll();
    }

    /**
     * Get option with variation details
     */
    public function getOptionWithVariation($optionId)
    {
        return $this->select('product_variation_options.*, product_variations.variation_name, product_variations.product_id')
                   ->join('product_variations', 'product_variations.id = product_variation_options.variation_id')
                   ->where('product_variation_options.id', $optionId)
                   ->first();
    }
}