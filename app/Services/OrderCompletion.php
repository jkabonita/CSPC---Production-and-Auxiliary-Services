<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use RuntimeException;

/** Save staff status changes and deduct inventory once, in the same transaction. */
class OrderCompletion
{
    public function __construct(private BaseConnection $db) {}

    public function save(int $orderId, array $changes): bool
    {
        if (!$this->db->transBegin()) throw new RuntimeException('Could not start order update.');
        try {
            $order = $this->db->table('orders')->where('id', $orderId)->get()->getRowArray();
            if (!$order) throw new RuntimeException('Order not found.');
            $status = $changes['status'] ?? $order['status'];
            if (!in_array($status, ['pending', 'confirmed', 'ready', 'awaiting_or', 'completed', 'cancelled'], true)) {
                throw new RuntimeException('Invalid order status.');
            }
            if ($order['status'] === 'completed' && $status !== 'completed') {
                throw new RuntimeException('A completed order cannot return to an earlier status.');
            }
            $changes['updated_at'] = date('Y-m-d H:i:s');
            $updated = $this->db->table('orders')->where('id', $orderId)->where('status', $order['status'])->update($changes);
            if (!$updated || ($status !== $order['status'] && $this->db->affectedRows() !== 1)) {
                throw new RuntimeException('The order changed. Reload it before trying again.');
            }
            if ($status === 'completed' && $order['status'] !== 'completed') {
                $items = $this->db->table('order_items')->where('order_id', $orderId)->get()->getResultArray();
                foreach ($items as $item) {
                    if (!empty($item['is_cancelled'])) continue;
                    $quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT);
                    if (!$quantity || $quantity < 1) throw new RuntimeException('Invalid order quantity.');
                    $options = json_decode($item['selected_variations'] ?: '[]', true, 32, JSON_THROW_ON_ERROR) ?? [];
                    if (!is_array($options)) throw new RuntimeException('Invalid order options.');
                    if ($options === []) {
                        $this->deduct('products', 'stock', (int) $item['product_id'], $quantity);
                    } else {
                        $seen = [];
                        foreach ($options as $option) {
                            $id = filter_var($option['option_id'] ?? null, FILTER_VALIDATE_INT);
                            if (!$id || isset($seen[$id])) throw new RuntimeException('Invalid order options.');
                            $seen[$id] = true;
                            $belongs = $this->db->table('product_variation_options o')->join('product_variations v', 'v.id = o.variation_id')
                                ->where('o.id', $id)->where('v.product_id', $item['product_id'])->countAllResults();
                            if (!$belongs) throw new RuntimeException('An order option is no longer available.');
                            $this->deduct('product_variation_options', 'stock_adjustment', $id, $quantity);
                        }
                    }
                }
            }
            if (!$this->db->transStatus() || !$this->db->transCommit()) throw new RuntimeException('Could not save order update.');
            return true;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function deduct(string $table, string $field, int $id, int $quantity): void
    {
        $ok = $this->db->table($table)->where('id', $id)->where($field . ' >=', $quantity)
            ->set($field, $field . ' - ' . $quantity, false)->update();
        if (!$ok || $this->db->affectedRows() !== 1) {
            throw new RuntimeException('Insufficient stock to complete this order. Refresh its items.');
        }
    }
}
