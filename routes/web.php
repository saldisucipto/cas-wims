<?php

use App\Http\Controllers\AdministrationAuthController;
use App\Http\Controllers\AdministrationDashboardController;
use App\Http\Controllers\AtkController;
use App\Http\Controllers\BacklogWaveController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LeaderAuthController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\LeaderPanelController;
use App\Http\Controllers\ManpowerPlanningController;
use App\Http\Controllers\ManpowerReportController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\OrderMovementAnalyticsController;
use App\Http\Controllers\PackingController;
use App\Http\Controllers\PackingProductivityController;
use App\Http\Controllers\PayrollBatchController;
use App\Http\Controllers\PayrollBatchEmployeeController;
use App\Http\Controllers\PayrollDistributionController;
use App\Http\Controllers\PayrollEmailLogController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RfController;
use App\Http\Controllers\ShiftScheduleController;
use App\Http\Controllers\SystemConfigController;
use App\Http\Controllers\SystemUserController;
use App\Http\Controllers\WelcomeDashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeDashboardController::class);

Route::get('/packing-station-registration', [PackingController::class, 'registration'])->name('packing.registration');
Route::get('/packing-dashboard', [PackingController::class, 'dashboard'])->name('packing.dashboard');
Route::get('/request-consumable', [PackingController::class, 'requestConsumable'])->name('packing.request-consumable');
Route::post('/request-consumable', [PackingController::class, 'submitConsumableRequest'])->name('packing.request-consumable.submit');
Route::get('/waiting-leader-validation', [PackingController::class, 'waitingLeaderValidation'])->name('packing.waiting-leader-validation');
Route::get('/consumable-request-status', [PackingController::class, 'consumableRequestStatus'])->name('packing.consumable-request-status');

Route::get('/rf-handheld-registration', [RfController::class, 'registration'])->name('rf.registration');
Route::post('/rf-handheld-registration/device', [RfController::class, 'assignDevice'])->name('rf.registration.device');
Route::get('/rf-handheld-dashboard', [RfController::class, 'dashboard'])->name('rf.dashboard');

Route::get('/leaderboard-productivity', [LeaderboardController::class, 'index'])->name('leaderboard.productivity');
Route::get('/leaderboard-productivity/weekly', [LeaderboardController::class, 'weekly'])->name('leaderboard.productivity.weekly');
Route::get('/leaderboard-productivity/weekly/print', [LeaderboardController::class, 'weeklyPrint'])->name('leaderboard.productivity.weekly.print');

Route::get('/administration-login', [AdministrationAuthController::class, 'create'])->name('administration.login');
Route::post('/administration-login', [AdministrationAuthController::class, 'store'])->name('administration.login.submit');
Route::post('/administration-logout', [AdministrationAuthController::class, 'destroy'])->name('administration.logout');
Route::get('/administration-dashboard', [AdministrationDashboardController::class, 'index'])->name('administration.dashboard');

Route::get('/leader-login', [LeaderAuthController::class, 'create'])->name('leader.login');
Route::post('/leader-login', [LeaderAuthController::class, 'store'])->name('leader.login.submit');
Route::post('/leader-logout', [LeaderAuthController::class, 'destroy'])->name('leader.logout');
Route::get('/leader-panel', [LeaderPanelController::class, 'index'])->name('leader.panel');
Route::post('/leader-consumable-requests/validate-all', [LeaderPanelController::class, 'validateAllRequests'])->name('leader.requests.validate-all');
Route::post('/leader-consumable-requests/{consumableRequest}/validate', [LeaderPanelController::class, 'validateRequest'])->name('leader.requests.validate');
Route::post('/leader-consumable-requests/{consumableRequest}/reject', [LeaderPanelController::class, 'rejectRequest'])->name('leader.requests.reject');
Route::get('/atk/requests', [AtkController::class, 'requests'])->name('atk.requests');
Route::post('/atk/requests', [AtkController::class, 'storeRequest'])->name('atk.requests.store');
Route::get('/atk/take', [AtkController::class, 'take'])->name('atk.take');
Route::post('/atk/take', [AtkController::class, 'storeTake'])->name('atk.take.store');

