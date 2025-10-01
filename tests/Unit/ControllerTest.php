<?php

namespace Tests\Unit;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ControllerTest extends TestCase
{
    use RefreshDatabase;

    private TestableController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->controller = new TestableController();
    }

    public function test_get_tabulator_search_key_returns_filter_value()
    {
        $request = Request::create('/test', 'GET', [
            'filter' => [
                ['value' => 'search term']
            ]
        ]);

        $result = $this->controller->testGetTabulatorSearchKey($request);

        $this->assertEquals('search term', $result);
    }

    public function test_get_tabulator_search_key_returns_empty_string_when_no_filter()
    {
        $request = Request::create('/test', 'GET', []);

        $result = $this->controller->testGetTabulatorSearchKey($request);

        $this->assertEquals('', $result);
    }

    public function test_get_tabulator_search_key_validates_size_parameter()
    {
        $request = Request::create('/test', 'GET', [
            'size' => 'invalid'
        ]);

        $this->expectException(ValidationException::class);
        $this->controller->testGetTabulatorSearchKey($request);
    }

    public function test_successful_response_returns_correct_structure()
    {
        $data = ['id' => 1, 'name' => 'Test'];
        $message = 'Operation successful';
        $statusCode = Response::HTTP_OK;

        $response = $this->controller->testSuccessfulResponse($data, $message, $statusCode);

        $this->assertEquals(Response::HTTP_OK, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertEquals($data, $responseData['data']);
        $this->assertArrayHasKey('timestamp', $responseData);
        $this->assertArrayHasKey('execution_time', $responseData);
    }

    public function test_error_response_returns_correct_structure()
    {
        $message = 'Validation failed';
        $errors = ['field' => 'Field is required'];
        $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY;

        $response = $this->controller->testErrorResponse($message, $errors, $statusCode);

        $this->assertEquals(Response::HTTP_UNPROCESSABLE_ENTITY, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertEquals($errors, $responseData['errors']);
        $this->assertArrayHasKey('timestamp', $responseData);
        $this->assertArrayHasKey('execution_time', $responseData);
    }

    public function test_json_response_with_pagination_returns_correct_structure()
    {
        $data = [['id' => 1], ['id' => 2]];
        $total = 10;
        $message = 'Paginated results';

        $response = $this->controller->testJsonResponseWithPagination($data, $total, $message);

        $responseData = json_decode($response->getContent(), true);
        $this->assertTrue($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertEquals($data, $responseData['data']);
        $this->assertEquals($total, $responseData['total']);
        $this->assertArrayHasKey('timestamp', $responseData);
        $this->assertArrayHasKey('execution_time', $responseData);
    }

    public function test_successful_response_with_custom_status_code()
    {
        $data = ['created' => true];
        $message = 'Resource created';
        $statusCode = Response::HTTP_CREATED;

        $response = $this->controller->testSuccessfulResponse($data, $message, $statusCode);

        $this->assertEquals(Response::HTTP_CREATED, $response->getStatusCode());
    }

    public function test_error_response_with_empty_errors()
    {
        $message = 'General error';
        $errors = [];
        $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR;

        $response = $this->controller->testErrorResponse($message, $errors, $statusCode);

        $this->assertEquals(Response::HTTP_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        
        $responseData = json_decode($response->getContent(), true);
        $this->assertFalse($responseData['success']);
        $this->assertEquals($message, $responseData['message']);
        $this->assertEquals($errors, $responseData['errors']);
    }
}

/**
 * Testable controller class to expose protected methods for testing
 */
class TestableController extends Controller
{
    public function testGetTabulatorSearchKey(Request $request): string
    {
        return $this->getTabulatorSearchKey($request);
    }

    public function testSuccessfulResponse($data, string $message = 'Success', int $statusCode = Response::HTTP_OK)
    {
        return $this->successfulResponse($data, $message, $statusCode);
    }

    public function testErrorResponse(string $message, array $errors = [], int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY)
    {
        return $this->errorResponse($message, $errors, $statusCode);
    }

    public function testJsonResponseWithPagination($data, int $total, string $message = 'Success')
    {
        return $this->jsonResponseWithPagination($data, $total, $message);
    }
}