<?php
// FILE: /app/core/Database.php

/**
 * Database Connection Class
 * Handles PDO database connections with singleton pattern
 * Compatible with PHP 7.0+
 */
class Database {

    /**
     * PDO instance
     * @var PDO|null
     */
    private static $instance = null;

    /**
     * Database configuration
     * @var array
     */
    private static $config = array();

    /**
     * Private constructor to prevent direct instantiation
     */
    private function __construct() {}

    /**
     * Set database configuration
     * @param array $config Database configuration array
     */
    public static function setConfig($config) {
        self::$config = $config;
    }

    /**
     * Get PDO instance (singleton)
     * @return PDO
     * @throws PDOException
     */
    public static function getInstance() {
        if (self::$instance === null) {
            try {
                $dsn = sprintf(
                    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                    self::$config['host'],
                    self::$config['port'],
                    self::$config['database']
                );

                $options = array(
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
                );

                self::$instance = new PDO(
                    $dsn,
                    self::$config['username'],
                    self::$config['password'],
                    $options
                );

            } catch (PDOException $e) {
                error_log('Database Connection Error: ' . $e->getMessage());
                throw new PDOException('Unable to connect to database');
            }
        }

        return self::$instance;
    }

    /**
     * Begin transaction
     */
    public static function beginTransaction() {
        self::getInstance()->beginTransaction();
    }

    /**
     * Commit transaction
     */
    public static function commit() {
        self::getInstance()->commit();
    }

    /**
     * Rollback transaction
     */
    public static function rollback() {
        self::getInstance()->rollBack();
    }

    /**
     * Get last insert ID
     * @return string
     */
    public static function lastInsertId() {
        return self::getInstance()->lastInsertId();
    }
}
