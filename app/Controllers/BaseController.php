<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\CLIRequest;
use CodeIgniter\HTTP\IncomingRequest;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

/**
 * Class BaseController
 *
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 * Extend this class in any new controllers:
 *     class Home extends BaseController
 *
 * For security be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Instance of the main Request object.
     *
     * @var CLIRequest|IncomingRequest
     */
    protected $request;

    /**
     * An array of helpers to be loaded automatically upon
     * class instantiation. These helpers will be available
     * to all other controllers that extend BaseController.
     *
     * @var list<string>
     */
    protected $helpers = ['logging'];

    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */
    // protected $session;

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Do Not Edit This Line
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.

        // E.g.: $this->session = \Config\Services::session();
        
        // Log controller initialization
        $controllerName = get_class($this);
        $method = $request->getMethod();
        $uri = (string) $request->getUri();
        
        log_debug('[CONTROLLER INIT] ' . $controllerName, [
            'method' => $method,
            'uri' => $uri,
            'controller' => $controllerName,
            'timestamp' => date('Y-m-d H:i:s')
        ]);
    }
    
    /**
     * Wrap method execution with automatic error logging
     * 
     * @param callable $callback The method to execute
     * @param string $operationName Name of the operation for logging
     * @return mixed
     */
    protected function executeWithLogging(callable $callback, string $operationName = 'Operation')
    {
        $startTime = microtime(true);
        
        try {
            log_info('[START] ' . $operationName);
            
            $result = $callback();
            
            $duration = microtime(true) - $startTime;
            log_performance($operationName, $duration);
            
            log_info('[SUCCESS] ' . $operationName);
            
            return $result;
            
        } catch (\Throwable $e) {
            $duration = microtime(true) - $startTime;
            
            log_exception($e, [
                'operation' => $operationName,
                'duration' => $duration,
                'controller' => get_class($this),
                'method' => $this->request->getMethod(),
                'uri' => (string) $this->request->getUri()
            ]);
            
            log_error('[FAILED] ' . $operationName . ' after ' . round($duration, 4) . 's');
            
            throw $e;
        }
    }
    
    /**
     * Return JSON response with automatic logging
     * 
     * @param mixed $data Data to return
     * @param int $statusCode HTTP status code
     * @param string $message Optional message
     * @return ResponseInterface
     */
    protected function respondWithJson($data, int $statusCode = 200, string $message = '')
    {
        $response = [
            'status' => $statusCode >= 200 && $statusCode < 300 ? 'success' : 'error',
            'data' => $data
        ];
        
        if ($message) {
            $response['message'] = $message;
        }
        
        // Log API responses
        log_api_request(
            (string) $this->request->getUri(),
            $this->request->getMethod(),
            $this->request->getGet() + $this->request->getPost(),
            $response
        );
        
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON($response);
    }
    
    /**
     * Return error response with automatic logging
     * 
     * @param string $message Error message
     * @param int $statusCode HTTP status code
     * @param array $errors Validation errors or additional error details
     * @return ResponseInterface
     */
    protected function respondWithError(string $message, int $statusCode = 400, array $errors = [])
    {
        $response = [
            'status' => 'error',
            'message' => $message
        ];
        
        if (!empty($errors)) {
            $response['errors'] = $errors;
        }
        
        // Log the error
        log_error('[API ERROR] ' . $message, [
            'status_code' => $statusCode,
            'errors' => $errors,
            'uri' => (string) $this->request->getUri(),
            'method' => $this->request->getMethod(),
            'controller' => get_class($this)
        ]);
        
        return $this->response
            ->setStatusCode($statusCode)
            ->setJSON($response);
    }
    
    /**
     * Validate request data and log validation failures
     * 
     * @param array $rules Validation rules
     * @param array $data Data to validate (defaults to request data)
     * @return bool
     */
    protected function validateWithLogging(array $rules, array $data = []): bool
    {
        $validation = \Config\Services::validation();
        
        if (empty($data)) {
            $data = $this->request->getPost();
        }
        
        $validation->setRules($rules);
        
        if (!$validation->run($data)) {
            $errors = $validation->getErrors();
            
            log_warning('[VALIDATION FAILED]', [
                'errors' => $errors,
                'data' => array_keys($data),
                'uri' => (string) $this->request->getUri(),
                'controller' => get_class($this)
            ]);
            
            return false;
        }
        
        log_debug('[VALIDATION SUCCESS]');
        return true;
    }
}
