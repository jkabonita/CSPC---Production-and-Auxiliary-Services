<?php
/** Isolated staff UI fixture. Synthetic records; application controllers and writes are unavailable.
 * php -S 127.0.0.1:8101 -t public tests/regression/staff_preview.php
 * ?page=cashier|pending|history|payments|gsu|applications|approved|details|statistics|receipt|login
 * &state=empty|populated|escaping &access=partial
 */
if (PHP_SAPI !== 'cli-server' && !(PHP_SAPI === 'cli' && defined('STAFF_VIEW_REGRESSION'))) exit('Development fixture only.');
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/(assets|images|js|css)/#', $path) || $path === '/favicon.ico') return false;
if ($path !== '/' || $_SERVER['REQUEST_METHOD'] !== 'GET') { http_response_code(404); exit('Application requests disabled in view fixture.'); }
$root = dirname(__DIR__, 2);
define('ENVIRONMENT', 'testing');
define('FCPATH', $root . '/public/');
require $root . '/app/Config/Paths.php';
$paths = new \Config\Paths();
require $paths->systemDirectory . '/Boot.php';
class StaffPreviewBoot extends \CodeIgniter\Boot
{
    public static function initialize(\Config\Paths $paths): void
    {
        static::definePathConstants($paths);
        static::bootTest($paths);
    }
}
StaffPreviewBoot::initialize($paths);
config('App')->baseURL = 'http://127.0.0.1:8101/';
// Deterministic CSRF fields for rendering only; no real session is created.
\Config\Services::injectMock('security', new class {
    public function getHash(): string { return 'preview-only-token'; }
    public function getTokenName(): string { return 'csrf_preview'; }
    public function getHeaderName(): string { return 'X-CSRF-TOKEN'; }
});
// Supply view data in memory. Do not create authenticated cookies or DB sessions.
\Config\Services::injectMock('session', new class {
    private array $data = [];
    public function set(array|string $key, mixed $value = null): void
    {
        $this->data = array_merge($this->data, is_array($key) ? $key : [$key => $value]);
    }
    public function get(?string $key = null): mixed { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    public function has(string $key): bool { return isset($this->data[$key]); }
    public function getFlashdata(?string $key = null): mixed { return null; }
});

helper('dynamic_url');
$empty = ($_GET['state'] ?? '') === 'empty';
$name = ($_GET['state'] ?? '') === 'escaping' ? '<img src=x onerror=alert(1)> Staff' : 'Alex Rivera';
$pass = ['id'=>900001,'student_id'=>900001,'application_number'=>'VP-DEMO-001','student_name'=>$name,'name'=>$name,'applicant_name'=>$name,'email'=>'alex@example.test','student_email'=>'alex@example.test','student_id_number'=>'DEMO-001','cspc_id'=>'DEMO-001','phone'=>'','college'=>'Engineering','program'=>'BS Computer Engineering','applicant_type'=>'student','status'=>'approved','approval_stage'=>'sticker_assigned','vehicle_type'=>'motorcycle','plate_number'=>'DEMO 123','vehicle_make'=>'Honda','vehicle_model'=>'Click','vehicle_color'=>'Blue','vehicle_year'=>'2025','price'=>150,'sticker_number'=>'DEMO-S001','sticker_assigned_at'=>'2026-12-06 09:00:00','sticker_valid_until'=>'2028-12-06','sticker_notes'=>'','created_at'=>'2026-12-06 09:00:00','approved_at'=>'2026-12-06 10:00:00','reviewed_at'=>null,'or_number'=>null,'remarks'=>'','requires_resubmission'=>0,'applicant_dob'=>null,'id_expiry'=>null,'or_document'=>null,'cr_document'=>null,'id_document'=>null,'student_id_scan'=>null,'license_number'=>'DEMO-001'];
$pass += array_fill_keys(['address', 'edit_consent_reason', 'edit_consent_requested_at', 'edit_consent_status', 'payment_completed_at', 'reupload_reason', 'reupload_required_documents', 'sticker_placement_proof', 'sticker_placement_verified', 'sticker_placement_verified_at'], null);
$order=['id'=>900002,'order_number'=>'PAXS-DEMO-001','student_name'=>$name,'cspc_id'=>'DEMO-001','student_email'=>'alex@example.test','total_amount'=>450,'status'=>'ready','or_number'=>null,'qr_scanned'=>1,'payment_method'=>'Cash','created_at'=>'2026-12-06 09:00:00','products'=>'2 × Campus notebook','product_summary'=>'2 × Campus notebook (₱225 each)'];
$statistics=['total_applications'=>$empty?0:14,'total'=>$empty?0:14,'pending'=>$empty?0:4,'under_review'=>$empty?0:2,'approved'=>$empty?0:6,'rejected'=>$empty?0:1,'cancelled'=>0,'expired'=>$empty?0:1,'active'=>13,'approval_rate'=>46];
$rows=$empty?[]:[$pass];
$pending=array_replace($pass,['status'=>'pending','sticker_number'=>null,'approval_stage'=>'pending']);
$data=['title'=>'Staff workspace','cashier'=>['name'=>$name],'gsu_admin'=>['name'=>$name,'full_name'=>$name],'access_level'=>($_GET['access'] ?? 'full'),'vehiclePassStats'=>$statistics,'statistics'=>$statistics,'applications'=>$rows,'application'=>$pass,'recentApplications'=>$rows,'pendingApprovals'=>$empty?[]:[$pending],'monthlyApplications'=>$empty?[]:[['year'=>2026,'month'=>10,'count'=>3],['year'=>2026,'month'=>11,'count'=>5],['year'=>2026,'month'=>12,'count'=>6]],'typeStats'=>['student'=>$empty?0:10,'employee'=>$empty?0:3,'non_cspcean'=>$empty?0:1],'monthlyStats'=>$empty?array_fill(0,12,0):[0,0,0,0,0,0,0,0,0,3,5,6],'currentFilters'=>['status'=>'all','applicant_type'=>'','search'=>''],'currentType'=>$_GET['type']??'all','currentStatus'=>'all','currentDate'=>'','currentSearch'=>'','is_partial_access'=>($_GET['access']??'')==='partial','transactions'=>$empty?[]:[$order],'vehiclePasses'=>$rows,'pending_orders'=>$empty?[]:[$order],'pending_vehicle_passes'=>$rows,'orders'=>$empty?[]:[$order],'stats'=>['total_transactions'=>14,'today_transactions'=>2,'completed_revenue'=>4300,'pending_transactions'=>3],'order'=>$order,'orderItems'=>[['product_name'=>'Campus notebook','product_description'=>'Demo item','quantity'=>2,'price'=>225]],'studentInfo'=>['name'=>$name,'student_id_number'=>'DEMO-001','auth_email'=>'alex@example.test'],'active_sessions'=>[],'has_active_session'=>false,'submissionHistory'=>[],'statusHistory'=>[],'reviewedBy'=>null,'approvedBy'=>null];
if(($_GET['state']??'')==='sessions') $data['active_sessions']=[['type'=>'cashier','name'=>'Demo cashier'],['type'=>'gsu_admin','name'=>'Demo GSU staff']];
if (($_GET['state'] ?? '') === 'documents') {
    $data['application'] = array_replace($pass, ['or_document' => 'fixture.pdf', 'cr_document' => 'fixture.png', 'id_document' => 'lost.png']);
    $data['documentAvailability'] = ['or_document' => true, 'cr_document' => true, 'id_document' => false, 'student_id_scan' => false];
}
$page=$_GET['page']??'cashier';
$views=['cashier'=>'cashier/dashboard/index','pending'=>'cashier/pending_payments/index','history'=>'cashier/purchase_history/index','payments'=>'cashier/payment_status/index','gsu'=>'gsu_admin/dashboard/index','applications'=>'gsu_admin/vehicle_pass/index','approved'=>'gsu_admin/vehicle_pass/approved','details'=>'gsu_admin/vehicle_pass/view','statistics'=>'gsu_admin/vehicle_pass/statistics','receipt'=>'cashier/receipt/print_receipt','login'=>'auth/unified_login'];
if(!isset($views[$page])) { http_response_code(404);exit; }
if($page==='applications') $data['applications']=$empty?[]:[$pending,$pass];
try { $html=view($views[$page],$data); if(isset($_GET['mock'])) $html=substr_replace($html, '<script>'.file_get_contents(__DIR__.'/staff_portal_mock.js').'</script>', strpos($html,'<head>')+6, 0); echo $html; } catch (\Throwable $e) { while(ob_get_level()) ob_end_clean(); http_response_code(500); echo $e->getMessage().' at '.$e->getFile().':'.$e->getLine(); }
