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
     * @param iterable<Contact> $contacts
     * @throws ForbiddenHttpException
     */
    public function ensureAllowed(iterable $contacts): void
    {
        foreach ($contacts as $contact) {
            if (!$this->identity->allowsEmailManagement($contact)) {
                throw new ForbiddenHttpException($this->refusalMessage);
            }
        }
    }
}
