<?php

namespace App\Tests\Http;

use PHPUnit\Framework\TestCase;
use App\Http\HttpClient;

class HttpClientTest extends TestCase
{
    private HttpClient $httpClient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->httpClient = new HttpClient();
    }

    public function testParseUrlParams(): void
    {

        $url1 = 'http://example.com/test?param1=value1';
        $params1 = $this->httpClient->parseUrlParams($url1);

        $this->assertIsArray($params1);
        $this->assertCount(1, $params1);
        $this->assertEquals('value1', $params1['param1']);
        $this->assertArrayHasKey('param1', $params1);


        $url2 = 'http://example.com/test?name=John&age=25&city=London';
        $params2 = $this->httpClient->parseUrlParams($url2);

        $this->assertCount(3, $params2);
        $this->assertEquals('John', $params2['name']);
        $this->assertEquals('25', $params2['age']);
        $this->assertEquals('London', $params2['city']);

        $url3 = 'http://example.com/test';
        $params3 = $this->httpClient->parseUrlParams($url3);

        $this->assertEmpty($params3);
        $this->assertCount(0, $params3);


        $url4 = 'http://example.com/test?search=hello%20world&page=2';
        $params4 = $this->httpClient->parseUrlParams($url4);

        $this->assertEquals('hello world', $params4['search']);
        $this->assertEquals('2', $params4['page']);
    }

    public function testUrlValidation(): void
    {

        $this->assertTrue($this->invokePrivateMethod('validateUrl', ['http://example.com']));
        $this->assertTrue($this->invokePrivateMethod('validateUrl', ['https://api.github.com/users']));
        $this->assertTrue($this->invokeMethod('isSecureUrl', ['https://secure.com']));

        $this->assertFalse($this->invokePrivateMethod('validateUrl', ['']));
        $this->assertFalse($this->invokePrivateMethod('validateUrl', ['not-a-url']));
        $this->assertFalse($this->invokePrivateMethod('validateUrl', ['http://']));


        $this->assertTrue($this->httpClient->isSecureUrl('https://secure.com'));
        $this->assertFalse($this->httpClient->isSecureUrl('http://insecure.com'));
    }


    public function testBuildUrlWithParams(): void
    {

        $url1 = 'http://example.com/test';
        $builtUrl1 = $this->invokePrivateMethod('buildUrl', [$url1, []]);
        $this->assertEquals('http://example.com/test', $builtUrl1);

        $params2 = ['page' => 1, 'limit' => 10];
        $builtUrl2 = $this->invokePrivateMethod('buildUrl', [$url1, $params2]);
        $this->assertStringContainsString('page=1', $builtUrl2);
        $this->assertStringContainsString('limit=10', $builtUrl2);


        $url3 = 'http://example.com/test?existing=param';
        $params3 = ['new' => 'value'];
        $builtUrl3 = $this->invokePrivateMethod('buildUrl', [$url3, $params3]);

        $this->assertStringContainsString('existing=param', $builtUrl3);
        $this->assertStringContainsString('new=value', $builtUrl3);


        $url4 = 'http://example.com/test#section';
        $builtUrl4 = $this->invokePrivateMethod('buildUrl', [$url4, ['param' => 'value']]);
        $this->assertStringEndsWith('#section', $builtUrl4);
        $this->assertStringContainsString('param=value', $builtUrl4);
    }


    public function testSuccessfulGetRequest(): void
    {
        $response = $this->httpClient->get('http://example.com/api/data');

        $this->assertNotFalse($response);
        $this->assertIsString($response);
        $this->assertStringContainsString('Success response from:', $response);
        $this->assertEquals(200, $this->httpClient->getStatusCode());
        $this->assertEmpty($this->httpClient->getLastError());
    }


    public function testGetRequestWithParams(): void
    {
        $params = [
            'search' => 'php unit testing',
            'page' => 2,
            'sort' => 'desc'
        ];

        $response = $this->httpClient->get('http://example.com/api/search', $params);

        $this->assertNotFalse($response);
        $this->assertEquals(200, $this->httpClient->getStatusCode());


        $this->assertStringContainsString('search=php+unit+testing', $response);
        $this->assertStringContainsString('page=2', $response);
        $this->assertStringContainsString('sort=desc', $response);
    }


    public function testNotFoundError(): void
    {
        $response = $this->httpClient->get('http://example.com/api/notfound');

        $this->assertEquals('Not Found', $response);
        $this->assertEquals(404, $this->httpClient->getStatusCode());
    }


    public function testServerError(): void
    {
        $response = $this->httpClient->get('http://example.com/api/error');

        $this->assertFalse($response);
        $this->assertEquals(500, $this->httpClient->getStatusCode());
        $this->assertEquals('Internal Server Error', $this->httpClient->getLastError());
    }


    public function testConnectionTimeout(): void
    {
        $response = $this->httpClient->get('http://example.com/api/timeout');

        $this->assertFalse($response);
        $this->assertEquals(0, $this->httpClient->getStatusCode());
        $this->assertEquals('Connection timeout', $this->httpClient->getLastError());
    }


    public function testInvalidUrl(): void
    {
        $response = $this->httpClient->get('invalid-url');

        $this->assertFalse($response);
        $this->assertEquals(0, $this->httpClient->getStatusCode());
        $this->assertEquals('Invalid URL format', $this->httpClient->getLastError());
    }


    public function testEmptyUrl(): void
    {
        $response = $this->httpClient->get('');

        $this->assertFalse($response);
        $this->assertEquals(0, $this->httpClient->getStatusCode());
    }


    public function testStateAfterMultipleRequests(): void
    {

        $response1 = $this->httpClient->get('http://example.com/api/success');
        $this->assertEquals(200, $this->httpClient->getStatusCode());


        $response2 = $this->httpClient->get('http://example.com/api/error');
        $this->assertEquals(500, $this->httpClient->getStatusCode());
        $this->assertEquals('Internal Server Error', $this->httpClient->getLastError());


        $response3 = $this->httpClient->get('http://example.com/api/another');
        $this->assertEquals(200, $this->httpClient->getStatusCode());
        $this->assertEmpty($this->httpClient->getLastError());
    }


    public function testSpecialCharactersInParams(): void
    {
        $params = [
            'email' => 'test@example.com',
            'message' => 'Hello & World = Test',
            'array[]' => ['item1', 'item2']
        ];

        $response = $this->httpClient->get('http://example.com/api', $params);

        $this->assertNotFalse($response);

        $this->assertStringContainsString('email=test%40example.com', $response);
        $this->assertStringContainsString('message=Hello+%26+World+%3D+Test', $response);

        $this->assertStringContainsString('array%5B%5D%5B0%5D=item1', $response);
        $this->assertStringContainsString('array%5B%5D%5B1%5D=item2', $response);
    }


    private function invokePrivateMethod(string $methodName, array $parameters = [])
    {
        $reflection = new \ReflectionClass(HttpClient::class);
        $method = $reflection->getMethod($methodName);
        $method->setAccessible(true);

        return $method->invokeArgs($this->httpClient, $parameters);
    }


    private function invokeMethod(string $methodName, array $parameters = [])
    {
        return call_user_func_array([$this->httpClient, $methodName], $parameters);
    }


    protected function tearDown(): void
    {
        unset($this->httpClient);
        parent::tearDown();
    }
}