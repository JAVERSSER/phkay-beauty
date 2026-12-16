<?php

namespace App\Enums;

/** Other sites a customer can log in with. They can also use their phone. */
enum LoginProvider: string
{
    case Telegram = 'telegram';
    case Google = 'google';

    /** The users column holding the account id at this provider. */
    public function column(): string
    {
        return $this->value.'_id';
    }

    public function isConfigured(): bool
    {
        return filled(config("services.{$this->value}.client_id"))
            && filled(config("services.{$this->value}.client_secret"));
    }
}
