<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migration: Fix AUTO_INCREMENT for all tables
 * 
 * This migration ensures all primary key `id` columns have AUTO_INCREMENT set.
 * Without AUTO_INCREMENT, new records would default to id=0, causing authentication
 * and data integrity issues.
 * 
 * Created: 2025-12-14
 */
class FixAutoIncrementAllTables extends Migration
{
    /**
     * Tables that need AUTO_INCREMENT fix on their `id` column
     */
    protected $tables = [
        'admins',
        'cashiers',
        'categories',
        'notifications',
        'orders',
        'order_items',
        'password_resets',
        'password_reset_tokens',
        'pre_orders',
        'products',
        'product_variations',
        'product_variation_options',
        'shopping_cart',
        'stock_changes',
        'stock_change_notifications',
        'students_auth',
        'student_activities',
        'student_messages',
        'student_profiles',
        'user_verification_codes',
        'vehicle_passes',
        'vehicle_pass_sticker_history',
    ];

    public function up()
    {
        foreach ($this->tables as $table) {
            // Check if table exists before modifying
            if ($this->db->tableExists($table)) {
                // Check if id column exists and modify it
                if ($this->db->fieldExists('id', $table)) {
                    $this->forge->modifyColumn($table, [
                        'id' => [
                            'type' => 'INT',
                            'constraint' => 11,
                            'unsigned' => false,
                            'auto_increment' => true,
                            'null' => false,
                        ],
                    ]);
                    
                    // Ensure primary key is set
                    try {
                        $this->forge->addPrimaryKey('id');
                        $this->forge->processIndexes($table);
                    } catch (\Exception $e) {
                        // Primary key might already exist, that's OK
                        log_message('debug', "Primary key already exists for {$table}: " . $e->getMessage());
                    }
                    
                    log_message('info', "Fixed AUTO_INCREMENT for table: {$table}");
                }
            }
        }
    }

    public function down()
    {
        // Reverting AUTO_INCREMENT is not recommended as it will break the application
        // This is intentionally left empty
        log_message('warning', 'Reverting AUTO_INCREMENT is not supported - this could break the application');
    }
}
