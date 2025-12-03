<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");

include_once '../config/Database.php';
include_once '../objects/Sales.php';

$database = new Database();
$db = $database->getConnection();
$sales = new Sales($db);

$result = [];

// Получаем артикул из GET параметра
$article = isset($_GET['article']) ? $_GET['article'] : 'SH001';

$stock = $sales->getStockByArticle($article);

if ($stock) {
    $result = $stock;
    $result['success'] = true;
} else {
    $result = [
        'success' => false,
        'message' => 'Товар с артикулом ' . $article . ' не найден'
    ];
}

http_response_code(200);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
?>
