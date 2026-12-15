<?php
/**
 * Client module for HiPanel
 *
 * @link      https://github.com/hiqdev/hipanel-module-client
 * @package   hipanel-module-client
 * @license   BSD-3-Clause
 * @copyright Copyright (c) 2015-2019, HiQDev (http://hiqdev.com/)
 */

namespace hipanel\modules\client;

use hipanel\modules\client\logic\ExternalIdentity;

class Module extends \hipanel\base\Module
{
    public bool $userCreationIsDisabled = false;
    public bool $twoFactorAuth = true;
    public bool $identityManagedExternally = false;

    public function getExternalIdentity(): ExternalIdentity
    {
        return new ExternalIdentity($this->identityManagedExternally);
    }
}
