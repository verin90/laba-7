<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../config/Database.php';
include_once '../objects/Sales.php';

$database = new Database();
$db = $database->getConnection();
$sales = new Sales($db);

$result = [];

// Получаем дату из GET параметра (по умолчанию сегодня)
$date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');

$salesData = $sales->getSalesByDate($date);

$result['date'] = $date;
$result['sales'] = [];

while ($row = $salesData->fetch(PDO::FETCH_ASSOC)) {
    $result['sales'][] = $row;
}

$result['total_amount'] = array_sum(array_column($result['sales'], 'total_price'));
$result['total_quantity'] = array_sum(array_column($result['sales'], 'quantity'));
$result['sales_count'] = count($result['sales']);

http_response_code(200);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
?>
