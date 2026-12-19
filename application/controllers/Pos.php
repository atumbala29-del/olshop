<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pos extends CI_Controller {
    private $actor;
    private $token;
    private $preferences;

    public function __construct() {
        parent::__construct();
        $this->load->helper('url');
        $this->output->set_header('Cache-Control: no-store')->set_header('X-Content-Type-Options: nosniff')
            ->set_header('Content-Security-Policy: default-src \'self\'; script-src \'self\'; style-src \'self\' https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css; font-src \'self\' https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/webfonts/; img-src \'self\' data:; form-action \'self\'; frame-ancestors \'none\'; base-uri \'none\'');
        try { $this->load->model('Pos_model', 'pos'); }
        catch (Throwable $e) {
            if (is_cli()) { fwrite(STDERR, "Konfigurasi MySQL tidak tersedia atau koneksi gagal. Baca README.md.\n"); exit(1); }
            $this->output->set_status_header(503);
            $this->load->view('pos/setup');
            $this->output->_display(); exit;
        }
        if (is_cli()) return;
        $this->config->set_item('sess_cookie_name','olshop_session');
        $this->config->set_item('sess_regenerate_destroy',true);
        $this->config->set_item('cookie_secure',is_https());
        $this->config->set_item('cookie_path', $this->config->item('base_url'));
        $this->load->library('session');
        $this->token = $this->session->userdata('pos_csrf');
        if (!$this->token) {
            $this->token=bin2hex(random_bytes(32));
            $this->session->set_userdata('pos_csrf',$this->token);
        }
        $id=$this->session->userdata('pos_user');
        $this->actor=$id ? $this->pos->user($id) : null;
    }

    private function guard($admin=false) {
        if (!$this->actor) redirect('pos/login');
        if ($admin && $this->actor['role']!=='admin') show_error('Akses admin diperlukan.',403);
    }
    private function post() {
        if ($this->input->method()!=='post') show_error('Gunakan POST.',405);
        $token=$this->input->post('csrf');
        if (!is_string($token) || !$this->token || !hash_equals($this->token,$token)) show_error('Sesi formulir tidak valid. Muat ulang halaman.',403);
    }
    private function preferences() {
        if ($this->preferences===null) {
            $this->load->model('Store_model','shop');
            $this->preferences=$this->shop->preferences($this->pos->settings['store_name']);
        }
        return $this->preferences;
    }
    private function render($page,$data=[]) {
        $prefs=$this->preferences();
        $this->load->view('pos/shell',array_merge($data,[
            'page'=>$page,'actor'=>$this->actor,'csrf'=>$this->token,'store'=>$prefs['store_name'],'prefs'=>$prefs,
            'shift'=>$this->actor ? $this->pos->shift($this->actor['id']) : null,
            'notice'=>$this->session->flashdata('pos_notice'),
        ]));
    }
    private function action($back,$fn,$message='Perubahan disimpan.') {
        try { $back=$fn() ?: $back; $this->session->set_flashdata('pos_notice',['success',$message]); }
        catch (DomainException $e) { $this->session->set_flashdata('pos_notice',['error',$e->getMessage()]); }
        catch (PDOException $e) {
            $code=(int)($e->errorInfo[1]??0);
            log_message('error','POS database error; driver code='.$code);
            $this->session->set_flashdata('pos_notice',['error',in_array($code,[1205,1213],true) ? 'Database sedang sibuk. Ulangi dengan data yang sama.' : ($code===1062 ? 'Data sudah ada (periksa SKU, barcode, atau akun).' : 'Database gagal memproses permintaan. Periksa riwayat sebelum mengulang transaksi.')]);
        }
        redirect($back,'location',303);
    }
    public function login() {
        if ($this->actor) redirect($this->actor['role']==='admin'?'pos/dashboard':'pos');
        if ($this->input->method()==='post') {
            $this->post();
            $until=(int)$this->session->userdata('pos_login_next');
            $username=$this->input->post('username'); $password=$this->input->post('password');
            if ($until>time()) { $this->render('login',['error'=>'Tunggu beberapa detik sebelum mencoba lagi.']); return; }
            $u=is_string($username)&&is_string($password)&&strlen($username)<=240&&strlen($password)<=72 ? $this->pos->authenticate(trim($username),$password) : null;
            if ($u) {
                $this->session->sess_regenerate(true);
                $this->session->unset_userdata(['pos_login_next','pos_login_fail']);
                $this->session->set_userdata(['pos_user'=>$u['id'],'pos_csrf'=>bin2hex(random_bytes(32))]);
                redirect($u['role']==='admin'?'pos/dashboard':'pos','location',303);
            }
            $fail=min(10,1+(int)$this->session->userdata('pos_login_fail'));
            $this->session->set_userdata(['pos_login_fail'=>$fail,'pos_login_next'=>time()+min(30,$fail*2)]);
            $this->render('login',['error'=>'Username atau password salah.']); return;
        }
        $this->render('login');
    }
    public function logout() { $this->guard(); $this->post(); $this->session->sess_destroy(); redirect('pos/login','location',303); }
    public function dashboard() {
        $this->guard();
        $prefs=$this->preferences();
        $today=new DateTimeImmutable('today');
        $from=$today->format('Y-m-d H:i:s');
        $to=$today->modify('+1 day')->format('Y-m-d H:i:s');
        $data=$this->shop->overview($this->actor,$prefs['low_stock']);
        $data['stats']=$this->pos->stats($this->actor,$from,$to);
        $data['recent']=array_slice($this->pos->sales($this->actor,$from,$to),0,5);
        $this->render('dashboard',$data);
    }
    public function settings() {
        $this->guard(true);
        if ($this->input->method()==='get') { $this->render('settings'); return; }
        $this->post();
        $this->action('pos/settings',function() {
            if (!$this->preferences()['ready']) throw new DomainException('Tabel pengaturan belum tersedia.');
            $this->shop->savePreferences($this->input->post());
        },'Pengaturan toko disimpan.');
    }
    public function profile() {
        $this->guard();
        if ($this->input->method()==='get') { $this->render('profile'); return; }
        $this->post();
        $this->action('pos/profile',function() {
            $this->load->model('Store_model','shop');
            $this->shop->renameUser($this->actor['id'],$this->input->post('name'));
        },'Profil disimpan.');
    }
    public function index() {
        $this->guard();
        $this->render('cashier',['products'=>$this->pos->products(),'key'=>bin2hex(random_bytes(16))]);
    }
    public function checkout() {
        $this->guard(); $this->post();
        $this->action('pos',function() {
            $json=$this->input->post('cart');
            if (!is_string($json) || strlen($json)>20000) throw new DomainException('Keranjang tidak valid.');
            $id=$this->pos->checkout($this->actor['id'],$this->input->post('key'),json_decode($json,true,16),$this->input->post('discount'),$this->input->post('method'),$this->input->post('tendered'));
            return 'pos/receipt/'.$id;
        },'Transaksi tersimpan.');
    }
    public function products($id=null) {
        $this->guard(true);
        $selected=$id ? $this->pos->product((int)$id) : null;
        if ($id && !$selected) show_404();
        $this->render('products',['products'=>$this->pos->products(true),'selected'=>$selected]);
    }
    public function inventory() {
        $this->guard(true);
        $this->render('inventory',['products'=>$this->pos->products(true),'moves'=>$this->pos->movements()]);
    }
    public function save_product() {
        $this->guard(true); $this->post();
        $this->action('pos/products',function() { $this->pos->save_product($this->input->post()); });
    }
    public function adjust() {
        $this->guard(true); $this->post();
        $this->action('pos/inventory',function() { $this->pos->adjust($this->input->post('product'),$this->actor['id'],$this->input->post('delta'),$this->input->post('reason')); });
    }
    public function shifts() {
        $this->guard(); $s=$this->pos->shift($this->actor['id']);
        $this->render('shifts',['shifts'=>$this->pos->shifts($this->actor),'expected'=>$s ? $this->pos->expected($s) : null]);
    }
    public function open_shift() {
        $this->guard(); $this->post();
        $this->action('pos/shifts',function() { $this->pos->open_shift($this->actor['id'],$this->input->post('cash')); },'Shift dibuka.');
    }
    public function close_shift() {
        $this->guard(); $this->post();
        $this->action('pos/shifts',function() { $this->pos->close_shift($this->actor['id'],$this->input->post('cash')); },'Shift ditutup.');
    }
    private function dayRange() {
        $day=$this->input->get('day');
        if ($day===null || $day==='') $day=date('Y-m-d');
        if (!is_string($day) || !preg_match('/\A\d{4}-\d{2}-\d{2}\z/',$day)) show_error('Tanggal tidak valid.',400);
        $d=DateTimeImmutable::createFromFormat('!Y-m-d',$day);
        if (!$d || $d->format('Y-m-d')!==$day || $day<'2000-01-01' || $day>'2099-12-31') show_error('Tanggal tidak valid.',400);
        $from=$d->format('Y-m-d H:i:s'); $to=$d->modify('+1 day')->format('Y-m-d H:i:s');
        return [$day,$from,$to];
    }
    public function reports() {
        $this->guard();
        [$day,$from,$to]=$this->dayRange();
        $this->render('reports',['day'=>$day,'stats'=>$this->pos->stats($this->actor,$from,$to)]);
    }
    public function transactions() {
        $this->guard();
        [$day,$from,$to]=$this->dayRange();
        $raw=$this->input->get('invoice');
        $invoice=is_string($raw) ? trim($raw) : '';
        if (($raw!==null && !is_string($raw)) || ($invoice!=='' && !preg_match('/\A(?:INV-)?[0-9]{1,16}\z/i',$invoice))) show_error('Nomor struk tidak valid.',400);
        $sale=$invoice==='' ? null : $this->pos->receipt((int)preg_replace('/\AINV-/i','',$invoice),$this->actor);
        $this->render('transactions',['day'=>$day,'invoice'=>$invoice,'sales'=>$invoice==='' ? $this->pos->sales($this->actor,$from,$to) : ($sale ? [$sale] : [])]);
    }
    public function receipt($id=0) {
        $this->guard(); $sale=$this->pos->receipt((int)$id,$this->actor);
        if (!$sale) show_404();
        $this->render('receipt',['sale'=>$sale]);
    }
    public function refund($id=0) {
        $this->guard(true); $this->post();
        $id=(int)$id;
        $this->action('pos/receipt/'.$id,function() use ($id) { $this->pos->refund($id,$this->actor['id'],$this->input->post('reason')); },'Retur dicatat dan stok dikembalikan.');
    }
    public function useradd($username='',$role='') {
        if (!is_cli()) show_404();
        fwrite(STDOUT,"Nama tampilan: "); $name=rtrim((string)fgets(STDIN),"\r\n");
        fwrite(STDOUT,"Password (12–72 byte; input terlihat di terminal): "); $password=rtrim((string)fgets(STDIN),"\r\n");
        try { $this->pos->create_user($username,$name,$role,$password); fwrite(STDOUT,"Akun dibuat.\n"); }
        catch (DomainException $e) { fwrite(STDERR,$e->getMessage()."\n"); exit(1); }
        catch (PDOException $e) { fwrite(STDERR,"Gagal membuat akun. Periksa schema dan username.\n"); exit(1); }
    }
}
