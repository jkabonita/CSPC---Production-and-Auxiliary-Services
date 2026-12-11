<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;
use RuntimeException;

/** Resolve prices and stock from the catalog; browser prices and option labels are untrusted. */
class CheckoutItems
{
    public function __construct(private BaseConnection $db) {}

    public function resolve(array $items): array
    {
        if ($items === [] || count($items) > 100) throw new InvalidArgumentException('Choose between 1 and 100 items.');
        $resolved = [];
        $requested = [];
        foreach ($items as $item) {
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT);
            $productId = filter_var($item['product_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || !$quantity || $quantity < 1 || $quantity > 10000) {
                throw new InvalidArgumentException('Choose a valid product and positive whole quantity.');
            }
            $query = $this->db->table('products')->where('id', $productId)->get();
            $product = $query ? $query->getRowArray() : null;
            if (!$product) throw new InvalidArgumentException('A selected product is no longer available.');
            $variations = $item['selected_variations'] ?? $item['variations'] ?? [];
            if (is_string($variations)) $variations = json_decode($variations, true, 32, JSON_THROW_ON_ERROR);
            if ($variations === null) $variations = [];
            if (!is_array($variations) || count($variations) > 20) throw new InvalidArgumentException('Invalid product options.');
            $price = (float) $product['price'];
            $priceSet = false;
            $safeOptions = [];
            $seen = [];
            if ($variations === []) {
                $this->requireStock($requested, 'product:' . $productId, $quantity, (int) $product['stock']);
            }
            foreach ($variations as $variation) {
                $optionId = is_array($variation) ? filter_var($variation['option_id'] ?? null, FILTER_VALIDATE_INT) : false;
                if (!$optionId) throw new InvalidArgumentException('Choose valid product options.');
                $query = $this->db->table('product_variation_options o')
                    ->select('o.*, v.product_id, v.variation_name')->join('product_variations v', 'v.id = o.variation_id')
                    ->where('o.id', $optionId)->where('v.product_id', $productId)->where('o.is_active', 1)->get();
                $option = $query ? $query->getRowArray() : null;
                if (!$option || isset($seen[$option['variation_id']])) throw new InvalidArgumentException('A selected option is no longer available for this product.');
                $seen[$option['variation_id']] = true;
                $this->requireStock($requested, 'option:' . $optionId, $quantity, (int) $option['stock_adjustment']);
                if (!$priceSet && (float) $option['price_adjustment'] > 0) {
                    $price = (float) $option['price_adjustment'];
                    $priceSet = true;
                }
                $safeOptions[] = [
                    'variation_id' => $option['variation_id'], 'variation_name' => $option['variation_name'],
                    'option_id' => $optionId, 'option_name' => $option['option_name'],
                ];
            }
            $required = $this->db->table('product_variations')->where('product_id', $productId)->where('is_required', 1)->get();
            if (!$required) throw new RuntimeException('Could not validate required product options.');
            foreach ($required->getResultArray() as $variation) {
                if (!isset($seen[$variation['id']])) throw new InvalidArgumentException('Choose all required product options.');
            }
            if (!is_finite($price) || $price < 0) throw new RuntimeException('Invalid catalog price.');
            $resolved[] = [
                'product_id' => $productId, 'product_name' => $product['name'], 'quantity' => $quantity,
                'price' => $price, 'subtotal' => round($price * $quantity, 2),
                'selected_variations' => $safeOptions === [] ? null : json_encode($safeOptions),
                'variation_price_adjustment' => $price,
            ];
        }
        return $resolved;
    }

    private function requireStock(array &$requested, string $key, int $quantity, int $available): void
    {
        $requested[$key] = ($requested[$key] ?? 0) + $quantity;
        if ($requested[$key] > $available) throw new InvalidArgumentException('Insufficient stock for the selected quantity. Refresh your cart.');
    }
}