Route::get('/administration/master-data/consumables', [MasterDataController::class, 'consumables'])->name('administration.master.consumables');
Route::get('/administration/master-data/consumables/template', [MasterDataController::class, 'downloadConsumableTemplate'])->name('administration.master.consumables.template');
Route::post('/administration/master-data/consumables/import', [MasterDataController::class, 'importConsumables'])->name('administration.master.consumables.import');
Route::post('/administration/master-data/consumables', [MasterDataController::class, 'storeConsumable'])->name('administration.master.consumables.store');
Route::post('/administration/master-data/consumables/{consumable}', [MasterDataController::class, 'updateConsumable'])->name('administration.master.consumables.update');
Route::post('/administration/master-data/consumables/{consumable}/delete', [MasterDataController::class, 'destroyConsumable'])->name('administration.master.consumables.delete');
Route::get('/administration/master-data/atk', [AtkController::class, 'master'])->name('administration.master.atk');
Route::get('/administration/master-data/atk/template', [AtkController::class, 'downloadAtkTemplate'])->name('administration.master.atk.template');
Route::post('/administration/master-data/atk/import', [AtkController::class, 'importAtk'])->name('administration.master.atk.import');
Route::post('/administration/master-data/atk', [AtkController::class, 'storeMaster'])->name('administration.master.atk.store');
Route::post('/administration/master-data/atk/{atkItem}', [AtkController::class, 'updateMaster'])->name('administration.master.atk.update');
Route::post('/administration/master-data/atk/{atkItem}/delete', [AtkController::class, 'destroyMaster'])->name('administration.master.atk.delete');

Route::get('/administration/master-data/rf-devices', [MasterDataController::class, 'rfDevices'])->name('administration.master.rf-devices');
Route::post('/administration/master-data/rf-devices', [MasterDataController::class, 'storeRfDevice'])->name('administration.master.rf-devices.store');
Route::post('/administration/master-data/rf-devices/{rfDevice}', [MasterDataController::class, 'updateRfDevice'])->name('administration.master.rf-devices.update');
Route::post('/administration/master-data/rf-devices/{rfDevice}/delete', [MasterDataController::class, 'destroyRfDevice'])->name('administration.master.rf-devices.delete');

Route::get('/administration/master-data/packing-stations', [MasterDataController::class, 'packingStations'])->name('administration.master.packing-stations');
Route::post('/administration/master-data/packing-stations', [MasterDataController::class, 'storePackingStation'])->name('administration.master.packing-stations.store');
Route::post('/administration/master-data/packing-stations/{packingStation}', [MasterDataController::class, 'updatePackingStation'])->name('administration.master.packing-stations.update');
Route::post('/administration/master-data/packing-stations/{packingStation}/delete', [MasterDataController::class, 'destroyPackingStation'])->name('administration.master.packing-stations.delete');

Route::get('/administration/master-data/daily-workers', [MasterDataController::class, 'dailyWorkers'])->name('administration.master.daily-workers');
Route::get('/administration/master-data/daily-workers/template', [MasterDataController::class, 'downloadDailyWorkerTemplate'])->name('administration.master.daily-workers.template');
Route::post('/administration/master-data/daily-workers/import', [MasterDataController::class, 'importDailyWorkers'])->name('administration.master.daily-workers.import');
Route::post('/administration/master-data/daily-workers', [MasterDataController::class, 'storeDailyWorker'])->name('administration.master.daily-workers.store');
Route::post('/administration/master-data/daily-workers/{dailyWorker}', [MasterDataController::class, 'updateDailyWorker'])->name('administration.master.daily-workers.update');
Route::post('/administration/master-data/daily-workers/{dailyWorker}/delete', [MasterDataController::class, 'destroyDailyWorker'])->name('administration.master.daily-workers.delete');

