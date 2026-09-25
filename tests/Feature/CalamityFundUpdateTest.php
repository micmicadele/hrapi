<?php

namespace Tests\Feature;

use App\Http\Controllers\Tasks\CalamityFundCtrl;
use App\Models\Tasks\CalamityFundEnrollment;
use App\Models\PayrollExtraction\tEmployee;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CalamityFundUpdateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.connections.sqlsrv' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::purge('sqlsrv');
        Storage::fake('local');
        $schema = Schema::connection('sqlsrv');
        $schema->create('tEmployee', function (Blueprint $table) {
            $table->integer('EmpID')->primary();
            $table->integer('BSalary');
            foreach ($this->addressFields() as $field) $table->string($field)->nullable();
        });
        $schema->create('tCfdEnrollment', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('empId');
            $table->string('request_type')->default('enrollment');
            $table->integer('status')->default(0);
            $table->integer('approved')->default(350);
            $table->timestamp('approved_at')->nullable();
            $table->text('previous_details')->nullable();
            $table->integer('addedBy')->nullable();
            foreach (['presentAddress', 'provincialAddress', 'presentAddressPhoto', 'provincialAddressPhoto'] as $field) $table->string($field)->nullable();
            foreach ($this->addressFields() as $field) $table->string($field)->nullable();
            $table->timestamps();
        });
        $schema->create('notifications', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('EmpID');
            $table->integer('transaction_id');
            $table->integer('transaction_type');
            $table->integer('status')->default(0);
            $table->string('remarks')->nullable();
            $table->timestamps();
        });
        $schema->create('tblVerifierAssignments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('module');
            $table->string('action');
            $table->boolean('active');
            $table->integer('empid');
            $table->timestamps();
        });
        DB::connection('sqlsrv')->table('tEmployee')->insert(['EmpID' => 123, 'BSalary' => 35, 'hstreet' => 'OLD STREET']);
    }

    private function addressFields(): array
    {
        return ['hunit', 'hstreet', 'hlot', 'hbuilding', 'hsubd', 'hregion', 'hprovince', 'hcity', 'hbrgy',
            'punit', 'pstreet', 'plot', 'pbuilding', 'psubd', 'pregion', 'pprovince', 'pcity', 'pbrgy'];
    }

    private function submissionController(): CalamityFundCtrl
    {
        // The projection in production uses SQL Server-specific formatting functions.
        return new class extends CalamityFundCtrl {
            protected function employeeInfoQuery() { return tEmployee::query(); }
        };
    }

    private function seedApproved(): void
    {
        CalamityFundEnrollment::create([
            'empId' => 123, 'status' => 1, 'approved' => 5,
            'hstreet' => 'OLD STREET', 'presentAddress' => 'OLD STREET',
            'provincialAddress' => 'PROVINCIAL ADDRESS',
            'presentAddressPhoto' => 'public/old-present.png',
            'provincialAddressPhoto' => 'public/old-provincial.png',
        ]);
    }

    private function updateRequest(array $overrides = []): Request
    {
        return new Request(array_merge([
            'empId' => 123, 'addedBy' => 123,
            'presentAddress' => 'NEW STREET', 'hstreet' => 'NEW STREET',
            'provincialAddress' => 'PROVINCIAL ADDRESS',
        ], $overrides));
    }

    public function test_submission_keeps_existing_photos_and_details_until_approved(): void
    {
        $this->seedApproved();
        $controller = $this->submissionController();
        $response = $controller->storeEnrollmentUpdate($this->updateRequest());
        $this->assertSame(200, $response->getStatusCode());
        $record = CalamityFundEnrollment::orderByDesc('id')->first();
        $this->assertSame('update', $record->request_type);
        $this->assertSame(0, (int) $record->status);
        $this->assertSame('OLD STREET', $record->previous_details['hstreet']);
        $this->assertSame('public/old-present.png', $record->presentAddressPhoto);
        $this->assertSame('OLD STREET', $this->employee()->hstreet);
        $current = $controller->currentEnrollment(123)->getData(true);
        $this->assertSame('OLD STREET', $current['hstreet']);
        $this->assertTrue($current['has_pending_request']);
        $this->assertSame('Enrolled', $controller->getEnrollmentStatus(123)->getData(true)['status']);
        $this->assertSame(1, DB::connection('sqlsrv')->table('notifications')->where('transaction_type', 19)->count());
    }

    public function test_second_pending_update_is_rejected(): void
    {
        $this->seedApproved();
        $this->pending();
        try {
            $this->submissionController()->storeEnrollmentUpdate($this->updateRequest());
            $this->fail('Expected a duplicate request rejection.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        $this->assertSame(2, CalamityFundEnrollment::count());
    }

    public function test_nonmember_cannot_submit_an_update(): void
    {
        DB::connection('sqlsrv')->table('tEmployee')->update(['BSalary' => 0]);
        try {
            $this->submissionController()->storeEnrollmentUpdate($this->updateRequest());
            $this->fail('Expected a membership rejection.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame(0, CalamityFundEnrollment::count());
    }

    public function test_photo_only_update_is_staged_and_approved_photo_becomes_current(): void
    {
        $this->seedApproved();
        $request = $this->updateRequest(['hstreet' => 'OLD STREET', 'presentAddress' => 'OLD STREET']);
        $request->files->set('presentAddressPhoto', UploadedFile::fake()->image('home.png'));
        $controller = $this->submissionController();
        $controller->storeEnrollmentUpdate($request);
        $record = CalamityFundEnrollment::orderByDesc('id')->first();
        Storage::disk('local')->assertExists($record->presentAddressPhoto);
        $this->assertSame('public/old-present.png', $controller->currentEnrollment(123)->getData(true)['presentAddressPhoto']);
        $this->assertSame('public/old-provincial.png', $record->provincialAddressPhoto);
        $record->update(['approved' => 5]);
        $this->act($record, 'Approved');
        $this->assertSame($record->presentAddressPhoto, $controller->currentEnrollment(123)->getData(true)['presentAddressPhoto']);
    }

    public function test_unchanged_request_is_rejected(): void
    {
        $this->seedApproved();
        try {
            $this->submissionController()->storeEnrollmentUpdate($this->updateRequest(['hstreet' => 'OLD STREET']));
            $this->fail('Expected an unchanged request rejection.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame(1, CalamityFundEnrollment::count());
    }

    private function pending(string $type = 'update', int $approver = 350): CalamityFundEnrollment
    {
        return CalamityFundEnrollment::create([
            'empId' => 123, 'request_type' => $type, 'hstreet' => 'NEW STREET',
            'status' => 0, 'approved' => $approver,
        ]);
    }

    private function act($record, string $action): void
    {
        $response = (new CalamityFundCtrl)->approveEnrollmentRequest(new Request([
            'Data' => [['id' => $record->id, 'approver' => $record->fresh()->approved, 'action' => $action]],
            'action' => $action,
        ]));
        $this->assertSame(200, $response->getStatusCode(), $response->getContent());
    }

    private function employee(): object
    {
        return DB::connection('sqlsrv')->table('tEmployee')->where('EmpID', 123)->first();
    }

    public function test_update_follows_enrollment_chain_and_only_final_approval_applies_changes(): void
    {
        $record = $this->pending();
        foreach ([176, 413, 5] as $next) {
            $this->act($record, 'Approved');
            $this->assertSame($next, (int) $record->fresh()->approved);
            $this->assertSame(0, (int) $record->fresh()->status);
            $this->assertSame('OLD STREET', $this->employee()->hstreet);
            $this->assertSame(35, (int) $this->employee()->BSalary);
        }
        $this->act($record, 'Approved');
        $this->assertSame(1, (int) $record->fresh()->status);
        $this->assertNotNull($record->fresh()->approved_at);
        $this->assertSame('NEW STREET', $this->employee()->hstreet);
        $this->assertSame(35, (int) $this->employee()->BSalary);
        $this->act($record, 'Disapproved');
        $this->assertSame(1, (int) $record->fresh()->status);
    }

    public function test_disapproval_and_cancellation_preserve_approved_details(): void
    {
        foreach (['Disapproved' => 2, 'Cancelled' => 3] as $action => $status) {
            $record = $this->pending();
            $this->act($record, $action);
            $this->assertSame($status, (int) $record->fresh()->status);
            $this->assertSame('OLD STREET', $this->employee()->hstreet);
            $this->assertSame(35, (int) $this->employee()->BSalary);
        }
    }

    public function test_update_does_not_reenroll_employee_who_left_while_pending(): void
    {
        DB::connection('sqlsrv')->table('tEmployee')->update(['BSalary' => 0]);
        $record = $this->pending('update', 5);
        $this->act($record, 'Approved');
        $this->assertSame(0, (int) $this->employee()->BSalary);
    }

    public function test_original_enrollment_still_activates_membership(): void
    {
        DB::connection('sqlsrv')->table('tEmployee')->update(['BSalary' => 0]);
        $this->act($this->pending('enrollment', 5), 'Approved');
        $this->assertSame(20, (int) $this->employee()->BSalary);
    }

    public function test_automatic_final_approval_applies_update_without_changing_membership(): void
    {
        $record = $this->pending('update', 5);
        DB::connection('sqlsrv')->table('tCfdEnrollment')->where('id', $record->id)
            ->update(['updated_at' => now()->subDays(3)]);
        $result = (new CalamityFundCtrl)->processOverdueEnrollmentApprovals(true);
        $this->assertSame(1, $result['approved']);
        $this->assertSame('NEW STREET', $this->employee()->hstreet);
        $this->assertSame(35, (int) $this->employee()->BSalary);
    }
}
