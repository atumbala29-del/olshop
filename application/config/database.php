<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
    'dsn' => '',
    'hostname' => getenv('OLSHOP_DB_HOST') ?: 'localhost',
    'port' => getenv('OLSHOP_DB_PORT') ?: 3306,
    'username' => getenv('OLSHOP_DB_USER') ?: 'root',
    'password' => getenv('OLSHOP_DB_PASSWORD') === false ? '' : getenv('OLSHOP_DB_PASSWORD'),
    'database' => getenv('OLSHOP_DB_NAME') ?: 'olshop',
    'dbdriver' => 'mysqli',
    'dbprefix' => '',
    'pconnect' => FALSE,
    'db_debug' => (ENVIRONMENT !== 'production'),
    'cache_on' => FALSE,
    'cachedir' => '',
    'char_set' => 'utf8mb4',
    'dbcollat' => 'utf8mb4_unicode_ci',
    'swap_pre' => '',
    'encrypt' => FALSE,
    'compress' => FALSE,
    'stricton' => FALSE,
    'failover' => array(),
    'save_queries' => TRUE
);
