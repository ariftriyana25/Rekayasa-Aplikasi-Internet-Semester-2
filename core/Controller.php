<?php
class Controller {
    protected function model($model) {
        $modelFile = APP_PATH . 'models/' . $model . '.php';
        if (file_exists($modelFile)) {
            require_once $modelFile;
            return new $model();
        }
        return null;
    }

    protected function view($view, $data = []) {
        $viewFile = APP_PATH . 'views/' . $view . '.php';
        if (!file_exists($viewFile)) {
            $viewFile = APP_PATH . 'views/' . $view . '.html';
        }
        if (file_exists($viewFile)) {
            extract($data);
            require $viewFile;
        }
    }
}
?>
