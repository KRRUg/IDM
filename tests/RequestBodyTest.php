<?php

namespace App\Tests;

use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Response;

/**
 * Request bodies (#[MapRequestBody]) that cannot be deserialized are rejected
 * before validation: 415 without a content type, 400 otherwise.
 */
class RequestBodyTest extends AbstractControllerTest
{
    private static function uuid(int $i): string
    {
        return Uuid::fromInteger($i)->toString();
    }

    public static function invalidBodies(): array
    {
        $user = '/api/users/'.self::uuid(1);
        $clan = '/api/clans/'.self::uuid(1001);
        $json = 'application/json';

        return [
            'no content type' => ['PATCH', $user, null, '{"nickname": "x"}', Response::HTTP_UNSUPPORTED_MEDIA_TYPE],
            // (the test client always sends a content type for POST, so "no content type" can only be tested with PATCH)
            'form content type, create' => ['POST', '/api/users', 'application/x-www-form-urlencoded', '{"nickname": "x"}', Response::HTTP_BAD_REQUEST],
            'unsupported format' => ['PATCH', $user, 'text/plain', '{"nickname": "x"}', Response::HTTP_BAD_REQUEST],
            'malformed json' => ['PATCH', $user, $json, '{"nickname":', Response::HTTP_BAD_REQUEST],
            'empty body' => ['PATCH', $user, $json, '', Response::HTTP_BAD_REQUEST],
            'extra attribute, update user' => ['PATCH', $user, $json, '{"nickname": "x", "foo": 1}', Response::HTTP_BAD_REQUEST],
            'extra attribute, update clan' => ['PATCH', $clan, $json, '{"description": "x", "foo": 1}', Response::HTTP_BAD_REQUEST],
            'extra attribute, create user' => ['POST', '/api/users', $json, '{"email": "a@b.c", "password": "secret1", "nickname": "nn", "foo": 1}', Response::HTTP_BAD_REQUEST],
            'extra attribute, authorize' => ['POST', '/api/users/authorize', $json, '{"name": "x", "secret": "y", "foo": 1}', Response::HTTP_BAD_REQUEST],
            'malformed json, search' => ['POST', '/api/users/search', $json, '[1,', Response::HTTP_BAD_REQUEST],
            'empty body, add member' => ['POST', "$clan/users", $json, '', Response::HTTP_BAD_REQUEST],
            'invalid uuid, add member' => ['POST', "$clan/users", $json, '{"uuid": "nope"}', Response::HTTP_BAD_REQUEST],
        ];
    }

    /**
     * @dataProvider invalidBodies
     */
    public function testInvalidBodyIsRejected(string $method, string $uri, ?string $contentType, string $body, int $expectedStatus)
    {
        $this->client->request($method, $uri, [], [], $contentType === null ? [] : ['CONTENT_TYPE' => $contentType], $body);
        $response = $this->client->getResponse();
        $this->assertEquals($expectedStatus, $response->getStatusCode());
        $this->assertEquals("application/json", $response->headers->get('Content-Type'));
        $this->assertJson($response->getContent());
    }
}
