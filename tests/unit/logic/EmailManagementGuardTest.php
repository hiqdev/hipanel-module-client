<?php

declare(strict_types=1);

namespace hipanel\modules\client\tests\unit\logic;

use hipanel\modules\client\logic\EmailManagementGuard;
use hipanel\modules\client\logic\ExternalIdentity;
use hipanel\modules\client\models\Contact;
use PHPUnit\Framework\TestCase;
use yii\web\ForbiddenHttpException;

final class EmailManagementGuardTest extends TestCase
{
    private const int CLIENT_ID = 1001;
    private const int OTHER_CONTACT_ID = 1002;
    private const string REFUSAL = 'This email is managed by the identity service';

    public function testExternalIdentityRefusesMainContactOfClient(): void
    {
        $guard = new EmailManagementGuard(new ExternalIdentity(true), self::REFUSAL);

        $this->expectException(ForbiddenHttpException::class);
        $this->expectExceptionMessage(self::REFUSAL);

        $guard->ensureAllowed([self::CLIENT_ID], fn (): array => [$this->contact(self::CLIENT_ID, 'client')]);
    }

    public function testExternalIdentityRefusesWhenAnyOfContactsIsMainContactOfClient(): void
    {
        $guard = new EmailManagementGuard(new ExternalIdentity(true), self::REFUSAL);

        $this->expectException(ForbiddenHttpException::class);

        $guard->ensureAllowed([self::OTHER_CONTACT_ID, self::CLIENT_ID], fn (): array => [
            $this->contact(self::OTHER_CONTACT_ID, 'client'),
            $this->contact(self::CLIENT_ID, 'client'),
        ]);
    }

    public function testExternalIdentityAllowsOtherContactsAndEmployees(): void
    {
        $guard = new EmailManagementGuard(new ExternalIdentity(true), self::REFUSAL);

        $guard->ensureAllowed([self::OTHER_CONTACT_ID, self::CLIENT_ID], fn (): array => [
            $this->contact(self::OTHER_CONTACT_ID, 'client'),
            $this->contact(self::CLIENT_ID, 'employee'),
        ]);

        $this->addToAssertionCount(1);
    }

    public function testExternalIdentityRefusesContactThatWasNotFound(): void
    {
        $guard = new EmailManagementGuard(new ExternalIdentity(true), self::REFUSAL);

        $this->expectException(ForbiddenHttpException::class);

        $guard->ensureAllowed([self::OTHER_CONTACT_ID, self::CLIENT_ID], fn (): array => [$this->contact(self::OTHER_CONTACT_ID, 'client')]);
    }

    public function testLocalIdentityDoesNotLookContactsUp(): void
    {
        $guard = new EmailManagementGuard(new ExternalIdentity(false), self::REFUSAL);
        $lookedUp = false;

        $guard->ensureAllowed([self::CLIENT_ID], static function () use (&$lookedUp): array {
            $lookedUp = true;

            return [];
        });

        $this->assertFalse($lookedUp);
    }

    public function testLocalIdentityAllowsMainContactOfClient(): void
    {
        $guard = new EmailManagementGuard(new ExternalIdentity(false), self::REFUSAL);

        $guard->ensureAllowed([self::CLIENT_ID], fn (): array => [$this->contact(self::CLIENT_ID, 'client')]);

        $this->addToAssertionCount(1);
    }

    private function contact(int $id, string $clientType): Contact
    {
        $attributes = ['id' => $id, 'client_id' => self::CLIENT_ID, 'client_type' => $clientType];
        $contact = $this->createStub(Contact::class);
        $contact->method('__get')->willReturnCallback(static fn (string $name) => $attributes[$name] ?? null);

        return $contact;
    }
}
