<?php

declare(strict_types=1);

namespace Terminal42\NotificationCenterBundle\Test\EventListener;

use Codefog\HasteBundle\Formatter;
use Contao\ContentModel;
use Contao\CoreBundle\Event\CloseAccountEvent;
use Contao\MemberModel;
use Contao\TestCase\ContaoTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use Psr\Log\LoggerInterface;
use Terminal42\NotificationCenterBundle\EventListener\CloseAccountListener;
use Terminal42\NotificationCenterBundle\Exception\Parcel\CouldNotCreateParcelException;
use Terminal42\NotificationCenterBundle\NotificationCenter;
use Terminal42\NotificationCenterBundle\Receipt\ReceiptCollection;

final class CloseAccountListenerTest extends ContaoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists(CloseAccountEvent::class)) {
            $this->markTestSkipped('The Close account content element is unavailable.');
        }
    }

    #[DataProvider('closureModes')]
    public function testSendsConfiguredNotification(string $mode): void
    {
        $formatter = $this->createStub(Formatter::class);
        $formatter
            ->method('dcaValue')
            ->willReturnMap([
                ['tl_member', 'email', 'member@example.com', null, 'member@example.com'],
                ['tl_member', 'firstname', 'Jane', null, 'Jane'],
            ])
        ;

        $notificationCenter = $this->createMock(NotificationCenter::class);
        $notificationCenter
            ->expects($this->once())
            ->method('sendNotification')
            ->with(
                42,
                [
                    'recipient_email' => 'member@example.com',
                    'close_account_mode' => $mode,
                    'member_email' => 'member@example.com',
                    'member_raw_email' => 'member@example.com',
                    'member_firstname' => 'Jane',
                    'member_raw_firstname' => 'Jane',
                ],
            )
            ->willReturn(new ReceiptCollection())
        ;

        (new CloseAccountListener($notificationCenter, $formatter, null))->onCloseAccount($this->createEvent(42, $mode));
    }

    /**
     * @return iterable<array{string}>
     */
    public static function closureModes(): iterable
    {
        yield 'deactivate' => ['close_deactivate'];
        yield 'delete' => ['close_delete'];
    }

    public function testSkipsUnconfiguredNotification(): void
    {
        $notificationCenter = $this->createMock(NotificationCenter::class);
        $notificationCenter
            ->expects($this->never())
            ->method('sendNotification')
        ;

        (new CloseAccountListener($notificationCenter, $this->createStub(Formatter::class), null))
            ->onCloseAccount($this->createEvent(0, 'close_delete'))
        ;
    }

    public function testMissingNotificationDoesNotInterruptClosure(): void
    {
        $exception = CouldNotCreateParcelException::becauseOfNonExistentNotification(42);

        $notificationCenter = $this->createStub(NotificationCenter::class);
        $notificationCenter
            ->method('sendNotification')
            ->willThrowException($exception)
        ;

        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->once())
            ->method('error')
            ->with($exception->getMessage(), ['exception' => $exception])
        ;

        (new CloseAccountListener($notificationCenter, $this->createStub(Formatter::class), $logger))
            ->onCloseAccount($this->createEvent(42, 'close_delete'))
        ;
    }

    private function createEvent(int $notificationId, string $mode): CloseAccountEvent
    {
        $member = $this->createClassWithPropertiesStub(MemberModel::class, [
            'email' => 'member@example.com',
            'firstname' => 'Jane',
        ]);

        $content = $this->createClassWithPropertiesStub(ContentModel::class, [
            'nc_notification' => $notificationId,
            'reg_close' => $mode,
        ]);

        return new CloseAccountEvent($member, $content);
    }
}
