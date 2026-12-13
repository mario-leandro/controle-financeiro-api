<?php

namespace Src\Services;

use Src\Integrations\Pluggy\PluggyClient;

class BankConnectionService
{
    public function __construct(
        private PluggyClient $pluggyClient
    ) {}

    public function GetConnectToken(int $userId): string
    {
        return $this->pluggyClient->ConnectToken($userId);
    }
}
