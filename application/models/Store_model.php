<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Store_model extends CI_Model {
    private $pdo;

    public function __construct() {
        parent::__construct();
        require_once APPPATH.'libraries/Pos_connection.php';
        $this->pdo = Pos_connection::open();
        $this->pdo->prepare('SET time_zone = ?')->execute([date('P')]);
    }

    public function preferences($name) {
        $defaults = ['store_name'=>$name, 'low_stock'=>5, 'receipt_footer'=>'Terima kasih telah berbelanja.', 'ready'=>true];
        try {
            $row = $this->pdo->query('SELECT store_name, receipt_footer, low_stock FROM pos_store_settings WHERE id=1')->fetch();
            return ($row ?: []) + $defaults;
        } catch (PDOException $e) {
            if ((int)($e->errorInfo[1] ?? 0) !== 1146) throw $e;
            $defaults['ready'] = false;
            return $defaults;
        }
    }

    public function savePreferences($data) {
        $name = Pos_model::text($data['store_name'] ?? null,100);
        $footer = Pos_model::text($data['receipt_footer'] ?? null,180,false);
        $threshold = Pos_model::number($data['low_stock'] ?? null,0,1000000);
        $query = $this->pdo->prepare('INSERT INTO pos_store_settings(id,store_name,receipt_footer,low_stock)
            VALUES(1,?,?,?) ON DUPLICATE KEY UPDATE store_name=?, receipt_footer=?, low_stock=?');
        $query->execute([$name,$footer,$threshold,$name,$footer,$threshold]);
    }

    public function renameUser($id,$name) {
        $update = $this->pdo->prepare('UPDATE pos_users SET name=? WHERE id=? AND active=1');
        $update->execute([Pos_model::text($name,100),$id]);
    }

    public function overview($actor,$limit) {
        $today = new DateTimeImmutable('today');
        $start = $today->modify('-6 days');
        $bounds = [$start->format('Y-m-d'),$today->modify('+1 day')->format('Y-m-d')];
        $admin = $actor['role'] === 'admin';
        $scope = $admin ? '' : ' AND s.user_id=?';
        if (!$admin) $bounds[] = $actor['id'];
        $query = $this->pdo->prepare("SELECT d, SUM(amount) net FROM (
            SELECT DATE(s.created_at) d, CAST(s.total AS DECIMAL(24,0)) amount
            FROM pos_sales s WHERE s.created_at>=? AND s.created_at<? $scope
            UNION ALL
            SELECT DATE(r.created_at), -CAST(s.total AS DECIMAL(24,0))
            FROM pos_returns r JOIN pos_sales s ON s.id=r.sale_id
            WHERE r.created_at>=? AND r.created_at<? $scope
        ) ledger GROUP BY d");
        $query->execute(array_merge($bounds,$bounds));
        $days = [];
        for ($date=$start; $date <= $today; $date=$date->modify('+1 day')) {
            $days[$date->format('Y-m-d')] = 0;
        }
        foreach ($query as $row) $days[$row['d']] = (int)$row['net'];
        $stock = [];
        if ($admin) {
            $query = $this->pdo->prepare('SELECT name,sku,stock FROM pos_products WHERE active=1 AND stock<=? ORDER BY stock,name,id LIMIT 6');
            $query->execute([$limit]);
            $stock = $query->fetchAll();
        }
        return ['days'=>$days,'stock'=>$stock];
    }
}
