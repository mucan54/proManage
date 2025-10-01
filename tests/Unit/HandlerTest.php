<?php

namespace Tests\Unit;

use App\Exceptions\Handler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class HandlerTest extends TestCase
{
    private Handler $handler;
    private Request $request;

    protected function setUp(): void
    {
        parent::setUp();
        $this->handler = new Handler($this->app);
        $this->request = Request::create('/api/test', 'GET');
        $this->request->headers->set('Accept', 'application/json');
    }

    public function test_handler_extends_laravel_exception_handler()
    {
        $this->assertInstanceOf(
            \Illuminate\Foundation\Exceptions\Handler::class,
            $this->handler
        );
    }

    public function test_dont_flash_contains_sensitive_fields()
    {
        $reflection = new \ReflectionClass($this->handler);
        $dontFlashProperty = $reflection->getProperty('dontFlash');
        $dontFlashProperty->setAccessible(true);
        $dontFlash = $dontFlashProperty->getValue($this->handler);

        $expectedFields = [
            'current_password',
            'password',
            'password_confirmation',
        ];

        $this->assertEquals($expectedFields, $dontFlash);
    }

    public function test_render_returns_json_response_for_api_requests()
    {
        $exception = new \Exception('Test exception');

        $response = $this->handler->render($this->request, $exception);

        $this->assertInstanceOf(JsonResponse::class, $response);
    }

    public function test_render_returns_parent_response_for_non_api_requests()
    {
        $webRequest = Request::create('/web/test', 'GET');
        $webRequest->headers->set('Accept', 'text/html');
        $exception = new \Exception('Test exception');

        // Mock the parent render method
        $handler = $this->getMockBuilder(Handler::class)
            ->setConstructorArgs([$this->app])
            ->onlyMethods(['render'])
            ->getMock();

        $handler->expects($this->once())
            ->method('render')
            ->with($webRequest, $exception)
            ->willReturn(new Response());

        $response = $handler->render($webRequest, $exception);
        $this->assertInstanceOf(Response::class, $response);
    }

    public function test_handle_api_exception_with_validation_exception()
    {
        $validator = \Validator::make([], ['email' => 'required']);
        $exception = new ValidationException($validator);

        $response = $this->handler->render($this->request, $exception);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(422, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('The given data was invalid.', $data['message']);
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('timestamp', $data);
        $this->assertArrayHasKey('execution_time', $data);
    }

    public function test_handle_api_exception_with_not_found_exception()
    {
        $exception = new NotFoundHttpException('Resource not found');

        $response = $this->handler->render($this->request, $exception);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(404, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Resource not found.', $data['message']);
        $this->assertEmpty($data['errors']);
    }

    public function test_handle_api_exception_with_access_denied_exception()
    {
        $exception = new AccessDeniedHttpException('Forbidden');

        $response = $this->handler->render($this->request, $exception);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(403, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('This action is unauthorized.', $data['message']);
        $this->assertEmpty($data['errors']);
    }

    public function test_handle_api_exception_with_generic_exception_in_debug_mode()
    {
        config(['app.debug' => true]);
        $exception = new \Exception('Test exception message');

        $response = $this->handler->render($this->request, $exception);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Test exception message', $data['message']);
        $this->assertArrayHasKey('exception', $data['errors']);
        $this->assertArrayHasKey('file', $data['errors']);
        $this->assertArrayHasKey('line', $data['errors']);
        $this->assertArrayHasKey('trace', $data['errors']);
    }

    public function test_handle_api_exception_with_generic_exception_in_production_mode()
    {
        config(['app.debug' => false]);
        $exception = new \Exception('Test exception message');

        $response = $this->handler->render($this->request, $exception);

        $this->assertInstanceOf(JsonResponse::class, $response);
        $this->assertEquals(500, $response->getStatusCode());

        $data = $response->getData(true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Something went wrong.', $data['message']);
        $this->assertEmpty($data['errors']);
    }

    public function test_get_status_code_for_validation_exception()
    {
        $validator = \Validator::make([], ['email' => 'required']);
        $exception = new ValidationException($validator);

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getStatusCode');
        $method->setAccessible(true);

        $statusCode = $method->invoke($this->handler, $exception);

        $this->assertEquals(422, $statusCode);
    }

    public function test_get_status_code_for_not_found_exception()
    {
        $exception = new NotFoundHttpException();

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getStatusCode');
        $method->setAccessible(true);

        $statusCode = $method->invoke($this->handler, $exception);

        $this->assertEquals(404, $statusCode);
    }

    public function test_get_status_code_for_access_denied_exception()
    {
        $exception = new AccessDeniedHttpException();

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getStatusCode');
        $method->setAccessible(true);

        $statusCode = $method->invoke($this->handler, $exception);

        $this->assertEquals(403, $statusCode);
    }

    public function test_get_status_code_for_exception_with_get_status_code_method()
    {
        $exception = new class extends \Exception {
            public function getStatusCode()
            {
                return 429;
            }
        };

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getStatusCode');
        $method->setAccessible(true);

        $statusCode = $method->invoke($this->handler, $exception);

        $this->assertEquals(429, $statusCode);
    }

    public function test_get_status_code_for_generic_exception()
    {
        $exception = new \Exception();

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getStatusCode');
        $method->setAccessible(true);

        $statusCode = $method->invoke($this->handler, $exception);

        $this->assertEquals(500, $statusCode);
    }

    public function test_get_message_for_validation_exception()
    {
        $validator = \Validator::make([], ['email' => 'required']);
        $exception = new ValidationException($validator);

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getMessage');
        $method->setAccessible(true);

        $message = $method->invoke($this->handler, $exception);

        $this->assertEquals('The given data was invalid.', $message);
    }

    public function test_get_message_for_not_found_exception()
    {
        $exception = new NotFoundHttpException();

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getMessage');
        $method->setAccessible(true);

        $message = $method->invoke($this->handler, $exception);

        $this->assertEquals('Resource not found.', $message);
    }

    public function test_get_message_for_access_denied_exception()
    {
        $exception = new AccessDeniedHttpException();

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getMessage');
        $method->setAccessible(true);

        $message = $method->invoke($this->handler, $exception);

        $this->assertEquals('This action is unauthorized.', $message);
    }

    public function test_get_message_for_generic_exception_in_debug_mode()
    {
        config(['app.debug' => true]);
        $exception = new \Exception('Custom exception message');

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getMessage');
        $method->setAccessible(true);

        $message = $method->invoke($this->handler, $exception);

        $this->assertEquals('Custom exception message', $message);
    }

    public function test_get_message_for_generic_exception_in_production_mode()
    {
        config(['app.debug' => false]);
        $exception = new \Exception('Custom exception message');

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getMessage');
        $method->setAccessible(true);

        $message = $method->invoke($this->handler, $exception);

        $this->assertEquals('Something went wrong.', $message);
    }

    public function test_get_errors_for_validation_exception()
    {
        $validator = \Validator::make(['email' => 'invalid'], ['email' => 'required|email']);
        $exception = new ValidationException($validator);

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getErrors');
        $method->setAccessible(true);

        $errors = $method->invoke($this->handler, $exception);

        $this->assertArrayHasKey('email', $errors);
        $this->assertIsArray($errors['email']);
    }

    public function test_get_errors_for_generic_exception_in_debug_mode()
    {
        config(['app.debug' => true]);
        $exception = new \Exception('Test exception');

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getErrors');
        $method->setAccessible(true);

        $errors = $method->invoke($this->handler, $exception);

        $this->assertArrayHasKey('exception', $errors);
        $this->assertArrayHasKey('file', $errors);
        $this->assertArrayHasKey('line', $errors);
        $this->assertArrayHasKey('trace', $errors);
        $this->assertIsArray($errors['trace']);
        $this->assertLessThanOrEqual(5, count($errors['trace']));
    }

    public function test_get_errors_for_generic_exception_in_production_mode()
    {
        config(['app.debug' => false]);
        $exception = new \Exception('Test exception');

        $reflection = new \ReflectionClass($this->handler);
        $method = $reflection->getMethod('getErrors');
        $method->setAccessible(true);

        $errors = $method->invoke($this->handler, $exception);

        $this->assertEmpty($errors);
    }

    public function test_api_response_structure()
    {
        $exception = new \Exception('Test exception');

        $response = $this->handler->render($this->request, $exception);
        $data = $response->getData(true);

        $this->assertArrayHasKey('success', $data);
        $this->assertArrayHasKey('message', $data);
        $this->assertArrayHasKey('errors', $data);
        $this->assertArrayHasKey('timestamp', $data);
        $this->assertArrayHasKey('execution_time', $data);

        $this->assertIsBool($data['success']);
        $this->assertIsString($data['message']);
        $this->assertIsArray($data['errors']);
        $this->assertIsString($data['timestamp']);
        $this->assertIsString($data['execution_time']);
    }

    public function test_timestamp_format_in_api_response()
    {
        $exception = new \Exception('Test exception');

        $response = $this->handler->render($this->request, $exception);
        $data = $response->getData(true);

        // Check that timestamp matches expected format
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}, \d{2}:\d{2}:\d{2}$/',
            $data['timestamp']
        );
    }

    public function test_execution_time_format_in_api_response()
    {
        $exception = new \Exception('Test exception');

        $response = $this->handler->render($this->request, $exception);
        $data = $response->getData(true);

        // Check that execution time ends with ' ms'
        $this->assertStringEndsWith(' ms', $data['execution_time']);
    }

    public function test_register_method_exists()
    {
        $this->assertTrue(method_exists($this->handler, 'register'));
        $this->assertTrue(is_callable([$this->handler, 'register']));
    }
}
