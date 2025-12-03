<?php
class Database
{
    private $host = "192.168.110.160";
    private $username = "user8";
    private $password = "Aa_000000";
    private $database = "dbuser6";
    private $conn;

    public function getConnection()
    {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=$this->host;dbname=$this->database",
                $this->username,
                $this->password
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->exec("set names utf8");

            echo "Подключение к БД успешно!<br>";

        } catch (PDOException $e) {
            echo "Ошибка подключения: " . $e->getMessage() . "<br>";
        }
        return $this->conn;
    }
}
?>