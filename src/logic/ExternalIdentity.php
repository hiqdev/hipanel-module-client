<?php

declare(strict_types=1);

namespace hipanel\modules\client\logic;

use hipanel\modules\client\models\Contact;

/**
 * When users sign in through an external identity service, that service owns their password,
 * second factor, panel login IP restrictions and email: the panel must not offer to change or confirm them.
 * Employees are excluded: their contact data is kept in the panel.
 */
final readonly class ExternalIdentity
{
    private const string EMPLOYEE_TYPE = 'employee';

    public function __construct(private bool $isEnabled)
    {
    }

    public function allowsCredentialsManagement(): bool
    {
        return !$this->isEnabled;
    }

    public function allowsLoginIpRestrictionsManagement(): bool
    {
        return !$this->isEnabled;
    }

    /**
     * Without an external identity service the user's own email is confirmed by hiam, which signs the user in;
     * with one, hiam is not there, so the panel confirms the email of a contact it manages itself (an employee).
     */
    public function confirmsOwnEmailThroughHiam(): bool
    {
        return !$this->isEnabled;
    }

    public function allowsEmailManagement(Contact $contact): bool
    {
        return !$this->isEnabled || !$this->isSynchronizedMainContact($contact);
    }

    private function isSynchronizedMainContact(Contact $contact): bool
    {
        return $contact->id !== null
            && (string) $contact->id === (string) $contact->client_id
            && $contact->client_type !== self::EMPLOYEE_TYPE;
    }
}
