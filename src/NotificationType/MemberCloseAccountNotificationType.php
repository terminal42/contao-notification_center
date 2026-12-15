<?php

declare(strict_types=1);

namespace Terminal42\NotificationCenterBundle\NotificationType;

use Terminal42\NotificationCenterBundle\Token\Definition\AnythingTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\EmailTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\Factory\TokenDefinitionFactoryInterface;
use Terminal42\NotificationCenterBundle\Token\Definition\TextTokenDefinition;

class MemberCloseAccountNotificationType implements NotificationTypeInterface
{
    public const NAME = 'member_close_account';

    public function __construct(private readonly TokenDefinitionFactoryInterface $factory)
    {
    }

    public function getName(): string
    {
        return self::NAME;
    }

    public function getTokenDefinitions(): array
    {
        return [
            $this->factory->create(EmailTokenDefinition::class, 'recipient_email', 'member_close_account.recipient_email'),
            $this->factory->create(TextTokenDefinition::class, 'close_account_mode', 'member_close_account.close_account_mode'),
            $this->factory->create(AnythingTokenDefinition::class, 'member_*', 'member_close_account.member_*'),
            $this->factory->create(AnythingTokenDefinition::class, 'member_raw_*', 'member_close_account.member_raw_*'),
        ];
    }
}
