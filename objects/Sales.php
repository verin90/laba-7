<?php
class Sales
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // 1. Продажи за день
    public function getSalesByDate($date)
    {
        $query = "SELECT * FROM sales WHERE sale_date = ?";
        $stmt = $this->conn->prepare($query);
        $stmt->execute([$date]);
        return $stmt;
    }

    // 2. Наличие товара по артикулу
    public function getStockByArticle($article)
    {
        // Ищем в таблице receives (Поступление)
        $query1 = "SELECT * FROM receives WHERE article = ?";
        $stmt1 = $this->conn->prepare($query1);
        $stmt1->execute([$article]);
        $product = $stmt1->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            // Попробуем другую таблицу, если receives нет
            $query1 = "SELECT * FROM receipts WHERE article = ?";
            $stmt1 = $this->conn->prepare($query1);
            $stmt1->execute([$article]);
            $product = $stmt1->fetch(PDO::FETCH_ASSOC);

            if (!$product) return null;
        }

        // Считаем проданное
        $query2 = "SELECT SUM(quantity) as total_sold FROM sales WHERE article = ?";
        $stmt2 = $this->conn->prepare($query2);
        $stmt2->execute([$article]);
        $sold = $stmt2->fetch(PDO::FETCH_ASSOC);

        // Начальный запас
        $initialStock = 100;
        $currentStock = $initialStock - ($sold['total_sold'] ?? 0);

        return [
            'article' => $article,
            'product_name' => $product['product_name'],
            'unit_price' => $product['unit_price'],
            'initial_stock' => $initialStock,
            'sold_quantity' => $sold['total_sold'] ?? 0,
            'current_stock' => $currentStock,
            'stock_value' => $currentStock * $product['unit_price']
        ];
    }

    // 3. Все данные
    public function getAllData()
    {
        try {
            // Сначала проверяем какие таблицы есть
            $tables = [];

            // Проверяем receives
            $check = $this->conn->query("SHOW TABLES LIKE 'receives'")->rowCount();
            if ($check > 0) $tables[] = 'receives';

            // Проверяем receipts
            $check = $this->conn->query("SHOW TABLES LIKE 'receipts'")->rowCount();
            if ($check > 0) $tables[] = 'receipts';

            // Проверяем sales
            $check = $this->conn->query("SHOW TABLES LIKE 'sales'")->rowCount();
            if ($check > 0) $tables[] = 'sales';

            if (empty($tables)) {
                return null;
            }

            // Формируем запрос в зависимости от найденных таблиц
            $query = "";
            if (in_array('receives', $tables) && in_array('sales', $tables)) {
                $query = "
                    SELECT 'receives' as source, id, article, product_name, unit_price as amount, NULL as quantity, NULL as date 
                    FROM receives
                    UNION ALL
                    SELECT 'sales' as source, id, article, product_name, total_price as amount, quantity, sale_date as date
                    FROM sales
                    ORDER BY source, id
                ";
            }

            $stmt = $this->conn->prepare($query);
            $stmt->execute();
            return $stmt;

        } catch (Exception $e) {
            echo "Ошибка: " . $e->getMessage();
            return null;
        }
    }

    // 4. Создать продажу
    public function createSale($date, $article, $product_name, $quantity, $total_price)
    {
        $query = "INSERT INTO sales (sale_date, article, product_name, quantity, total_price) VALUES (?, ?, ?, ?, ?)";
        $stmt = $this->conn->prepare($query);
        return $stmt->execute([$date, $article, $product_name, $quantity, $total_price]);
    }

    // 5. Отчет по продажам
    public function getSalesReport()
    {
        $query = "
            SELECT 
                s.sale_date,
                s.article,
                s.product_name,
                s.quantity,
                s.total_price,
                r.unit_price
            FROM sales s
            LEFT JOIN receives r ON s.article = r.article
            ORDER BY s.sale_date DESC
        ";

        // Если таблица называется receipts, а не receives
        try {
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
        } catch (Exception $e) {
            // Пробуем с receipts
            $query = str_replace('receives', 'receipts', $query);
            $stmt = $this->conn->prepare($query);
            $stmt->execute();
        }

        return $stmt;
    }
}
?>