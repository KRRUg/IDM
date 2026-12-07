<?php

namespace App\Tests;

use Ramsey\Uuid\Uuid;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every entity in a route (#[MapEntity] / #[MapRequestBody(populate: ...)]) must resolve to 404
 * when it does not exist, including the second entity of nested routes.
 */
class EntityNotFoundTest extends AbstractControllerTest
{
    private const MISSING = 999999;
    private const USER = 1;
    private const HIDDEN_USER = 42; // "ghost" fixture, hidden by the userFilter
    private const CLAN = 1001;

    private static function uuid(int $i): string
    {
        return Uuid::fromInteger($i)->toString();
    }

    public static function routesWithMissingEntity(): array
    {
        $missing = self::uuid(self::MISSING);
        $user = self::uuid(self::USER);
        $clan = self::uuid(self::CLAN);
        $member = '{"uuid": "'.$user.'"}';

        return [
            'get user' => ['GET', "/api/users/$missing"],
            'get hidden user' => ['GET', '/api/users/'.self::uuid(self::HIDDEN_USER)],
            'get clans of user' => ['GET', "/api/users/$missing/clans"],
            'get clan of user, user missing' => ['GET', "/api/users/$missing/clans/$clan"],
            'get clan of user, clan missing' => ['GET', "/api/users/$user/clans/$missing"],
            'patch user' => ['PATCH', "/api/users/$missing", '{"nickname": "x"}'],

            'get clan' => ['GET', "/api/clans/$missing"],
            'patch clan' => ['PATCH', "/api/clans/$missing", '{"description": "x"}'],
            'delete clan' => ['DELETE', "/api/clans/$missing"],
            'get clan members' => ['GET', "/api/clans/$missing/users"],
            'get clan admins' => ['GET', "/api/clans/$missing/admins"],
            'add member, clan missing' => ['POST', "/api/clans/$missing/users", $member],
            'add admin, clan missing' => ['POST', "/api/clans/$missing/admins", $member],
            'get member, clan missing' => ['GET', "/api/clans/$missing/users/$user"],
            'get member, user missing' => ['GET', "/api/clans/$clan/users/$missing"],
            'get admin, clan missing' => ['GET', "/api/clans/$missing/admins/$user"],
            'get admin, user missing' => ['GET', "/api/clans/$clan/admins/$missing"],
            'remove member, clan missing' => ['DELETE', "/api/clans/$missing/users/$user"],
            'remove member, user missing' => ['DELETE', "/api/clans/$clan/users/$missing"],
            'remove admin, clan missing' => ['DELETE', "/api/clans/$missing/admins/$user"],
            'remove admin, user missing' => ['DELETE', "/api/clans/$clan/admins/$missing"],
        ];
    }

    /**
     * @dataProvider routesWithMissingEntity
     */
    public function testMissingEntityReturnsNotFound(string $method, string $uri, ?string $body = null)
    {
        $this->client->request($method, $uri, [], [], $body === null ? [] : ['CONTENT_TYPE' => 'application/json'], $body);
        $response = $this->client->getResponse();
        $this->assertEquals(Response::HTTP_NOT_FOUND, $response->getStatusCode());
        $this->assertEquals("application/json", $response->headers->get('Content-Type'));
        $this->assertJson($response->getContent());
    }
}
