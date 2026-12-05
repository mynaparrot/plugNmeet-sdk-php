<?php

namespace Mynaparrot\Plugnmeet\Tests\Unit;

use Exception;
use Mynaparrot\Plugnmeet\HttpClientInterface;
use Mynaparrot\Plugnmeet\PlugNmeet;
use Mynaparrot\PlugnmeetProto\CreatePollReq;
use Mynaparrot\PlugnmeetProto\CreateRoomReq;
use Mynaparrot\PlugnmeetProto\GenerateTokenReq;
use PHPUnit\Framework\TestCase;

class ErrorMsgKeyTest extends TestCase
{
    private function failingClient(string $body): HttpClientInterface
    {
        return new class($body) implements HttpClientInterface {
            public function __construct(private string $body)
            {
            }

            public function post(string $url, string $body, array $headers = []): string
            {
                throw new Exception($this->body);
            }

            public function uploadFile(string $url, array $multipart, array $headers = []): string
            {
                throw new Exception($this->body);
            }
        };
    }

    private function successfulClient(string $body): HttpClientInterface
    {
        return new class($body) implements HttpClientInterface {
            public function __construct(private string $body)
            {
            }

            public function post(string $url, string $body, array $headers = []): string
            {
                return $this->body;
            }

            public function uploadFile(string $url, array $multipart, array $headers = []): string
            {
                return $this->body;
            }
        };
    }

    public function testCreateRoomKeepsMsgKeyOnFailure(): void
    {
        $sdk = new PlugNmeet(
            'https://example.test',
            'key',
            'secret',
            60,
            true,
            $this->failingClient(
                '{"status":false,"msg":"The meeting is full.","status_code":4,'
                . '"msg_key":"notifications.max-num-participates-exceeded"}'
            )
        );

        $res = $sdk->createRoom(new CreateRoomReq());

        $this->assertFalse($res->getStatus());
        $this->assertSame('The meeting is full.', $res->getMsg());
        $this->assertSame('notifications.max-num-participates-exceeded', $res->getMsgKey());
        $this->assertSame(4, $res->getStatusCode());
    }

    public function testGetJoinTokenKeepsMsgKeyOnFailure(): void
    {
        $sdk = new PlugNmeet(
            'https://example.test',
            'key',
            'secret',
            60,
            true,
            $this->failingClient(
                '{"status":false,"msg":"Not allowed.","status_code":2,'
                . '"msg_key":"notifications.you-are-blocked"}'
            )
        );

        $res = $sdk->getJoinToken(new GenerateTokenReq());

        $this->assertFalse($res->getStatus());
        $this->assertSame('notifications.you-are-blocked', $res->getMsgKey());
    }

    public function testCreatePollKeepsMsgKeyOnFailure(): void
    {
        $sdk = new PlugNmeet(
            'https://example.test',
            'key',
            'secret',
            60,
            true,
            $this->failingClient(
                '{"status":false,"msg":"Bad poll.","msg_key":"polls.errors.question-required"}'
            )
        );

        $res = $sdk->createPoll(new CreatePollReq());

        $this->assertFalse($res->getStatus());
        $this->assertSame('polls.errors.question-required', $res->getMsgKey());
    }

    public function testSuccessResponseIsUnchanged(): void
    {
        $sdk = new PlugNmeet(
            'https://example.test',
            'key',
            'secret',
            60,
            true,
            $this->successfulClient('{"status":true,"msg":"success"}')
        );

        $res = $sdk->createRoom(new CreateRoomReq());

        $this->assertTrue($res->getStatus());
        $this->assertSame('success', $res->getMsg());
        $this->assertSame('', $res->getMsgKey());
    }
}