Route::get('/administration/master-data/wms-accounts', [MasterDataController::class, 'wmsAccounts'])->name('administration.master.wms-accounts');
Route::get('/administration/master-data/wms-accounts/template', [MasterDataController::class, 'downloadWmsAccountTemplate'])->name('administration.master.wms-accounts.template');
Route::post('/administration/master-data/wms-accounts/import', [MasterDataController::class, 'importWmsAccounts'])->name('administration.master.wms-accounts.import');
Route::post('/administration/master-data/wms-accounts', [MasterDataController::class, 'storeWmsAccount'])->name('administration.master.wms-accounts.store');
Route::post('/administration/master-data/wms-accounts/{wmsAccount}', [MasterDataController::class, 'updateWmsAccount'])->name('administration.master.wms-accounts.update');
Route::post('/administration/master-data/wms-accounts/{wmsAccount}/delete', [MasterDataController::class, 'destroyWmsAccount'])->name('administration.master.wms-accounts.delete');

Route::get('/administration/master-data/system-users', [SystemUserController::class, 'index'])->name('administration.master.system-users');
Route::post('/administration/master-data/system-users', [SystemUserController::class, 'store'])->name('administration.master.system-users.store');
Route::post('/administration/master-data/system-users/{user}', [SystemUserController::class, 'update'])->name('administration.master.system-users.update');
Route::post('/administration/master-data/system-users/{user}/delete', [SystemUserController::class, 'destroy'])->name('administration.master.system-users.delete');

Route::get('/administration/inventory/receiving', [InventoryController::class, 'receiving'])->name('administration.inventory.receiving');
Route::post('/administration/inventory/receiving', [InventoryController::class, 'storeReceiving'])->name('administration.inventory.receiving.store');
Route::get('/administration/inventory/atk-receiving', [AtkController::class, 'receiving'])->name('administration.inventory.atk-receiving');
Route::post('/administration/inventory/atk-receiving', [AtkController::class, 'storeReceiving'])->name('administration.inventory.atk-receiving.store');
Route::get('/administration/inventory/adjustment', [InventoryController::class, 'adjustment'])->name('administration.inventory.adjustment');
Route::post('/administration/inventory/adjustment', [InventoryController::class, 'storeAdjustment'])->name('administration.inventory.adjustment.store');
Route::get('/administration/inventory/opname', [InventoryController::class, 'opname'])->name('administration.inventory.opname');
Route::post('/administration/inventory/opname', [InventoryController::class, 'storeOpname'])->name('administration.inventory.opname.store');
Route::get('/administration/inventory/transactions', [InventoryController::class, 'history'])->name('administration.inventory.transactions');

