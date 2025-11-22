<?php
// FILE: /app/core/View.php

/**
 * View Class
 * Handles rendering of views with layouts
 * Compatible with PHP 7.0+
 */
class View {

    /**
     * Views directory
     * @var string
     */
    private $viewsDir;

    /**
     * Layout file
     * @var string
     */
    private $layout = 'layouts/main';

    /**
     * View data
     * @var array
     */
    private $data = array();

    /**
     * Constructor
     */
    public function __construct() {
        $this->viewsDir = dirname(__DIR__) . '/views/';
    }

    /**
     * Set layout
     * @param string $layout
     */
    public function setLayout($layout) {
        $this->layout = $layout;
    }

    /**
     * Render view
     * @param string $view View file path (without .php)
     * @param array $data Data to pass to view
     * @param bool $useLayout Whether to use layout
     */
    public function render($view, $data = array(), $useLayout = true) {
        // Merge data
        $this->data = array_merge($this->data, $data);

        // Extract data to variables
        extract($this->data);

        // Start output buffering
        ob_start();

        // Include view file
        $viewFile = $this->viewsDir . $view . '.php';

        if (!file_exists($viewFile)) {
            throw new Exception("View file not found: {$viewFile}");
        }

        include $viewFile;

        // Get view content
        $content = ob_get_clean();

        // Render with layout
        if ($useLayout && $this->layout) {
            $layoutFile = $this->viewsDir . $this->layout . '.php';

            if (!file_exists($layoutFile)) {
                throw new Exception("Layout file not found: {$layoutFile}");
            }

            include $layoutFile;
        } else {
            echo $content;
        }
    }

    /**
     * Render partial view (no layout)
     * @param string $view
     * @param array $data
     */
    public function partial($view, $data = array()) {
        $this->render($view, $data, false);
    }

    /**
     * Escape HTML output
     * @param string $string
     * @return string
     */
    public function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }

    /**
     * Alias for escape
     * @param string $string
     * @return string
     */
    public function e($string) {
        return $this->escape($string);
    }
}
