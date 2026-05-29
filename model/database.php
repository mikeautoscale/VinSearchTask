<?php

require_once('root.inc.php');
require_once($ROOT . 'config.php');

class Database {
  private $pdo;

  public function __construct() {
    $this->pdo = null;
  }

  public function getConnection() {
    if ($this->pdo == null) {
      $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT .
          ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
      $options = array(
          PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
          PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
          PDO::ATTR_EMULATE_PREPARES => false);
      $this->pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }

    return $this->pdo;
  }
}
