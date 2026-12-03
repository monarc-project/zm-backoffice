<?php declare(strict_types=1);

namespace MonarcBackOfficeTests\Unit\Controller;

use Doctrine\ORM\EntityNotFoundException;
use Laminas\View\Model\JsonModel;
use Monarc\BackOffice\Controller\ApiAdminPasswordsController;
use Monarc\Core\Service\PasswordService;
use PHPUnit\Framework\TestCase;

// Test the working source even when the application installs a released module.
require_once dirname(__DIR__, 3) . '/src/Controller/ApiAdminPasswordsController.php';

/** @covers \Monarc\BackOffice\Controller\ApiAdminPasswordsController */
class PasswordResetControllerTest extends TestCase
{
    /** @dataProvider existingAndUnknownAccounts */
    public function testExistingAndUnknownAccountsReceiveTheSameAcknowledgement(
        string $email,
        ?EntityNotFoundException $failure
    ): void {
        $service = $this->createMock(PasswordService::class);
        $request = $service->expects(self::once())->method('passwordForgotten')->with($email);
        if ($failure !== null) {
            $request->willThrowException($failure);
        }
        $service->expects(self::never())->method('newPasswordByToken');

        $response = (new ApiAdminPasswordsController($service))->create(['email' => $email]);

        self::assertInstanceOf(JsonModel::class, $response);
        self::assertSame(['status' => 'ok'], $response->getVariables());
    }

    public static function existingAndUnknownAccounts(): array
    {
        return [
            'existing account' => ['existing@example.org', null],
            'unknown account' => ['missing@example.org', new EntityNotFoundException('User does not exist')],
        ];
    }

    public function testOtherResetFailuresStillReturnTheGenericError(): void
    {
        $service = $this->createMock(PasswordService::class);
        $service->expects(self::once())->method('passwordForgotten')->with('existing@example.org')
            ->willThrowException(new \RuntimeException('Internal SMTP failure'));

        $this->expectException(\Exception::class);
        $this->expectExceptionCode(422);
        $this->expectExceptionMessage('Password reset error occurred. Please try again later.');

        (new ApiAdminPasswordsController($service))->create(['email' => 'existing@example.org']);
    }
}
