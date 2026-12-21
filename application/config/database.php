<?php
defined('BASEPATH') OR exit('No direct script access allowed');

$active_group = 'default';
$query_builder = TRUE;

$db['default'] = array(
    'dsn' => '',
    'hostname' => getenv('POS_DB_HOST') ?: 'localhost',
    'port' => getenv('POS_DB_PORT') ?: 3306,
    'username' => getenv('POS_DB_USER') ?: 'root',
    'password' => getenv('POS_DB_PASSWORD') === false ? '' : getenv('POS_DB_PASSWORD'),
    'database' => getenv('POS_DB_NAME') ?: 'olshop',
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
