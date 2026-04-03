<?php declare(strict_types = 1);

namespace ZabbixAdvancedReports;

use Zabbix\Core\CModule;
use CController;

class Module extends CModule {

    public function init(): void {
        $this->addAction('advanced_reports', [
            'class' => 'ZabbixAdvancedReports\\Actions\\AdvancedReportsView'
        ]);

        $this->addAction('advanced_reports.create', [
            'class' => 'ZabbixAdvancedReports\\Actions\\AdvancedReportsCreate'
        ]);

        $this->addAction('advanced_reports.download', [
            'class' => 'ZabbixAdvancedReports\\Actions\\AdvancedReportsDownload'
        ]);
    }

    public function onBeforeAction(CController $action): void {
        return;
    }

    public function onAfterAction(CController $action): void {
        return;
    }

    public function onTerminate(CController $action): void {
        return;
    }
}