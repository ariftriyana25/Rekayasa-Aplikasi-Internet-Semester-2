<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/Database.php';

class App {
    protected $controller = 'HomeController';
    protected $method = 'index';
    protected $params = [];

    public function __construct() {
        require ROOT_PATH . 'routes/web.php';

        $url = $this->parseUrl();
        $segment = isset($url[0]) && !empty($url[0]) ? $url[0] : '';

        $segment = preg_replace('/\.(php|html)$/', '', $segment);

        if ($segment === 'index') {
            $segment = '';
        }

        if ($segment === 'blog' && isset($url[1])) {
            $this->controller = 'BlogController';
            $this->method = 'page';
            $this->params = [preg_replace('/\.(php|html)$/', '', $url[1])];
        } elseif (isset($routes[$segment])) {
            $route = $routes[$segment];
            $parts = explode('@', $route);
            $this->controller = $parts[0];
            $this->method = isset($parts[1]) ? $parts[1] : 'index';
        } else {
            $this->controller = 'HomeController';
            $this->method = 'index';
        }

        $controllerFile = APP_PATH . 'controllers/' . $this->controller . '.php';

        if (!file_exists($controllerFile)) {
            $controllerFile = APP_PATH . 'controllers/HomeController.php';
            $this->controller = 'HomeController';
            $this->method = 'index';
        }

        require_once $controllerFile;
        $this->controller = new $this->controller;

        if (empty($this->params)) {
            unset($url[0]);
            if (isset($url[1])) unset($url[1]);
            $this->params = $url ? array_values($url) : [];
        }

        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    protected function parseUrl() {
        if (isset($_GET['url'])) {
            return explode('/', filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL));
        }
        return [];
    }
}
?>