Route::get('/administration/reports/working-sessions', [ReportController::class, 'workingSessions'])->name('administration.reports.working-sessions');
Route::post('/administration/reports/working-sessions/{workingSession}/force-close', [ReportController::class, 'forceCloseWorkingSession'])->name('administration.reports.working-sessions.force-close');
Route::post('/administration/reports/working-sessions/force-close-all', [ReportController::class, 'forceCloseAllWorkingSessions'])->name('administration.reports.working-sessions.force-close-all');
Route::get('/administration/reports/consumable-usage', [ReportController::class, 'consumableUsage'])->name('administration.reports.consumable-usage');
Route::get('/administration/reports/consumable-stock-card', [ReportController::class, 'consumableStockCard'])->name('administration.reports.consumable-stock-card');
Route::get('/administration/reports/consumable-stock-card/print', [ReportController::class, 'printConsumableStockCard'])->name('administration.reports.consumable-stock-card.print');
Route::get('/administration/reports/inventory', [ReportController::class, 'inventory'])->name('administration.reports.inventory');
Route::get('/administration/reports/atk-stock-card', [AtkController::class, 'stockCard'])->name('administration.reports.atk-stock-card');
Route::get('/administration/reports/atk-stock-card/print', [AtkController::class, 'printStockCard'])->name('administration.reports.atk-stock-card.print');
Route::get('/administration/reports/rf-device-usage', [ReportController::class, 'rfDeviceUsage'])->name('administration.reports.rf-device-usage');
Route::get('/administration/reports/daily-worker-activity', [ReportController::class, 'dailyWorkerActivity'])->name('administration.reports.daily-worker-activity');
Route::get('/administration/reports/manpower', [ManpowerReportController::class, 'index'])->name('administration.reports.manpower');
Route::get('/administration/reports/manpower/print', [ManpowerReportController::class, 'print'])->name('administration.reports.manpower.print');
Route::get('/administration/manpower-planning', [ManpowerPlanningController::class, 'index'])->name('administration.manpower-planning');
Route::post('/administration/manpower-planning', [ManpowerPlanningController::class, 'store'])->name('administration.manpower-planning.store');
Route::get('/administration/manpower-planning/history', [ManpowerPlanningController::class, 'history'])->name('administration.manpower-planning.history');
Route::get('/administration/manpower-planning/{manpowerPlanning}', [ManpowerPlanningController::class, 'show'])->name('administration.manpower-planning.show');
Route::get('/administration/manpower-planning/{manpowerPlanning}/edit', [ManpowerPlanningController::class, 'edit'])->name('administration.manpower-planning.edit');
Route::post('/administration/manpower-planning/{manpowerPlanning}', [ManpowerPlanningController::class, 'update'])->name('administration.manpower-planning.update');
Route::post('/administration/manpower-planning/{manpowerPlanning}/duplicate', [ManpowerPlanningController::class, 'duplicate'])->name('administration.manpower-planning.duplicate');
Route::post('/administration/manpower-planning/{manpowerPlanning}/finalize', [ManpowerPlanningController::class, 'finalize'])->name('administration.manpower-planning.finalize');
Route::post('/administration/manpower-planning/{manpowerPlanning}/cancel', [ManpowerPlanningController::class, 'cancel'])->name('administration.manpower-planning.cancel');
Route::get('/administration/manpower-planning/{manpowerPlanning}/print', [ManpowerPlanningController::class, 'print'])->name('administration.manpower-planning.print');
Route::get('/administration/master-data/manpower-activities', [ManpowerPlanningController::class, 'activities'])->name('administration.master.manpower-activities');
Route::post('/administration/master-data/manpower-activities', [ManpowerPlanningController::class, 'storeActivity'])->name('administration.master.manpower-activities.store');
Route::post('/administration/master-data/manpower-activities/{manpowerActivity}', [ManpowerPlanningController::class, 'updateActivity'])->name('administration.master.manpower-activities.update');
Route::post('/administration/master-data/manpower-activities/{manpowerActivity}/delete', [ManpowerPlanningController::class, 'destroyActivity'])->name('administration.master.manpower-activities.delete');
Route::get('/administration/master-data/manpower-vas-schedules', [ManpowerPlanningController::class, 'vasSchedules'])->name('administration.master.manpower-vas-schedules');
Route::post('/administration/master-data/manpower-vas-schedules', [ManpowerPlanningController::class, 'storeVasSchedule'])->name('administration.master.manpower-vas-schedules.store');
Route::post('/administration/master-data/manpower-vas-schedules/{manpowerVasSchedule}', [ManpowerPlanningController::class, 'updateVasSchedule'])->name('administration.master.manpower-vas-schedules.update');
Route::post('/administration/master-data/manpower-vas-schedules/{manpowerVasSchedule}/delete', [ManpowerPlanningController::class, 'destroyVasSchedule'])->name('administration.master.manpower-vas-schedules.delete');
Route::get('/administration/master-data/manpower-device-availabilities', [ManpowerPlanningController::class, 'deviceAvailabilities'])->name('administration.master.manpower-device-availabilities');
Route::post('/administration/master-data/manpower-device-availabilities', [ManpowerPlanningController::class, 'storeDeviceAvailability'])->name('administration.master.manpower-device-availabilities.store');
Route::post('/administration/master-data/manpower-device-availabilities/{deviceAvailability}', [ManpowerPlanningController::class, 'updateDeviceAvailability'])->name('administration.master.manpower-device-availabilities.update');
Route::post('/administration/master-data/manpower-device-availabilities/{deviceAvailability}/delete', [ManpowerPlanningController::class, 'destroyDeviceAvailability'])->name('administration.master.manpower-device-availabilities.delete');
Route::get('/administration/master-data/manpower-division-rules', [ManpowerPlanningController::class, 'divisionRules'])->name('administration.master.manpower-division-rules');
Route::post('/administration/master-data/manpower-division-rules', [ManpowerPlanningController::class, 'storeDivisionRule'])->name('administration.master.manpower-division-rules.store');
Route::post('/administration/master-data/manpower-division-rules/{manpowerDivisionRule}', [ManpowerPlanningController::class, 'updateDivisionRule'])->name('administration.master.manpower-division-rules.update');
Route::post('/administration/master-data/manpower-division-rules/{manpowerDivisionRule}/delete', [ManpowerPlanningController::class, 'destroyDivisionRule'])->name('administration.master.manpower-division-rules.delete');
Route::get('/administration/shift-schedules', [ShiftScheduleController::class, 'index'])->name('administration.shift-schedules');
Route::get('/administration/shift-schedules/create', [ShiftScheduleController::class, 'create'])->name('administration.shift-schedules.create');
Route::post('/administration/shift-schedules', [ShiftScheduleController::class, 'store'])->name('administration.shift-schedules.store');
Route::get('/administration/shift-schedules/{shiftSchedule}', [ShiftScheduleController::class, 'show'])->name('administration.shift-schedules.show');
Route::post('/administration/shift-schedules/{shiftSchedule}/regenerate', [ShiftScheduleController::class, 'regenerate'])->name('administration.shift-schedules.regenerate');
Route::post('/administration/shift-schedules/{shiftSchedule}/finalize', [ShiftScheduleController::class, 'finalize'])->name('administration.shift-schedules.finalize');
Route::post('/administration/shift-schedules/{shiftSchedule}/duplicate', [ShiftScheduleController::class, 'duplicate'])->name('administration.shift-schedules.duplicate');
Route::get('/administration/shift-schedules/{shiftSchedule}/print', [ShiftScheduleController::class, 'print'])->name('administration.shift-schedules.print');
Route::get('/administration/shift-schedules/{shiftSchedule}/edit', [ShiftScheduleController::class, 'edit'])->name('administration.shift-schedules.edit');
Route::post('/administration/shift-schedules/{shiftSchedule}/assignments', [ShiftScheduleController::class, 'updateAssignments'])->name('administration.shift-schedules.assignments');
Route::get('/administration/shift-schedules/{shiftSchedule}/handover', [ShiftScheduleController::class, 'handover'])->name('administration.shift-schedules.handover');
Route::post('/administration/shift-schedules/{shiftSchedule}/handover', [ShiftScheduleController::class, 'storeHandover'])->name('administration.shift-schedules.handover.store');
Route::post('/administration/shift-schedules/{shiftSchedule}/handover/{shiftHandover}/transfer', [ShiftScheduleController::class, 'transferHandover'])->name('administration.shift-schedules.handover.transfer');
Route::post('/administration/shift-schedules/{shiftSchedule}/handover/{shiftHandover}/close', [ShiftScheduleController::class, 'closeHandover'])->name('administration.shift-schedules.handover.close');
Route::post('/administration/shift-schedules/{shiftSchedule}/delete', [ShiftScheduleController::class, 'destroy'])->name('administration.shift-schedules.delete');
Route::get('/administration/packing-productivity', [PackingProductivityController::class, 'index'])->name('administration.packing-productivity');
Route::get('/administration/packing-productivity/import', [PackingProductivityController::class, 'import'])->name('administration.packing-productivity.import');
Route::post('/administration/packing-productivity/import', [PackingProductivityController::class, 'upload'])->name('administration.packing-productivity.upload');
Route::get('/administration/packing-productivity/import/preview', [PackingProductivityController::class, 'preview'])->name('administration.packing-productivity.preview');
Route::post('/administration/packing-productivity/import/confirm', [PackingProductivityController::class, 'confirm'])->name('administration.packing-productivity.confirm');
Route::post('/administration/packing-productivity/import/cancel', [PackingProductivityController::class, 'cancel'])->name('administration.packing-productivity.cancel');
Route::get('/administration/packing-productivity/history', [PackingProductivityController::class, 'history'])->name('administration.packing-productivity.history');
Route::get('/administration/master-data/employees', [EmployeeController::class, 'employees'])->name('administration.master.employees');
Route::post('/administration/master-data/employees', [EmployeeController::class, 'storeEmployee'])->name('administration.master.employees.store');
Route::post('/administration/master-data/employees/{employee}', [EmployeeController::class, 'updateEmployee'])->name('administration.master.employees.update');
Route::post('/administration/master-data/employees/{employee}/delete', [EmployeeController::class, 'destroyEmployee'])->name('administration.master.employees.delete');
Route::get('/administration/master-data/divisions', [EmployeeController::class, 'divisions'])->name('administration.master.divisions');
Route::post('/administration/master-data/divisions', [EmployeeController::class, 'storeDivision'])->name('administration.master.divisions.store');
Route::post('/administration/master-data/divisions/{division}', [EmployeeController::class, 'updateDivision'])->name('administration.master.divisions.update');
Route::post('/administration/master-data/divisions/{division}/delete', [EmployeeController::class, 'destroyDivision'])->name('administration.master.divisions.delete');
Route::get('/administration/master-data/positions', [EmployeeController::class, 'positions'])->name('administration.master.positions');
Route::post('/administration/master-data/positions', [EmployeeController::class, 'storePosition'])->name('administration.master.positions.store');
Route::post('/administration/master-data/positions/{position}', [EmployeeController::class, 'updatePosition'])->name('administration.master.positions.update');
Route::post('/administration/master-data/positions/{position}/delete', [EmployeeController::class, 'destroyPosition'])->name('administration.master.positions.delete');
Route::post('/administration/atk-requests/{atkRequest}/approve', [AtkController::class, 'approveRequest'])->name('administration.atk-requests.approve');
Route::post('/administration/atk-requests/{atkRequest}/reject', [AtkController::class, 'rejectRequest'])->name('administration.atk-requests.reject');

