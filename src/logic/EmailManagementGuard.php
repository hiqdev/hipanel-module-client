<?php

declare(strict_types=1);

namespace hipanel\modules\client\logic;

use hipanel\modules\client\models\Contact;
use yii\web\ForbiddenHttpException;

/**
 * The panel hides the email confirmation buttons for an email the identity service owns;
 * this refuses a direct or old request for such an email before it reaches the API.
 */
final readonly class EmailManagementGuard
{
    public function __construct(private ExternalIdentity $identity, private string $refusalMessage)
    {
    }

    /**
     * @param list<int|string> $contactIds the contacts of the request
     * @param callable(list<int|string>): iterable<Contact> $findContacts finds the contacts by these ids
     * @throws ForbiddenHttpException
     */
    public function ensureAllowed(array $contactIds, callable $findContacts): void
    {
        if ($this->identity->allowsEmailManagementOfAnyContact()) {
            return;
        }
        $unread = array_flip(array_map('strval', $contactIds));
        foreach ($findContacts($contactIds) as $contact) {
            if (!$this->identity->allowsEmailManagement($contact)) {
                $this->refuse();
            }
            unset($unread[(string) $contact->id]);
        }
        if ($unread !== []) {
            $this->refuse();
        }
    }

    /**
     * @throws ForbiddenHttpException
     */
    private function refuse(): never
    {
        throw new ForbiddenHttpException($this->refusalMessage);
    }
}
