<?php

declare(strict_types=1);

namespace hipanel\modules\client\tests\unit\logic;

use hipanel\modules\client\logic\ExternalIdentity;
use hipanel\modules\client\models\Contact;
use PHPUnit\Framework\TestCase;

final class ExternalIdentityTest extends TestCase
{
    private const int CLIENT_ID = 1001;
    private const int OTHER_CONTACT_ID = 1002;
    private const string PERMISSION = 'client.set-tmp-pwd';

    public function testLocalIdentityAllowsEverything(): void
    {
        $identity = new ExternalIdentity(false);

        $this->assertTrue($identity->allowsCredentialsManagement());
        $this->assertTrue($identity->allowsLoginIpRestrictionsManagement());
        $this->assertTrue($identity->allowsEmailManagement($this->contact(self::CLIENT_ID, 'client')));
    }

    public function testLocalIdentityConfirmsOwnEmailThroughHiam(): void
    {
        $this->assertTrue((new ExternalIdentity(false))->confirmsOwnEmailThroughHiam());
    }

    public function testExternalIdentityConfirmsOwnEmailInThePanel(): void
    {
        $this->assertFalse((new ExternalIdentity(true))->confirmsOwnEmailThroughHiam());
    }

    public function testExternalIdentityForbidsCredentialsManagement(): void
    {
        $this->assertFalse((new ExternalIdentity(true))->allowsCredentialsManagement());
    }

    public function testLocalIdentityKeepsThePermissionOfCredentialsActions(): void
    {
        $identity = new ExternalIdentity(false);

        $this->assertSame(self::PERMISSION, $identity->credentialsActionPermission(self::PERMISSION));
    }

    public function testExternalIdentityLetsNobodyUseCredentialsActions(): void
    {
        $identity = new ExternalIdentity(true);

        $this->assertFalse($identity->credentialsActionPermission(self::PERMISSION));
    }

    public function testApiRefusalOfEmailManagedByTheIdentityProviderIsRecognized(): void
    {
        $identity = new ExternalIdentity(true);

        $this->assertTrue($identity->isApiRefusal('email is managed by the identity provider'));
        $this->assertFalse($identity->isApiRefusal('wrong confirm token'));
    }

    public function testExternalIdentityForbidsLoginIpRestrictionsManagement(): void
    {
        $this->assertFalse((new ExternalIdentity(true))->allowsLoginIpRestrictionsManagement());
    }

    public function testExternalIdentityForbidsEmailManagementOfClientMainContact(): void
    {
        $identity = new ExternalIdentity(true);

        $this->assertFalse($identity->allowsEmailManagement($this->contact(self::CLIENT_ID, 'client')));
    }

    public function testExternalIdentityAllowsEmailManagementOfOtherContacts(): void
    {
        $identity = new ExternalIdentity(true);

        $this->assertTrue($identity->allowsEmailManagement($this->contact(self::OTHER_CONTACT_ID, 'client')));
    }

    public function testExternalIdentityAllowsEmailManagementOfEmployeeMainContact(): void
    {
        $identity = new ExternalIdentity(true);

        $this->assertTrue($identity->allowsEmailManagement($this->contact(self::CLIENT_ID, 'employee')));
    }

    public function testExternalIdentityAllowsEmailOfContactBeingCreated(): void
    {
        $identity = new ExternalIdentity(true);

        $this->assertTrue($identity->allowsEmailManagement($this->contact(null, 'client')));
    }

    private function contact(?int $id, string $clientType): Contact
    {
        $attributes = ['id' => $id, 'client_id' => self::CLIENT_ID, 'client_type' => $clientType];
        $contact = $this->createStub(Contact::class);
        $contact->method('__get')->willReturnCallback(static fn (string $name) => $attributes[$name] ?? null);

        return $contact;
    }
}
