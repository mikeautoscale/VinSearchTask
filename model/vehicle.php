<?php

require_once('root.inc.php');
require_once($ROOT . 'model/database.php');

class Vehicle {
  private const LISTINGS_TABLE = 'vehicle_listings';

  public $vin;
  public $make;
  public $model;
  public $trim;
  public $year;
  public $amenities;
  public $miles;
  public $exterior;
  public $bodyType;
  public $imageUrl;

  public static function findByVin($database, $vin) {
    $sql = 'SELECT vin, make, model, trim, year, amenities, ' .
        'miles, exterior, body_type, imagefile ' .
        'FROM ' . self::LISTINGS_TABLE . ' WHERE vin = :vin LIMIT 1';
    $statement = $database->getConnection()->prepare($sql);
    $statement->execute(array(':vin' => $vin));
    $row = $statement->fetch();

    return $row ? self::fromRow($row) : null;
  }

  public static function normalizeVin($vin) {
    return strtoupper(trim($vin));
  }

  public static function isValidVin($vin) {
    return preg_match('/^[A-HJ-NPR-Z0-9]{17}$/', $vin) == 1;
  }

  private static function fromRow($row) {
    $vehicle = new Vehicle();
    $vehicle->vin = $row['vin'];
    $vehicle->make = $row['make'];
    $vehicle->model = $row['model'];
    $vehicle->trim = $row['trim'];
    $vehicle->year = (int) $row['year'];
    $vehicle->amenities = $row['amenities'];
    $vehicle->miles = $row['miles'] == null ? null : (int) $row['miles'];
    $vehicle->exterior = $row['exterior'];
    $vehicle->bodyType = $row['body_type'];
    $vehicle->imageUrl = $row['imagefile'];

    return $vehicle;
  }

  public function toArray() {
    return array(
        'vin' => $this->vin,
        'make' => $this->make,
        'model' => $this->model,
        'trim' => $this->trim,
        'year' => $this->year,
        'amenities' => $this->amenities,
        'miles' => $this->miles,
        'exterior' => $this->exterior,
        'body_type' => $this->bodyType,
        'image_url' => $this->imageUrl);
  }
}
