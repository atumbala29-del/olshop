<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pos_model extends CI_Model {
    private $pdo;
    public $settings;

    public function __construct() {
        parent::__construct();
        $this->settings = require APPPATH.'config/pos.example.php';
        date_default_timezone_set($this->settings['timezone']);
        require_once APPPATH.'libraries/Pos_connection.php';
        $this->pdo = Pos_connection::open();
        $this->run('SET time_zone = ?', [date('P')]);
    }

    private function run($sql, $args = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }
    private function one($sql, $args = []) { return $this->run($sql, $args)->fetch() ?: null; }
    private function all($sql, $args = []) { return $this->run($sql, $args)->fetchAll(); }
    private function atomic($fn) {
        $this->pdo->beginTransaction();
        try { $out = $fn(); $this->pdo->commit(); return $out; }
        catch (Throwable $e) { if ($this->pdo->inTransaction()) $this->pdo->rollBack(); throw $e; }
    }
    public static function number($v, $min = 0, $max = 1000000000) {
        if (!is_int($v) && !is_string($v)) throw new DomainException('Angka tidak valid.');
        $n = filter_var($v, FILTER_VALIDATE_INT, ['options'=>['min_range'=>$min,'max_range'=>$max]]);
        if ($n === false) throw new DomainException('Angka di luar batas yang diizinkan.');
        return $n;
    }
    public static function text($v, $max, $required = true) {
        if (!is_string($v)) throw new DomainException('Teks tidak valid.');
        $v = trim($v);
        if (($required && $v === '') || mb_strlen($v, 'UTF-8') > $max) throw new DomainException('Panjang teks tidak valid.');
        return $v;
    }
    public function user($id) { return $this->one('SELECT id,username,name,role FROM pos_users WHERE id=? AND active=1', [$id]); }
    public function authenticate($username, $password) {
        $u = $this->one('SELECT * FROM pos_users WHERE username=? AND active=1', [$username]);
        // Fixed dummy hash is not a login credential; equalize unknown-user password checks.
        $valid = password_verify($password, $u ? $u['password_hash'] : '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
        if (!$u || !$valid) return null;
        return $this->user($u['id']);
    }
    public function create_user($username, $name, $role, $password) {
        if (!in_array($role, ['admin','cashier'], true) || strlen($password)<4 || strlen($password)>8) throw new DomainException('Role atau panjang password tidak valid (4-8 karakter).');
        $this->run('INSERT INTO pos_users(username,name,role,password_hash) VALUES(?,?,?,?)', [self::text($username,60),self::text($name,100),$role,password_hash($password,PASSWORD_DEFAULT)]);
    }
    private function lock_user($id) {
        if (!$this->one('SELECT id FROM pos_users WHERE id=? AND active=1 FOR UPDATE', [$id])) throw new DomainException('Akun tidak aktif.');
    }
    public function shift($id) { return $this->one('SELECT * FROM pos_shifts WHERE open_user=?', [$id]); }
    private function locked_shift($id) {
        $this->lock_user($id);
        $s = $this->one('SELECT * FROM pos_shifts WHERE open_user=? FOR UPDATE', [$id]);
        if (!$s) throw new DomainException('Buka shift terlebih dahulu.');
        return $s;
    }
    public function open_shift($user, $cash) {
        $cash = self::number($cash);
        $this->atomic(function() use ($user,$cash) {
            $this->lock_user($user);
            if ($this->shift($user)) throw new DomainException('Shift sudah terbuka.');
            $this->run('INSERT INTO pos_shifts(user_id,opening_cash) VALUES(?,?)', [$user,$cash]);
        });
    }
    public function expected($shift) {
        $sales = $this->one("SELECT COALESCE(SUM(total),0) n FROM pos_sales WHERE shift_id=? AND method='cash'", [$shift['id']]);
        $refund = $this->one("SELECT COALESCE(SUM(s.total),0) n FROM pos_returns r JOIN pos_sales s ON s.id=r.sale_id WHERE r.shift_id=? AND s.method='cash'", [$shift['id']]);
        return (int)$shift['opening_cash'] + (int)$sales['n'] - (int)$refund['n'];
    }
    public function close_shift($user,$cash) {
        $cash = self::number($cash,0,1000000000000);
        $this->atomic(function() use ($user,$cash) {
            $s = $this->locked_shift($user);
            $this->run('UPDATE pos_shifts SET closed_at=NOW(),actual_cash=?,expected_cash=? WHERE id=?', [$cash,$this->expected($s),$s['id']]);
        });
    }
    public function shifts($user) {
        $where = $user['role']==='admin' ? '' : 'WHERE s.user_id=?';
        return $this->all('SELECT s.*,u.name cashier FROM pos_shifts s JOIN pos_users u ON u.id=s.user_id '.$where.' ORDER BY s.id DESC LIMIT 100', $where ? [$user['id']] : []);
    }
    public function products($all = false) { return $this->all('SELECT * FROM pos_products '.($all?'':'WHERE active=1').' ORDER BY category,name,id'); }
    public function product($id) { return $this->one('SELECT * FROM pos_products WHERE id=?', [$id]); }
    public function save_product($data) {
        $id=self::number($data['id']??0,0,PHP_INT_MAX);
        $values=[self::text($data['sku']??'',64), self::text($data['barcode']??'',64,false) ?: null,self::text($data['name']??'',150),self::text($data['category']??'',80),self::number($data['price']??'',1),self::number($data['active']??1,0,1)];
        if ($id) {
            if (!$this->product($id)) throw new DomainException('Produk tidak ditemukan.');
            $values[]=$id;
            $this->run('UPDATE pos_products SET sku=?,barcode=?,name=?,category=?,price=?,active=? WHERE id=?',$values);
        } else {
            $this->run('INSERT INTO pos_products(sku,barcode,name,category,price,active) VALUES(?,?,?,?,?,?)',$values);
        }
    }
    private function move($product,$user,$delta,$stock,$kind,$note,$sale=null) {
        $this->run('UPDATE pos_products SET stock=? WHERE id=?', [$stock,$product]);
        $this->run('INSERT INTO pos_stock_moves(product_id,user_id,sale_id,delta,stock_after,kind,note) VALUES(?,?,?,?,?,?,?)', [$product,$user,$sale,$delta,$stock,$kind,$note]);
    }
    public function adjust($product,$user,$delta,$reason) {
        $product=self::number($product,1,PHP_INT_MAX); $delta=self::number($delta,-1000000,1000000); $reason=self::text($reason,255);
        if (!$delta) throw new DomainException('Perubahan stok tidak boleh nol.');
        $this->atomic(function() use ($product,$user,$delta,$reason) {
            $p=$this->one('SELECT * FROM pos_products WHERE id=? FOR UPDATE',[$product]);
            if (!$p || ($stock=(int)$p['stock']+$delta)<0 || $stock>1000000000) throw new DomainException('Produk atau jumlah stok tidak valid.');
            $this->move($product,$user,$delta,$stock,'adjustment',$reason);
        });
    }
    public function movements() { return $this->all('SELECT m.*,p.name,u.name cashier FROM pos_stock_moves m JOIN pos_products p ON p.id=m.product_id JOIN pos_users u ON u.id=m.user_id ORDER BY m.id DESC LIMIT 100'); }
    public function checkout($user,$key,$cart,$discount,$method,$tendered) {
        if (!is_string($key) || !preg_match('/\A[a-f0-9]{32}\z/D',$key) || !is_array($cart) || !$cart || count($cart)>100) throw new DomainException('Keranjang tidak valid.');
        if (!in_array($method,['cash','qris','card','transfer'],true)) throw new DomainException('Metode pembayaran tidak valid.');
        $items=[];
        foreach ($cart as $item) {
            if (!is_array($item)) throw new DomainException('Item tidak valid.');
            $id=self::number($item['id']??null,1,PHP_INT_MAX); $qty=self::number($item['qty']??null,1,10000); $price=self::number($item['price']??null,1);
            if (isset($items[$id])) throw new DomainException('Item duplikat.');
            $items[$id]=['qty'=>$qty,'price'=>$price];
        }
        ksort($items,SORT_NUMERIC);
        $discount=self::number($discount,0,1000000000000); $tendered=self::number($tendered,0,1000000000000);
        $hash=hash('sha256',json_encode([$items,$discount,$method,$tendered]));
        return $this->atomic(function() use ($user,$key,$items,$discount,$method,$tendered,$hash) {
            $this->lock_user($user);
            $existing=$this->one('SELECT id,request_hash FROM pos_sales WHERE user_id=? AND request_key=? FOR UPDATE',[$user,$key]);
            if ($existing) {
                if (!hash_equals($existing['request_hash'],$hash)) throw new DomainException('Kode checkout telah dipakai untuk transaksi berbeda.');
                return $existing['id'];
            }
            $shift=$this->locked_shift($user); $subtotal=0; $rows=[];
            foreach ($items as $id=>$item) {
                $p=$this->one('SELECT * FROM pos_products WHERE id=? FOR UPDATE',[$id]);
                if (!$p || !$p['active'] || (int)$p['stock']<$item['qty']) throw new DomainException('Stok tidak cukup atau produk tidak aktif.');
                if ((int)$p['price']!==$item['price']) throw new DomainException('Harga berubah. Muat ulang katalog.');
                $subtotal+=(int)$p['price']*$item['qty']; $rows[]=[$p,$item['qty']];
            }
            if ($subtotal>1000000000000 || $discount>=$subtotal) throw new DomainException('Total atau diskon tidak valid.');
            $total=$subtotal-$discount;
            if ($tendered<$total || ($method!=='cash' && $tendered!==$total)) throw new DomainException('Nominal pembayaran tidak sesuai.');
            $this->run('INSERT INTO pos_sales(request_key,request_hash,shift_id,user_id,subtotal,discount,total,method,tendered,change_amount) VALUES(?,?,?,?,?,?,?,?,?,?)',[$key,$hash,$shift['id'],$user,$subtotal,$discount,$total,$method,$tendered,$tendered-$total]);
            $sale=$this->pdo->lastInsertId();
            foreach ($rows as [$p,$qty]) {
                $this->run('INSERT INTO pos_sale_items(sale_id,product_id,sku,name,qty,price,line_total) VALUES(?,?,?,?,?,?,?)',[$sale,$p['id'],$p['sku'],$p['name'],$qty,$p['price'],$qty*(int)$p['price']]);
                $this->move($p['id'],$user,-$qty,(int)$p['stock']-$qty,'sale','Penjualan',$sale);
            }
            return $sale;
        });
    }
    public function receipt($id,$user) {
        $where=$user['role']==='admin'?'':' AND s.user_id=?'; $args=$where?[$id,$user['id']]:[$id];
        $sale=$this->one('SELECT s.*,u.name cashier,r.id return_id,r.reason return_reason,r.created_at returned_at FROM pos_sales s JOIN pos_users u ON u.id=s.user_id LEFT JOIN pos_returns r ON r.sale_id=s.id WHERE s.id=?'.$where,$args);
        if ($sale) $sale['items']=$this->all('SELECT * FROM pos_sale_items WHERE sale_id=? ORDER BY id',[$id]);
        return $sale;
    }
    public function refund($sale,$user,$reason) {
        $reason=self::text($reason,255);
        $this->atomic(function() use ($sale,$user,$reason) {
            $shift=$this->locked_shift($user);
            $s=$this->one('SELECT * FROM pos_sales WHERE id=? FOR UPDATE',[$sale]);
            if (!$s || $this->one('SELECT id FROM pos_returns WHERE sale_id=? FOR UPDATE',[$sale])) throw new DomainException('Transaksi tidak ditemukan atau sudah diretur.');
            if ($s['method']==='cash' && $this->expected($shift)<(int)$s['total']) throw new DomainException('Kas shift tidak cukup untuk retur.');
            $this->run('INSERT INTO pos_returns(sale_id,shift_id,user_id,reason) VALUES(?,?,?,?)',[$sale,$shift['id'],$user,$reason]);
            foreach ($this->all('SELECT * FROM pos_sale_items WHERE sale_id=? ORDER BY product_id',[$sale]) as $i) {
                $p=$this->one('SELECT stock FROM pos_products WHERE id=? FOR UPDATE',[$i['product_id']]); $stock=(int)$p['stock']+(int)$i['qty'];
                if ($stock>1000000000) throw new DomainException('Batas stok terlampaui.');
                $this->move($i['product_id'],$user,(int)$i['qty'],$stock,'return',$reason,$sale);
            }
        });
    }
    public function sales($user, $from, $to, $method='', $status='', $offset=0, $limit=5) {
        $where = 's.created_at>=? AND s.created_at<?';
        $args = [$from, $to];
        if ($user['role']!=='admin') { $where.=' AND s.user_id=?'; $args[]=$user['id']; }
        if ($method!=='') { $where.=' AND s.method=?'; $args[]=$method; }
        if ($status==='returned') $where.=' AND r.id IS NOT NULL';
        if ($status==='paid') $where.=' AND r.id IS NULL';
        return $this->all('SELECT s.*,u.name cashier,r.id return_id FROM pos_sales s JOIN pos_users u ON u.id=s.user_id
            LEFT JOIN pos_returns r ON r.sale_id=s.id WHERE '.$where.' ORDER BY s.id DESC LIMIT '.(int)$limit.' OFFSET '.(int)$offset, $args);
    }
    public function reportTotals($user, $from, $to) {
        $scope = $user['role'] === 'admin' ? '' : ' AND s.user_id=?';
        $args = [$from, $to];
        if ($scope) $args[] = $user['id'];
        // A return affects the original cashier's sales on the date of the return.
        $rows = $this->all("SELECT DATE(s.created_at) AS day, s.method, COUNT(*) AS orders, SUM(s.total) AS revenue, 0 AS refunds, 0 AS refunded
            FROM pos_sales s WHERE s.created_at>=? AND s.created_at<? $scope
            GROUP BY DATE(s.created_at), s.method
            UNION ALL
            SELECT DATE(r.created_at), s.method, 0, 0, COUNT(*), SUM(s.total)
            FROM pos_returns r JOIN pos_sales s ON s.id=r.sale_id WHERE r.created_at>=? AND r.created_at<? $scope
            GROUP BY DATE(r.created_at), s.method", array_merge($args, $args));

        $empty = ['orders'=>0, 'revenue'=>0, 'refunds'=>0, 'refunded'=>0, 'net'=>0];
        $stats = $empty;
        $methods = $daily = [];
        $end = new DateTimeImmutable($to);
        for ($date = new DateTimeImmutable($from); $date < $end; $date = $date->modify('+1 day')) {
            $daily[$date->format('Y-m-d')] = $empty;
        }
        foreach ($rows as $row) {
            $methods[$row['method']] ??= $empty;
            $row['net'] = (int)$row['revenue'] - (int)$row['refunded'];
            foreach ($empty as $key => $zero) {
                $stats[$key] += (int)$row[$key];
                $methods[$row['method']][$key] += (int)$row[$key];
                $daily[$row['day']][$key] += (int)$row[$key];
            }
        }
        return compact('stats', 'methods', 'daily');
    }
    public function bestSellers($user, $from, $to) {
        $scope = $user['role'] === 'admin' ? '' : ' AND s.user_id=?';
        $args = [$from, $to];
        if ($scope) $args[] = $user['id'];
        return $this->all("SELECT i.name, i.sku, ranked.units FROM (
            SELECT MAX(item.id) AS latest, SUM(item.qty) AS units
            FROM pos_sale_items item JOIN pos_sales s ON s.id=item.sale_id
            WHERE s.created_at>=? AND s.created_at<? $scope
            GROUP BY item.product_id ORDER BY units DESC, item.product_id LIMIT 5
        ) ranked JOIN pos_sale_items i ON i.id=ranked.latest ORDER BY ranked.units DESC, i.product_id", $args);
    }
}
