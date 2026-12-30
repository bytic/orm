<?php

declare(strict_types=1);

namespace Nip\Records\Traits\HasUrl;

/**
 * Trait HasUrlRecordManagerTrait
 * @package Nip\Records\Traits\HasUrl
 */
trait HasUrlRecordManagerTrait
{
    protected $_urlPK;

    /**
     * @param string $name
     * @param $arguments
     * @return bool
     */
    protected function isCallUrl($name, $arguments)
    {
        if (substr($name, 0, 3) == "get" && substr($name, -3) == "URL") {
            $action = substr($name, 3, -3);
            $params = $arguments[0] ?? [];
            $module = $arguments[1] ?? null;

            return $this->compileURL($action, $params, $module);
        }

        return false;
    }

    /**
     * @param string $action
     * @param array $params
     * @param null $module
     * @return string|null
     */
    public function compileURL($action, $params = [], $module = null): ?string
    {
        $controller = $this->getController();

        if (is_string($action)) {
            if (substr($action, 0, 5) == 'Async') {
                $controller = 'async-' . $controller;
                $action = substr($action, 5);
            }

            if (substr($action, 0, 5) == 'Modal') {
                $controller = 'modal-' . $controller;
                $action = substr($action, 5);
            }
        }

        $params = (array)$params;

        $params['action'] = (!empty($action)) ? $action : 'index';

        $params['action'] = inflector()->unclassify($params['action']);
        $params['action'] = ($params['action'] == 'index') ? null : $params['action'];

        $params['controller'] = $controller ?: $this->getController();
        $params['module'] = $module ?: request()->getModuleName();
        if (empty($params['module'])) {
            $params['module'] = config('mvc.defaults.module');
        }

        $router = app()->get('router');
        $controllerRoute = $params['module'] . '.' . $params['controller'];
        $names = [$controllerRoute . '.' . $params['action']];
        if ($params['action'] === null) {
            // The first name ends with a dot, as in earlier versions
            $names[] = $controllerRoute . '.index';
            $names[] = $controllerRoute;
        }

        foreach ($names as $routeName) {
            if ($router->hasRoute($routeName)) {
                unset($params['module'], $params['controller'], $params['action']);

                return $router->assembleFull($routeName, $params);
            }
        }

        return $router->assembleFull($params['module'] . '.default', $params);
    }
}
