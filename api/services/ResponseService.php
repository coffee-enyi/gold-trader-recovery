<?php

namespace Services;

use Phalcon\Di\Injectable;

class ResponseService extends Injectable
{
    /**
     * Success response with data
     * @param mixed $data - The response data
     * @param string $message - Optional success message
     * @param int $httpCode - HTTP status code (default 200)
     * @return string JSON response
     */
    public function success($data = [], $message = '', $httpCode = 200)
    {
        return $this->response
            ->setStatusCode($httpCode)
            ->setJsonContent([
                'data' => $data,
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * Error response
     * @param string $message - Error message
     * @param int $httpCode - HTTP status code (400, 401, 404, 500, etc.)
     * @param array $errors - Detailed error information
     * @return string JSON response
     */
    public function error($message, $httpCode = 400, $errors = [])
    {
        return $this->response
            ->setStatusCode($httpCode)
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => $errors
            ]);
    }
    
    /**
     * Validation error response (specific for form validation failures)
     * @param array $validationErrors - Field validation errors
     * @param string $message - General validation message
     * @return string JSON response
     */
    public function validationError($validationErrors, $message = 'Validation failed')
    {
        return $this->response
            ->setStatusCode(422, 'Unprocessable Entity')
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => $validationErrors
            ]);
    }
    
    /**
     * Unauthorized response (JWT issues, login required, etc.)
     * @param string $message - Auth error message
     * @return string JSON response
     */
    public function unauthorized($message = 'Unauthorized')
    {
        return $this->response
            ->setStatusCode(401, 'Unprocessable Entity')
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * Forbidden response (user doesn't have permission)
     * @param string $message - Permission error message
     * @return string JSON response
     */
    public function forbidden($message = 'Forbidden')
    {
        return $this->response
            ->setStatusCode(403, 'Forbidden')
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * Not found response
     * @param string $message - Not found message
     * @return string JSON response
     */
    public function notFound($message = 'Resource not found')
    {
        return $this->response
            ->setStatusCode(404, 'Not Found')
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * Created response (for successful POST requests)
     * @param mixed $data - The created resource data
     * @param string $message - Success message
     * @return string JSON response
     */
    public function created($data = [], $message = 'Created successfully')
    {
        return $this->response
            ->setStatusCode(201, 'Created')
            ->setJsonContent([
                'data' => $data,
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * No content response (for successful DELETE requests)
     * @param string $message - Success message
     * @return string JSON response
     */
    public function noContent($message = 'Deleted successfully')
    {
        return $this->response
            ->setStatusCode(204, 'No Content')
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * Paginated response (for lists with pagination)
     * @param array $items - The paginated items
     * @param int $total - Total number of items
     * @param int $page - Current page
     * @param int $limit - Items per page
     * @param string $message - Optional message
     * @return string JSON response
     */
    public function paginated($items, $total, $page, $limit, $message = '')
    {
        return $this->response
            ->setStatusCode(200, 'OK')
            ->setJsonContent([
                'data' => [
                    'items' => $items,
                    'pagination' => [
                        'total' => $total,
                        'page' => $page,
                        'limit' => $limit,
                        'pages' => ceil($total / $limit)
                    ]
                ],
                'message' => $message,
                'errors' => []
            ]);
    }
    
    /**
     * Mixed response (partial success with some errors)
     * @param mixed $data - Successful data
     * @param string $message - Message explaining the mixed result
     * @param array $errors - Errors that occurred
     * @param int $httpCode - HTTP status code
     * @return string JSON response
     */
    public function mixed($data, $message, $errors = [], $httpCode = 207)
    {
        return $this->response
            ->setStatusCode($httpCode)
            ->setJsonContent([
                'data' => $data,
                'message' => $message,
                'errors' => $errors
            ]);
    }
    
    /**
     * Send JSON response and exit (for immediate responses)
     * @param array $responseData - The response array
     * @return void
     */
    public function sendAndExit($responseData)
    {
        header('Content-Type: application/json');
        echo json_encode($responseData);
        exit();
    }
    
    /**
     * Rate limit exceeded response
     * @param string $message - Rate limit message
     * @return string JSON response
     */
    public function rateLimitExceeded($message = 'Rate limit exceeded')
    {
        return $this->response
            ->setStatusCode(429, 'Too Many Requests')
            ->setJsonContent([
                'data' => [],
                'message' => $message,
                'errors' => ['retry_after' => 3600] // 1 hour
            ]);
    }
}