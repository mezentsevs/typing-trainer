<?php

namespace Tests\Traits\Assertions;

use Tests\Traits\Constants\WithAuthConstants;

trait WithAuthAssertions
{
    use WithAuthConstants, WithResponseAssertions;

    protected function assertRegistrationSuccess(): static
    {
        $this->assertStatusWithJsonStructure(201, [
            'user' => self::REGISTER_RESPONSE_USER_JSON_STRUCTURE,
            'token',
        ]);

        return $this;
    }

    protected function assertLoginSuccess(): static
    {
        $this->assertStatusWithJsonStructure(200, [
            'user' => self::LOGIN_RESPONSE_USER_JSON_STRUCTURE,
            'token',
        ]);

        return $this;
    }

    protected function assertLogoutSuccess(): static
    {
        $this->assertStatusWithMessage(200, 'Logged out');

        return $this;
    }
}
