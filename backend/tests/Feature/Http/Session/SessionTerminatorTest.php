<?php

namespace Tests\Feature\Http\Session;

use App\Http\Session\SessionTerminator;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestDox;
use Tests\TestCase;

class SessionTerminatorTest extends TestCase
{
    #[Test]
    #[TestDox('Wipes the session data and gives the session a new id')]
    public function shouldWipeTheDataAndRenewTheId(): void
    {
        $session = $this->startedSession(['user_id' => 7]);
        $oldId = $session->getId();

        (new SessionTerminator)->terminate($this->requestWith($session));

        $this->assertFalse($session->has('user_id'));
        $this->assertNotSame($oldId, $session->getId());
    }

    #[Test]
    #[TestDox('Issues a new CSRF token so the old one cannot be reused')]
    public function shouldIssueANewCsrfToken(): void
    {
        $session = $this->startedSession();
        $oldToken = $session->token();

        (new SessionTerminator)->terminate($this->requestWith($session));

        $this->assertNotSame($oldToken, $session->token());
    }

    #[Test]
    #[TestDox('Does nothing for a request without a session')]
    public function shouldIgnoreARequestWithoutSession(): void
    {
        $request = Request::create('/api/v1/auth/logout', 'POST');

        (new SessionTerminator)->terminate($request);

        $this->assertFalse($request->hasSession());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function startedSession(array $data = []): Session
    {
        $session = $this->app->make('session')->driver();
        $session->start();
        $session->put($data);

        return $session;
    }

    private function requestWith(Session $session): Request
    {
        $request = Request::create('/api/v1/auth/logout', 'POST');
        $request->setLaravelSession($session);

        return $request;
    }
}
