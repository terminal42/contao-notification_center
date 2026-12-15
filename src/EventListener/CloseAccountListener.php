<?php

declare(strict_types=1);

namespace Terminal42\NotificationCenterBundle\EventListener;

use Codefog\HasteBundle\Formatter;
use Contao\CoreBundle\DataContainer\PaletteManipulator;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Event\CloseAccountEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Terminal42\NotificationCenterBundle\Exception\Parcel\CouldNotCreateParcelException;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\NotificationType\MemberCloseAccountNotificationType;

class CloseAccountListener
{
    public function __construct(
        private readonly NotificationCenter $notificationCenter,
        private readonly Formatter $formatter,
        private readonly LoggerInterface|null $logger,
    ) {
    }

    #[AsHook('loadDataContainer')]
    public function onLoadDataContainer(string $table): void
    {
        if ('tl_content' !== $table || !isset($GLOBALS['TL_DCA'][$table]['palettes']['close_account'])) {
            return;
        }

        PaletteManipulator::create()
            ->addField('nc_notification', 'config_legend', PaletteManipulator::POSITION_APPEND)
            ->applyToPalette('close_account', $table)
        ;

        $GLOBALS['TL_DCA'][$table]['fields']['nc_notification'] = [
            'inputType' => 'select',
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'clr w50'],
            'sql' => ['type' => 'integer', 'default' => 0, 'unsigned' => true],
        ];
    }

    /**
     * @return array<int, string>
     */
    #[AsCallback(table: 'tl_content', target: 'fields.nc_notification.options')]
    public function onNotificationOptions(): array
    {
        return $this->notificationCenter->getNotificationsForNotificationType(MemberCloseAccountNotificationType::NAME);
    }

    #[AsEventListener]
    public function onCloseAccount(CloseAccountEvent $event): void
    {
        $content = $event->getContentModel();
        $notificationId = (int) $content->nc_notification;
        $mode = $content->reg_close;

        if ($notificationId <= 0 || !\in_array($mode, ['close_deactivate', 'close_delete'], true)) {
            return;
        }

        $member = $event->getMember();

        $tokens = [
            'recipient_email' => $member->email,
            'close_account_mode' => $mode,
        ];

        foreach ($member->row() as $field => $value) {
            $tokens['member_'.$field] = $this->formatter->dcaValue('tl_member', $field, $value);
            $tokens['member_raw_'.$field] = $value;
        }

        try {
            $this->notificationCenter->sendNotification($notificationId, $tokens);
        } catch (CouldNotCreateParcelException $exception) {
            $this->logger?->error($exception->getMessage(), ['exception' => $exception]);
        }
    }
}
