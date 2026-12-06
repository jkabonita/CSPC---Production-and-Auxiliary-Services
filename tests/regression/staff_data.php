<?php
// Uses the existing local database configuration. Reads only; prints aggregate counts.
if (PHP_SAPI !== 'cli' || !in_array('--database', $argv, true)) exit("Run php tests/regression/staff_data.php --database against your local database.\n");
define('ENVIRONMENT','development');define('FCPATH',getcwd().'/public/');require 'app/Config/Paths.php';$p=new \Config\Paths();require $p->systemDirectory.'/Boot.php';\CodeIgniter\Boot::bootConsole($p);
$controller=new \App\Controllers\Cashier\Dashboard();
foreach(['getAllTransactionStats','getAllProductTransactions','getAllVehiclePasses','getPendingOrders','getPendingVehiclePasses','getPurchaseHistory','getOrdersByPaymentStatus'] as $name){$method=new ReflectionMethod($controller,$name);$result=$method->invoke($controller);echo $name.': '.(is_array($result)?count($result):'invalid').' entries'.PHP_EOL;}
