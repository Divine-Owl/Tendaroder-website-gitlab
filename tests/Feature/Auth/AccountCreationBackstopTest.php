<?php

namespace Tests\Feature\Auth;

use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Requests\Manager\StoreStaffRequest;
use App\Http\Requests\Owner\StoreManagerRequest;
use App\Http\Requests\Owner\StoreWebManagerRequest;
use Exception;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use PDOException;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Tests\TestCase;

/**
 * The unique-index backstop of the four account-creation forms.
 *
 * The database index is the last line of defence: two simultaneous
 * creations of the same account both pass the form's `unique` rule, and
 * only the index can stop the second one. The framework names the index
 * that rejected the insert — `UniqueConstraintViolationException::$index` —
 * and the forms read that structured value. The message scan stays as the
 * fallback for a driver that does not fill the property in.
 */
class AccountCreationBackstopTest extends TestCase
{
    use RefreshDatabase;

    /**
     * The four account-creation requests, with the route each one returns
     * to when it turns a duplicate into a validation error.
     *
     * @return array<string, array{0: class-string<Request>, 1: string}>
     */
    public static function accountCreationRequests(): array
    {
        return [
            'register' => [RegisterRequest::class, 'register'],
            'staff' => [StoreStaffRequest::class, 'manager.staff.create'],
            'manager' => [StoreManagerRequest::class, 'owner.managers.create'],
            'web manager' => [StoreWebManagerRequest::class, 'owner.web-manager.create'],
        ];
    }

    #[DataProvider('accountCreationRequests')]
    public function test_the_email_index_is_read_from_the_structured_exception(string $class, string $route): void
    {
        $request = $this->accountCreationRequest($class);

        $exception = $this->uniqueConstraintException('users_email_unique');

        try {
            $request->failOnDuplicate($exception);

            $this->fail('The duplicate was not turned into a validation error.');
        } catch (ValidationException $validation) {
            $this->assertArrayHasKey('email', $validation->errors());
            $this->assertSame(['Email sudah terdaftar'], $validation->errors()['email']);
            // The failure returns to the form that produced it.
            $this->assertSame(route($route), $validation->redirectTo);
        }
    }

    #[DataProvider('accountCreationRequests')]
    public function test_the_phone_index_is_read_from_the_structured_exception(string $class, string $route): void
    {
        $request = $this->accountCreationRequest($class);

        $exception = $this->uniqueConstraintException('users_telepon_unique');

        try {
            $request->failOnDuplicate($exception);

            $this->fail('The duplicate was not turned into a validation error.');
        } catch (ValidationException $validation) {
            $this->assertArrayHasKey('telepon', $validation->errors());
            $this->assertSame(['Nomor telepon sudah terdaftar'], $validation->errors()['telepon']);
        }
    }

    #[DataProvider('accountCreationRequests')]
    public function test_the_index_named_in_the_message_is_the_fallback(string $class, string $route): void
    {
        $request = $this->accountCreationRequest($class);

        // A driver that does not fill the structured property still names
        // the index in its message: the scan stays as the fallback.
        $exception = new UniqueConstraintViolationException(
            'mysql',
            'insert into `users` (`email`, `telepon`) values (?, ?)',
            [],
            new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry for key 'users.users_email_unique'"),
        );

        $code = new ReflectionProperty(Exception::class, 'code');
        $code->setValue($exception, '23000');

        try {
            $request->failOnDuplicate($exception);

            $this->fail('The duplicate was not turned into a validation error.');
        } catch (ValidationException $validation) {
            $this->assertArrayHasKey('email', $validation->errors());
            $this->assertSame(['Email sudah terdaftar'], $validation->errors()['email']);
        }
    }

    #[DataProvider('accountCreationRequests')]
    public function test_a_unique_violation_on_another_index_is_rethrown_unchanged(string $class, string $route): void
    {
        $request = $this->accountCreationRequest($class);

        $exception = $this->uniqueConstraintException('PRIMARY');

        try {
            $request->failOnDuplicate($exception);

            $this->fail('The database failure was swallowed.');
        } catch (UniqueConstraintViolationException $rethrown) {
            $this->assertSame($exception, $rethrown);
        }
    }

    #[DataProvider('accountCreationRequests')]
    public function test_a_failure_that_is_not_an_integrity_violation_is_rethrown_unchanged(string $class, string $route): void
    {
        $request = $this->accountCreationRequest($class);

        $exception = new UniqueConstraintViolationException(
            'mysql',
            'insert into `users` (`email`) values (?)',
            [],
            new PDOException('Data too long for column `email`'),
        );

        // The SQLSTATE is not an integrity violation, so the backstop never
        // claims it: a data error must not look like a duplicate.
        $code = new ReflectionProperty(Exception::class, 'code');
        $code->setValue($exception, '22001');

        try {
            $request->failOnDuplicate($exception);

            $this->fail('The database failure was swallowed.');
        } catch (UniqueConstraintViolationException $rethrown) {
            $this->assertSame($exception, $rethrown);
        }
    }

    /**
     * The account-creation request, wired to the session and the redirector
     * it needs to flash the failure keys.
     *
     * @param  class-string<Request>  $class
     */
    private function accountCreationRequest(string $class): Request
    {
        /** @var Request $request */
        $request = $class::create('/account', 'POST', []);

        $request->setContainer(app());
        $request->setRedirector(app('redirect'));
        $request->setLaravelSession(app('session.store'));

        return $request;
    }

    /**
     * A unique-constraint violation whose message names no index.
     *
     * The message deliberately carries no index name: only the structured
     * `index` property can map the violation to the field it belongs to.
     */
    private function uniqueConstraintException(string $index): UniqueConstraintViolationException
    {
        $exception = new UniqueConstraintViolationException(
            'mysql',
            'insert into `users` (`email`, `telepon`) values (?, ?)',
            [],
            new PDOException('SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry'),
        );

        $exception->setIndex($index);

        // The SQLSTATE of an integrity-constraint violation (MariaDB).
        $code = new ReflectionProperty(Exception::class, 'code');
        $code->setValue($exception, '23000');

        return $exception;
    }
}
