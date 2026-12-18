<?php

declare(strict_types=1);

namespace hipanel\modules\client\logic;

use hipanel\modules\client\models\Contact;

/**
 * What the panel must leave to an external identity service, when users sign in through one.
 */
final readonly class ExternalIdentity
{
    private const string EMPLOYEE_TYPE = 'employee';

    /** The API refuses to change what the identity service manages with an error containing this. */
    private const string API_REFUSAL = 'managed by the identity provider';

    public function __construct(private bool $isEnabled)
    {
    }

    public function allowsCredentialsManagement(): bool
    {
        return !$this->isEnabled;
    }

    /**
     * @return string|false the permission an action changing credentials needs, false when nobody may use it
     */
    public function credentialsActionPermission(string $permission): string|false
    {
        return $this->allowsCredentialsManagement() ? $permission : false;
    }

    public function allowsLoginIpRestrictionsManagement(): bool
    {
        return !$this->isEnabled;
    }

    /**
     * hiam signs the user in when confirming the user's own email; with an external identity service there is no hiam.
     */
    public function confirmsOwnEmailThroughHiam(): bool
    {
        return !$this->isEnabled;
    }

    public function allowsEmailManagement(Contact $contact): bool
    {
        return !$this->isEnabled || !$this->isSynchronizedMainContact($contact);
    }

    /**
     * Whose email it is cannot be told without the contact.
     */
    public function allowsEmailManagementOfUnreadContact(): bool
    {
        return !$this->isEnabled;
    }

    public function isApiRefusal(string $apiError): bool
    {
        return str_contains($apiError, self::API_REFUSAL);
    }

    private function isSynchronizedMainContact(Contact $contact): bool
    {
        return $contact->id !== null
            && (string) $contact->id === (string) $contact->client_id
            && $contact->client_type !== self::EMPLOYEE_TYPE;
    }
}