Route::get('/administration/system/warehouse-settings', [SystemConfigController::class, 'warehouseSettings'])->name('administration.system.warehouse-settings');
Route::post('/administration/system/warehouse-settings', [SystemConfigController::class, 'saveWarehouseSettings'])->name('administration.system.warehouse-settings.save');
Route::get('/administration/system/shift-settings', [SystemConfigController::class, 'shiftSettings'])->name('administration.system.shift-settings');
Route::post('/administration/system/shift-settings', [SystemConfigController::class, 'saveShiftSettings'])->name('administration.system.shift-settings.save');
Route::post('/administration/system/shift-definitions', [SystemConfigController::class, 'saveShiftDefinitions'])->name('administration.system.shift-definitions.save');
Route::get('/administration/system/activity-logs', [SystemConfigController::class, 'activityLogs'])->name('administration.system.activity-logs');

Route::prefix('administration/order-movement-analytics')->name('administration.order-movement-analytics.')->group(function () {
    Route::get('/', [OrderMovementAnalyticsController::class, 'index'])->name('index');
    Route::post('/import', [OrderMovementAnalyticsController::class, 'import'])->name('import');
});

Route::prefix('administration/backlog-waves')->name('administration.backlog-waves.')->group(function () {
    Route::get('/', [BacklogWaveController::class, 'index'])->name('index');
    Route::post('/import', [BacklogWaveController::class, 'import'])->name('import');
    Route::get('/export', [BacklogWaveController::class, 'export'])->name('export');
    Route::get('/print', [BacklogWaveController::class, 'print'])->name('print');
    Route::post('/{backlogWave}/picker-name', [BacklogWaveController::class, 'savePicker'])->name('picker');
    Route::post('/clear', [BacklogWaveController::class, 'clear'])->name('clear');
});

