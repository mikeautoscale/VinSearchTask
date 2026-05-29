<?php

require_once('root.inc.php');
require_once($ROOT . 'model/vehicle.php');

header('Content-Type: application/json; charset=utf-8');

function respond($status, $payload) {
  http_response_code($status);
  echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'GET') {
  respond(405, array('error' => 'Method not allowed. Use GET.'));
}

$vin = isset($_GET['vin']) ? Vehicle::normalizeVin($_GET['vin']) : '';
if ($vin == '') {
  respond(400, array('error' => 'Missing required "vin" parameter.'));
}
if (!Vehicle::isValidVin($vin)) {
  respond(400, array('error' => 'Invalid VIN format.'));
}

try {
  $database = new Database();
  $vehicle = Vehicle::findByVin($database, $vin);

  if ($vehicle == null) {
    respond(404, array('error' => 'Vehicle not found.'));
  }

  respond(200, array('data' => $vehicle->toArray()));
} catch (Throwable $exception) {
  error_log('[vinsearch] ' . $exception->getMessage());
  respond(500, array('error' => 'Internal server error.'));
}
