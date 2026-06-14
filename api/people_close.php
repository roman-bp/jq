<?php
header("Content-Type: application/json; charset=utf-8");
ini_set('display_errors', '0');

function out($arr, $code = 200){
  http_response_code($code);
  echo json_encode($arr, JSON_UNESCAPED_UNICODE);
  exit;
}

$raw = file_get_contents("php://input");
$data = json_decode($raw, true);

$id = (int)($data["id"] ?? 0);
$end_month = (int)($data["end_month"] ?? 0);
$end_year  = (int)($data["end_year"] ?? 0);

if($id <= 0) out(["error"=>"id required"], 400);
if($end_month < 1 || $end_month > 12) out(["error"=>"end_month 1-12"], 400);
if($end_year < 2000) out(["error"=>"end_year invalid"], 400);

$host = "127.0.0.1";
$user = "rudycc";
$pass = "GHJnjrjk24";
$db   = "rudycc_3";

$conn = new mysqli($host, $user, $pass, $db);
if($conn->connect_error) out(["error"=>"DB connection failed"], 500);
$conn->set_charset("utf8mb4");

// колонки
$cols = [];
$cRes = $conn->query("SHOW COLUMNS FROM people");
if($cRes){
  while($r = $cRes->fetch_assoc()){ $cols[$r["Field"]] = true; }
}

$sets = [];
$vals = [];
$types = "";

if(isset($cols["status"])){
  $sets[] = "status=0";
}
if(isset($cols["end_month"])){
  $sets[] = "end_month=?";
  $vals[] = $end_month;
  $types .= "i";
}
if(isset($cols["end_year"])){
  $sets[] = "end_year=?";
  $vals[] = $end_year;
  $types .= "i";
}

if(count($sets) === 0) out(["error"=>"people table has no status/end fields"], 500);

$q = "UPDATE people SET ".implode(",", $sets)." WHERE id=?";
$vals[] = $id;
$types .= "i";

$stmt = $conn->prepare($q);
if(!$stmt) out(["error"=>"prepare failed"], 500);
$stmt->bind_param($types, ...$vals);
if(!$stmt->execute()) out(["error"=>"update failed"], 500);

out(["ok"=>true]);