Route::prefix('administration/payroll')->name('administration.payroll.')->group(function () {
    Route::get('/batches', [PayrollBatchController::class, 'index'])->name('batches');
    Route::get('/batches/create', [PayrollBatchController::class, 'create'])->name('batches.create');
    Route::post('/batches', [PayrollBatchController::class, 'store'])->name('batches.store');
    Route::get('/batches/template', [PayrollBatchController::class, 'downloadTemplate'])->name('batches.template');
    Route::get('/email-logs', [PayrollEmailLogController::class, 'index'])->name('email-logs');
    Route::get('/batches/{payrollBatch}', [PayrollBatchController::class, 'show'])->name('batches.show');
    Route::post('/batches/{payrollBatch}/lock', [PayrollBatchController::class, 'lock'])->name('batches.lock');
    Route::post('/batches/{payrollBatch}/unlock', [PayrollBatchController::class, 'unlock'])->name('batches.unlock');
    Route::get('/batches/{payrollBatch}/export', [PayrollBatchController::class, 'export'])->name('batches.export');
    Route::post('/batches/{payrollBatch}/employees/import', [PayrollBatchEmployeeController::class, 'previewImport'])->name('employees.import');
    Route::get('/batches/{payrollBatch}/employees/import/preview', [PayrollBatchEmployeeController::class, 'showImportPreview'])->name('employees.import.preview');
    Route::post('/batches/{payrollBatch}/employees/import/confirm', [PayrollBatchEmployeeController::class, 'confirmImport'])->name('employees.import.confirm');
    Route::post('/batches/{payrollBatch}/employees/import/cancel', [PayrollBatchEmployeeController::class, 'cancelImport'])->name('employees.import.cancel');
    Route::post('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/slip', [PayrollBatchEmployeeController::class, 'uploadSlip'])->name('employees.slip.upload');
    Route::post('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/slip/delete', [PayrollBatchEmployeeController::class, 'deleteSlip'])->name('employees.slip.delete');
    Route::get('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/slip/download', [PayrollBatchEmployeeController::class, 'downloadSlip'])->name('employees.slip.download');
    Route::get('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/slip/preview', [PayrollBatchEmployeeController::class, 'previewSlip'])->name('employees.slip.preview');
    Route::post('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/delivery', [PayrollBatchEmployeeController::class, 'updateDelivery'])->name('employees.delivery');
    Route::post('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/email', [PayrollBatchEmployeeController::class, 'updateEmail'])->name('employees.email');
    Route::post('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/skip', [PayrollBatchEmployeeController::class, 'skip'])->name('employees.skip');
    Route::post('/batches/{payrollBatch}/employees/{payrollBatchEmployee}/resend', [PayrollBatchEmployeeController::class, 'resend'])->name('employees.resend');
    Route::get('/batches/{payrollBatch}/send', [PayrollDistributionController::class, 'summary'])->name('distribution.summary');
    Route::post('/batches/{payrollBatch}/send', [PayrollDistributionController::class, 'send'])->name('distribution.send');
    Route::post('/batches/{payrollBatch}/retry-failed', [PayrollDistributionController::class, 'retryFailed'])->name('distribution.retry-failed');
});
